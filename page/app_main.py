# === LOCAL IMPORT PATH GUARD ===
import sys, os
HERE = os.path.dirname(__file__)
if HERE not in sys.path:
    sys.path.insert(0, HERE)
# === END GUARD ===

# === VCS PREFLIGHT IMPORT (top) ===
import os as _os
import importlib.util as _imp
try:
    from vcs_preflight import preflight_repo  # local module in CoDick/
except Exception:
    try:
        _mod_path = _os.path.join(_os.path.dirname(__file__), 'vcs_preflight.py')
        _spec = _imp.spec_from_file_location('vcs_preflight', _mod_path)
        if _spec and _spec.loader:
            _mod = _imp.module_from_spec(_spec)
            _spec.loader.exec_module(_mod)
            preflight_repo = _mod.preflight_repo
        else:
            preflight_repo = None
    except Exception:
        preflight_repo = None
# === END VCS PREFLIGHT IMPORT ===

#!/usr/bin/env python3
# -*- coding: utf-8 -*-

"""
app_main.py — главный вход: Pipeline → Git/PR → Telegram → Quality Gate.
Логика OpenAI/TZ/Planner/Кодер вынесена в:
  - app_ai.py (TZ/Planner/кодогенерация)
  - app_sqlcot.py (SQL-CoT)
  - app_qc.py (Quality Gate)
"""

import os, sys, re, json, time, traceback, html


import os, json, urllib.request

def _pipeline_mark_task_done(base_url:str, task_id:int, debug:int=0):
    """Minimal HTTP GET fallback to close task at the end of pipeline."""
    try:
        url = f"{base_url.rstrip('/')}/CoDick_task_done.php?Task_ID={task_id}&debug={debug}"
        with urllib.request.urlopen(url, timeout=8) as r:
            return r.read().decode('utf-8', 'ignore')
    except Exception as e:
        return json.dumps({'ok': False, 'error': str(e)})

from typing import List, Dict, Any, Tuple

import core_cfg as S

# === VCS PREFLIGHT: prepare repo before Pipeline ===
try:
    _branch = os.getenv('VCS_PREFLIGHT_BRANCH') or 'feat/page-simple-api-text-mybid-u-20250828-120910-20250828-121538'
    # determine repo_dir
    try:
        _repo_dir = S.GIT_REPO_DIR  # from core_cfg
    except Exception:
        _repo_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), os.pardir))
    if preflight_repo is not None:
        preflight_repo(
            repo_dir=_repo_dir,
            target_branch=_branch,
            remote='origin',
            mode=os.getenv('VCS_PREFLIGHT_MODE','aggressive'),
            ensure_clean=True,
            notify=(lambda s: tg_send(S.TG_CHAT_DEBUG, s)) if 'S' in globals() else None,
            ignore_paths=('CoDick/*','__pycache__/','*.pyc')
        )
    else:
        # Cannot import preflight; we still continue but log later
        pass
except Exception as _e:
    try:
        tg_send(S.TG_CHAT_DEBUG, f'❌ VCS preflight failed: {_e!r}')
    except Exception:
        pass
    raise



import core_utils as U
# === AutoTasks idle thread (non-blocking) ===
try:
    if int(getattr(S,'AUTO_TASKS_ENABLE',1)):  # disabled idle AutoTask
        import threading, time as _time
        def _autotask_worker():
            try:
                idle = int(getattr(S,'AUTO_TASK_IDLE_SECONDS',20))
                U.tg_send(S.TG_CHAT_DEBUG, f"⏳ Idle {idle}s → AutoTask check…")
                _time.sleep(idle)
                from http_client import drain_queue
                prjs = [p.strip() for p in str(getattr(S,'AUTO_TASK_PROJECTS','1')).split(',') if p.strip()]
                drain_queue(prjs, tg_send_fn=lambda m: U.tg_send(S.TG_CHAT_DEBUG, m))
            except Exception as _e:
                if str(_e) == "release_pending":
                    U.tg_send(S.TG_CHAT_DEBUG, "⏸ AutoTask: релиз в процессе (pending) — ждём следующего окна.")
                else:
                    U.log("AutoTask thread failed:", repr(_e))
        threading.Thread(target=_autotask_worker, daemon=True).start()
except Exception as e:
    U.log("AutoTask starter error:", repr(e))
from core_utils import (
    log, run, tg_send, tg_edit_markup,
    db_connect, db_ensure_tables, db_log_file_change, db_get_file_history,
    subtree_ids, load_git_meta, tokenize, score_file,
    load_api_docs, parse_doc_hints, select_relevant_api_docs, find_docs_by_hints,
)
import http_client as VCS

# вынесено
from ai_coder import build_tz, plan_targets, build_coder_context, gen_diff_for_file, gen_full_file
from ai_sqlcot import maybe_run_sql_cot
from qc_gate import run_quality_gate  # ВАЖНО: не импортируем send_photo
from vcs_preflight import preflight_repo
try:
    from core_utils import trace, trace_wrap, trace_span, set_context, trace_kv, trace_error
except Exception:  # no-op fallbacks
    def trace(*a, **k): pass
    def trace_kv(*a, **k): pass
    def trace_error(*a, **k): pass
    def trace_wrap(*a, **k):
        def _d(fn): return fn
        return _d
    from contextlib import contextmanager
    @contextmanager
    def trace_span(*a, **k):
        yield
    def set_context(**k): pass

START_TS = int(time.time())

# ===== release formatting =====
def _fmt_release_msg(task_text: str, version: int, branch: str,
                     pre_tag: str, rel_tag: str, remote: str,
                     applied: List[str], failed: List[str], reasons_map: Dict[str,str],
                     timing: Dict[str,float],
                     cot_summary: str = "",
                     qc_summary: str = "",
                     shots: List[str] | None = None) -> str:
    def line_for(p):
        reason = (reasons_map.get(p) or "").strip()
        reason = html.escape(reason or "изменения по задаче")
        return f"• <b>{html.escape(p)}</b> — {reason}"
    files_block = "\n".join(line_for(p) for p in applied) if applied else "—"
    pushed = "pushed ✅" if rel_tag else "не pushed ⚠️"
    shots_note = ""
    if shots:
        shots_note = "\n🖼 <b>Скриншоты:</b>\n" + "\n".join([f"• {html.escape(os.path.basename(x))}" for x in shots[:4]])
    cot_note = f"\n🧠 <b>SQL-CoT:</b> {html.escape(cot_summary)}" if cot_summary else ""
    qc_note  = f"\n🧪 <b>QC:</b> {html.escape(qc_summary)}" if qc_summary else ""
    return (
        "🧾 <b>Релиз</b>\n"
        f"🧩 <b>Входная задача:</b> {html.escape(task_text[:300])}\n"
        f"🏷 <b>Версия:</b> v{version} ({html.escape(branch)})\n"
        f"🔖 <b>Снапшот для отката (PRE):</b> {html.escape(pre_tag or '—')}\n"
        f"🏷 <b>Rel-tag:</b> {html.escape(rel_tag or '—')}\n"
        "🗂 <b>WRITE-файлы:</b>\n"
        f"{files_block}\n"
        f"☁️ <b>Git:</b> {pushed} • {html.escape(remote)}\n"
        f"⏱ TZ={timing.get('tz',0):.1f}s • PLAN={timing.get('plan',0):.1f}s • CODE={timing.get('code',0):.1f}s • TOTAL={timing.get('total',0):.1f}s"
        f"{cot_note}{qc_note}{shots_note}"
    )

def _release_buttons(version:int) -> dict:
    now = int(time.time())
    return {"inline_keyboard":[
        [{"text":"⏪ Откат изменений (PRE)","callback_data": f"r:v{version}:{now}"},
         {"text":"✅ Принять изменения","callback_data": f"a:v{version}:{now}"}]
    ]}

def _disable_buttons_markup() -> dict:
    return {"inline_keyboard":[ [{"text":"⏪ Откат (истёк)","callback_data":"x"},{"text":"✅ Принять (истёк)","callback_data":"x"}] ]}

# ===== pipeline =====
@trace_wrap('PIPELINE')
def run_pipeline(task_text: str) -> None:
    t0 = time.perf_counter()
    log("PIPE start", task_text[:120])

    # meta
    conn = db_connect(); meta=[]
    try:
        if conn:
            db_ensure_tables(conn)
            meta = load_git_meta(conn, [])
            log("META rows", len(meta))
    finally:
        try:
            if conn: conn.close()
        except Exception:
            pass

    if S.REQUIRE_DB_META and not meta:
        raise RuntimeError("No DB meta (files_meta is empty)")

    words = set(tokenize(task_text))
    for r in meta: r["_s"] = score_file(words, r)
    meta_sorted = sorted(meta, key=lambda x: x.get("_s",0.0), reverse=True)

    # TZ
    t_tz0 = time.perf_counter(); tz = build_tz(task_text, meta_sorted); t_tz1 = time.perf_counter()

    # SQL COT (опционально, с tg-логами шагов)
    sql_art = maybe_run_sql_cot(task_text, tz)
    if sql_art:
        tg_send(S.TG_CHAT_DEBUG, "🧠 SQL-CoT: активирован.\n" + (f"Шагов: {len(sql_art.get('steps',[]))}" if sql_art.get("steps") else "нет шагов"))
    else:
        tg_send(S.TG_CHAT_DEBUG, "🧠 SQL-CoT: пропущен (не требуется).")

    # Planner
    t_pl0 = time.perf_counter()
    plan = plan_targets(task_text, meta_sorted)
    write_files = (plan.get("writes") or [])[:getattr(S, "WRITE_TARGETS_MAX", 12)]
    read_files  = (plan.get("reads")  or [])[:S.READ_CONTEXT_K]
    t_pl1 = time.perf_counter()

    # API docs
    all_docs = load_api_docs(S.GIT_REPO_DIR, S.API_DOCS_DIRS)
    doc_hints = parse_doc_hints(task_text)
    if all_docs:
        api_docs_sel = find_docs_by_hints(all_docs, doc_hints, S.MAX_API_DOCS) if doc_hints else select_relevant_api_docs(task_text, all_docs, S.MAX_API_DOCS)
    else:
        api_docs_sel = []

    # branch/tags
    VCS._git_abort_in_progress(S.GIT_REPO_DIR)
    branch = VCS.prepare_work_branch(task_text)

    from core_utils import slugify_task  # локальный импорт чтобы не тащить в заголовок
    slug = slugify_task(task_text)
    pre_tag = f"pre-{slug}-{time.strftime('%Y%m%d-%H%M')}"
    rel_tag = f"rel-{slug}-{time.strftime('%Y%m%d-%H%M')}"

    # debug msgs
    globals()["PIPELINE_ACTIVE"]=True
    tg_send(S.TG_CHAT_DEBUG, "🛠 Старт пайплайна\nWRITE: " + (", ".join(write_files) if write_files else "—") + "\nREAD: " + (", ".join(read_files) if read_files else "—"))
    tg_send(S.TG_CHAT_DEBUG, "📝 ТЗ:\n" + tz)
    if sql_art and sql_art.get("deliver"):
        ex = "\n".join([f"- {d.get('title','')} — SQL: { (d.get('sql','') or '').splitlines()[0][:120] }…" for d in sql_art["deliver"][:5]])
        tg_send(S.TG_CHAT_DEBUG, "📦 SQL-CoT deliver:\n" + ex)
    if plan.get("reasons_map"):
        files_note = "\n".join([f"- {p}: {(plan['reasons_map'].get(p) or '')[:120]}" for p in write_files])
    else:
        files_note = "\n".join([f"- {p}" for p in write_files]) or "—"
    tg_send(S.TG_CHAT_DEBUG, "🗺 WRITE-план:\n" + files_note[:3500])

    # CODE
    t_cd0 = time.perf_counter(); applied = []; failed = []; lint_bad = []

    # История — для контекста кодеру
    file_hist_map_for_ctx = {}
    try:
        conn_hist = db_connect()
        if conn_hist:
            db_ensure_tables(conn_hist)
            for f in write_files[:12]:
                file_hist_map_for_ctx[f] = db_get_file_history(conn_hist, rel_path=f, limit=S.FILE_HISTORY_CONTEXT_K)
    finally:
        try:
            if conn_hist: conn_hist.close()
        except Exception:
            pass

    if S.REQUIRE_DB_META and not meta:
        raise RuntimeError("No DB meta (files_meta is empty)")

    # Общий контекст (включая SQL-CoT)
    coder_ctx_common = build_coder_context(task_text, tz, plan, read_files, S.GIT_REPO_DIR, skip_path="", api_docs=api_docs_sel, file_history=None, sql_cot=sql_art)

    for path in write_files:
        tg_send(S.TG_CHAT_DEBUG, f"🧩 Генерация патча: {path}")
        coder_ctx = build_coder_context(task_text, tz, plan, read_files, S.GIT_REPO_DIR, skip_path=path, api_docs=api_docs_sel, file_history={path: file_hist_map_for_ctx.get(path, [])}, sql_cot=sql_art)
        diff = gen_diff_for_file(task_text, path, S.GIT_REPO_DIR, coder_ctx)
#!/usr/bin/env python3
# -*- coding: utf-8 -*-

"""
app_main.py — главный вход: Pipeline → Git/PR → Telegram → Quality Gate.
Логика OpenAI/TZ/Planner/Кодер вынесена в:
  - app_ai.py (TZ/Planner/кодогенерация)
  - app_sqlcot.py (SQL-CoT)
  - app_qc.py (Quality Gate)
"""

import os, sys, re, json, time, traceback, html


import os, json, urllib.request

def _pipeline_mark_task_done(base_url:str, task_id:int, debug:int=0):
    """Minimal HTTP GET fallback to close task at the end of pipeline."""
    try:
        url = f"{base_url.rstrip('/')}/CoDick_task_done.php?Task_ID={task_id}&debug={debug}"
        with urllib.request.urlopen(url, timeout=8) as r:
            return r.read().decode('utf-8', 'ignore')
    except Exception as e:
        return json.dumps({'ok': False, 'error': str(e)})

from typing import List, Dict, Any, Tuple

import core_cfg as S
import core_utils as U
# === AutoTasks idle thread (non-blocking) ===
try:
    if int(getattr(S,'AUTO_TASKS_ENABLE',1)):  # disabled idle AutoTask
        import threading, time as _time
        def _autotask_worker():
            try:
                idle = int(getattr(S,'AUTO_TASK_IDLE_SECONDS',20))
                U.tg_send(S.TG_CHAT_DEBUG, f"⏳ Idle {idle}s → AutoTask check…")
                _time.sleep(idle)
                from http_client import drain_queue
                prjs = [p.strip() for p in str(getattr(S,'AUTO_TASK_PROJECTS','1')).split(',') if p.strip()]
                drain_queue(prjs, tg_send_fn=lambda m: U.tg_send(S.TG_CHAT_DEBUG, m))
            except Exception as _e:
                if str(_e) == "release_pending":
                    U.tg_send(S.TG_CHAT_DEBUG, "⏸ AutoTask: релиз в процессе (pending) — ждём следующего окна.")
                else:
                    U.log("AutoTask thread failed:", repr(_e))
        threading.Thread(target=_autotask_worker, daemon=True).start()
except Exception as e:
    U.log("AutoTask starter error:", repr(e))
from core_utils import (
    log, run, tg_send, tg_edit_markup,
    db_connect, db_ensure_tables, db_log_file_change, db_get_file_history,
    subtree_ids, load_git_meta, tokenize, score_file,
    load_api_docs, parse_doc_hints, select_relevant_api_docs, find_docs_by_hints,
)
import http_client as VCS

# вынесено
from ai_coder import build_tz, plan_targets, build_coder_context, gen_diff_for_file, gen_full_file
from ai_sqlcot import maybe_run_sql_cot
from qc_gate import run_quality_gate  # ВАЖНО: не импортируем send_photo
try:
    from core_utils import trace, trace_wrap, trace_span, set_context, trace_kv, trace_error
except Exception:  # no-op fallbacks
    def trace(*a, **k): pass
    def trace_kv(*a, **k): pass
    def trace_error(*a, **k): pass
    def trace_wrap(*a, **k):
        def _d(fn): return fn
        return _d
    from contextlib import contextmanager
    @contextmanager
    def trace_span(*a, **k):
        yield
    def set_context(**k): pass

START_TS = int(time.time())

# ===== release formatting =====
def _fmt_release_msg(task_text: str, version: int, branch: str,
                     pre_tag: str, rel_tag: str, remote: str,
                     applied: List[str], failed: List[str], reasons_map: Dict[str,str],
                     timing: Dict[str,float],
                     cot_summary: str = "",
                     qc_summary: str = "",
                     shots: List[str] | None = None) -> str:
    def line_for(p):
        reason = (reasons_map.get(p) or "").strip()
        reason = html.escape(reason or "изменения по задаче")
        return f"• <b>{html.escape(p)}</b> — {reason}"
    files_block = "\n".join(line_for(p) for p in applied) if applied else "—"
    pushed = "pushed ✅" if rel_tag else "не pushed ⚠️"
    shots_note = ""
    if shots:
        shots_note = "\n🖼 <b>Скриншоты:</b>\n" + "\n".join([f"• {html.escape(os.path.basename(x))}" for x in shots[:4]])
    cot_note = f"\n🧠 <b>SQL-CoT:</b> {html.escape(cot_summary)}" if cot_summary else ""
    qc_note  = f"\n🧪 <b>QC:</b> {html.escape(qc_summary)}" if qc_summary else ""
    return (
        "🧾 <b>Релиз</b>\n"
        f"🧩 <b>Входная задача:</b> {html.escape(task_text[:300])}\n"
        f"🏷 <b>Версия:</b> v{version} ({html.escape(branch)})\n"
        f"🔖 <b>Снапшот для отката (PRE):</b> {html.escape(pre_tag or '—')}\n"
        f"🏷 <b>Rel-tag:</b> {html.escape(rel_tag or '—')}\n"
        "🗂 <b>WRITE-файлы:</b>\n"
        f"{files_block}\n"
        f"☁️ <b>Git:</b> {pushed} • {html.escape(remote)}\n"
        f"⏱ TZ={timing.get('tz',0):.1f}s • PLAN={timing.get('plan',0):.1f}s • CODE={timing.get('code',0):.1f}s • TOTAL={timing.get('total',0):.1f}s"
        f"{cot_note}{qc_note}{shots_note}"
    )

def _release_buttons(version:int) -> dict:
    now = int(time.time())
    return {"inline_keyboard":[
        [{"text":"⏪ Откат изменений (PRE)","callback_data": f"r:v{version}:{now}"},
         {"text":"✅ Принять изменения","callback_data": f"a:v{version}:{now}"}]
    ]}

def _disable_buttons_markup() -> dict:
    return {"inline_keyboard":[ [{"text":"⏪ Откат (истёк)","callback_data":"x"},{"text":"✅ Принять (истёк)","callback_data":"x"}] ]}

# ===== pipeline =====
@trace_wrap('PIPELINE')
def run_pipeline(task_text: str) -> None:
    t0 = time.perf_counter()
    log("PIPE start", task_text[:120])

    # meta
    conn = db_connect(); meta=[]
    try:
        if conn:
            db_ensure_tables(conn)
            meta = load_git_meta(conn, [])
            log("META rows", len(meta))
    finally:
        try:
            if conn: conn.close()
        except Exception:
            pass

    if S.REQUIRE_DB_META and not meta:
        raise RuntimeError("No DB meta (files_meta is empty)")

    words = set(tokenize(task_text))
    for r in meta: r["_s"] = score_file(words, r)
    meta_sorted = sorted(meta, key=lambda x: x.get("_s",0.0), reverse=True)

    # TZ
    t_tz0 = time.perf_counter(); tz = build_tz(task_text, meta_sorted); t_tz1 = time.perf_counter()

    # SQL COT (опционально, с tg-логами шагов)
    sql_art = maybe_run_sql_cot(task_text, tz)
    if sql_art:
        tg_send(S.TG_CHAT_DEBUG, "🧠 SQL-CoT: активирован.\n" + (f"Шагов: {len(sql_art.get('steps',[]))}" if sql_art.get("steps") else "нет шагов"))
    else:
        tg_send(S.TG_CHAT_DEBUG, "🧠 SQL-CoT: пропущен (не требуется).")

    # Planner
    t_pl0 = time.perf_counter()
    plan = plan_targets(task_text, meta_sorted)
    write_files = (plan.get("writes") or [])[:getattr(S, "WRITE_TARGETS_MAX", 12)]
    read_files  = (plan.get("reads")  or [])[:S.READ_CONTEXT_K]
    t_pl1 = time.perf_counter()

    # API docs
    all_docs = load_api_docs(S.GIT_REPO_DIR, S.API_DOCS_DIRS)
    doc_hints = parse_doc_hints(task_text)
    if all_docs:
        api_docs_sel = find_docs_by_hints(all_docs, doc_hints, S.MAX_API_DOCS) if doc_hints else select_relevant_api_docs(task_text, all_docs, S.MAX_API_DOCS)
    else:
        api_docs_sel = []

    # branch/tags
    VCS._git_abort_in_progress(S.GIT_REPO_DIR)
    branch = VCS.prepare_work_branch(task_text)

    from core_utils import slugify_task  # локальный импорт чтобы не тащить в заголовок
    slug = slugify_task(task_text)
    pre_tag = f"pre-{slug}-{time.strftime('%Y%m%d-%H%M')}"
    rel_tag = f"rel-{slug}-{time.strftime('%Y%m%d-%H%M')}"

    # debug msgs
    globals()["PIPELINE_ACTIVE"]=True
    tg_send(S.TG_CHAT_DEBUG, "🛠 Старт пайплайна\nWRITE: " + (", ".join(write_files) if write_files else "—") + "\nREAD: " + (", ".join(read_files) if read_files else "—"))
    tg_send(S.TG_CHAT_DEBUG, "📝 ТЗ:\n" + tz)
    if sql_art and sql_art.get("deliver"):
        ex = "\n".join([f"- {d.get('title','')} — SQL: { (d.get('sql','') or '').splitlines()[0][:120] }…" for d in sql_art["deliver"][:5]])
        tg_send(S.TG_CHAT_DEBUG, "📦 SQL-CoT deliver:\n" + ex)
    if plan.get("reasons_map"):
        files_note = "\n".join([f"- {p}: {(plan['reasons_map'].get(p) or '')[:120]}" for p in write_files])
    else:
        files_note = "\n".join([f"- {p}" for p in write_files]) or "—"
    tg_send(S.TG_CHAT_DEBUG, "🗺 WRITE-план:\n" + files_note[:3500])

    # CODE
    t_cd0 = time.perf_counter(); applied = []; failed = []; lint_bad = []

    # История — для контекста кодеру
    file_hist_map_for_ctx = {}
    try:
        conn_hist = db_connect()
        if conn_hist:
            db_ensure_tables(conn_hist)
            for f in write_files[:12]:
                file_hist_map_for_ctx[f] = db_get_file_history(conn_hist, rel_path=f, limit=S.FILE_HISTORY_CONTEXT_K)
    finally:
        try:
            if conn_hist: conn_hist.close()
        except Exception:
            pass

    if S.REQUIRE_DB_META and not meta:
        raise RuntimeError("No DB meta (files_meta is empty)")

    # Общий контекст (включая SQL-CoT)
    coder_ctx_common = build_coder_context(task_text, tz, plan, read_files, S.GIT_REPO_DIR, skip_path="", api_docs=api_docs_sel, file_history=None, sql_cot=sql_art)

    for path in write_files:
        tg_send(S.TG_CHAT_DEBUG, f"🧩 Генерация патча: {path}")
        coder_ctx = build_coder_context(task_text, tz, plan, read_files, S.GIT_REPO_DIR, skip_path=path, api_docs=api_docs_sel, file_history={path: file_hist_map_for_ctx.get(path, [])}, sql_cot=sql_art)
        diff = gen_diff_for_file(task_text, path, S.GIT_REPO_DIR, coder_ctx)

        # === Apply with up to 3 attempts if AI diff was invalid (sanitize-triggered) ===
        attempts = 0
        ok_patch = False
        patch_report = ""
        while attempts < 3:
            attempts += 1
            if attempts == 1:
                diff = gen_diff_for_file(task_text, path, S.GIT_REPO_DIR, coder_ctx)
            else:
                # regenerate with same context (model will produce variation)
                diff = gen_diff_for_file(task_text, path, S.GIT_REPO_DIR, coder_ctx)
            if not diff.strip():
                # empty diff — retry if attempts left
                if attempts < 3:
                    continue
                break
            try:
                ok_patch, patch_report = VCS.git_apply_patch(S.GIT_REPO_DIR, path, diff)
            except (FileNotFoundError, RuntimeError) as e:
                ok_patch = False
                patch_report = f"patch apply exception: {e!r}"
                log(f"PATCH EXC: {path} — {e!r}")
                try:
                    tg_send(S.TG_CHAT_DEBUG, f"💥 PATCH EXC: {path}\n{e!r}")
                except Exception:
                    pass
            if ok_patch:
                break
            # If the report signals AI diff issue — retry; otherwise break (infrastructure error)
            rep_low = (patch_report or "").lower()
            if ("invalid/multi-file" in rep_low) or ("invalid/empty diff" in rep_low) or ("suspicious" in rep_low):
                # retry next loop
                continue
            else:
                # infrastructure failure — stop immediately
                break
            try:
                tg_send(S.TG_CHAT_DEBUG, f"⛔ PATCH FAIL: {path}\n{patch_report}")
            except Exception:
                pass
            
            tg_send(S.TG_CHAT_DEBUG, f"⚠️ Патч не применился: {path} — пробую rescue")
            full = gen_full_file(task_text, path, S.GIT_REPO_DIR, coder_ctx_common)
            if full.strip():
                ok_rescue = VCS.git_apply_rescue_diff(S.GIT_REPO_DIR, path, full)
                if ok_rescue:
                    ok,msg = _lint_file(S.GIT_REPO_DIR, path)
                    if not ok: lint_bad.append((path,msg))
                    applied.append(path)
                    tg_send(S.TG_CHAT_DEBUG, f"✅ Rescue применён: {path}")
                else:
                    failed.append(path)
                    tg_send(S.TG_CHAT_DEBUG, f"❌ Rescue тоже не применился: {path}")
                    try:
                        from core_cfg import FAIL_HARD_ON_ERROR as _FH
                    except Exception:
                        _FH = True
                    if _FH:
                        raise RuntimeError(f"Patch apply failed for {path}")
            else:
                failed.append(path)
                tg_send(S.TG_CHAT_DEBUG, f"❌ Не удалось получить полный файл для rescue: {path}")
        else:
            ok,msg = _lint_file(S.GIT_REPO_DIR, path)
            if not ok: lint_bad.append((path,msg))
            applied.append(path)
            tg_send(S.TG_CHAT_DEBUG, f"✅ Патч применён: {path}")

    # Новые файлы — регистрация в метаданных
    try:
        rc,out,_ = run(["git","diff","--cached","--name-status","--diff-filter=A"], cwd=S.GIT_REPO_DIR, check=False)
        new_files=[]
        for line in (out or "").splitlines():
            if not line.strip(): continue
            parts = line.split("\t", 1)
            if len(parts) == 2 and parts[0].strip() == "A":
                new_files.append(parts[1].strip())
        if new_files:
            conn2 = db_connect()
            try:
                if conn2:
                    added=[]
                    from core_utils import guess_lang_from_ext
                    for rel in new_files:
                        try:
                            with conn2.cursor() as c:
                                c.execute("SELECT topic_id FROM topic_git_meta WHERE rel_path=%s LIMIT 1", [rel])
                                row = c.fetchone()
                                if row and row.get("topic_id"):
                                    continue
                                # создаём topic
                                title = os.path.basename(rel) or rel
                                topic_id = None
                                try:
                                    c.execute("INSERT INTO topic (parent_id, title) VALUES (%s, %s)", [S.TOPIC_GIT_ROOT, title])
                                    topic_id = int(c.lastrowid or 0)
                                except Exception:
                                    topic_id = S.TOPIC_GIT_ROOT
                                ext = os.path.splitext(rel)[1].lstrip(".").lower()
                                lang = guess_lang_from_ext(ext)
                                loc  = 0
                                try:
                                    with open(os.path.join(S.GIT_REPO_DIR, rel),"r",encoding="utf-8",errors="ignore") as fh:
                                        loc = sum(1 for _ in fh)
                                except Exception:
                                    pass
                                meta_md   = f"Новый файл (автогенерировано) • {(task_text or '').strip()[:160]}"
                                meta_json = json.dumps({"tags":["auto","code"],"created_by":"tg_task2tz_min","created_at":int(time.time()),"lang_hint":lang}, ensure_ascii=False)
                                try:
                                    c.execute(
                                        "REPLACE INTO topic_git_meta (topic_id, rel_path, meta_md, meta_json, ext, lang, loc, is_file) "
                                        "VALUES (%s,%s,%s,%s,%s,%s,%s,1)",
                                        [topic_id, rel, meta_md, meta_json, ext, lang, loc]
                                    )
                                except Exception:
                                    pass
                                added.append((rel, topic_id))
                        except Exception:
                            pass
                    if added:
                        lst = "\n".join([f"• {p} (topic_id={tid})" for p,tid in added])
                        tg_send(S.TG_CHAT_DEBUG, "🧷 Добавил в мету новые файлы:\n"+lst)
                else:
                    tg_send(S.TG_CHAT_DEBUG, "ℹ️ DB отключена — пропустил meta-upsert новых файлов")
            finally:
                try:
                    if conn2: conn2.close()
                except Exception:
                    pass
    except Exception as e:
        log("meta registration failed:", repr(e))
        tg_send(S.TG_CHAT_DEBUG, f"⚠️ Не удалось зарегистрировать метаданные новых файлов: {e}")

    t_cd1 = time.perf_counter()

    # ===== Quality Gate (до commit/push) =====
    qc_res = None
    try:
        qc_res = run_quality_gate(task_text, tz, plan, sql_art, applied or write_files, read_files)
        # --- Emit QC results to TG immediately ---
        try:
            if int(getattr(S,'QC_TG_FORCE',1)):
                from qc_gate import format_qc_tg, format_qc_artifacts_tg
                _m0 = format_qc_tg(qc_res)
                if _m0: tg_send(S.TG_CHAT_DEBUG, _m0)
                _mA = format_qc_artifacts_tg(qc_res)
                if _mA: tg_send(S.TG_CHAT_DEBUG, _mA)
        except Exception as _e_emit:
            log('QC TG emit error:', repr(_e_emit))
        # --- /emit ---
    except Exception as e:
        log("QC EXC", repr(e)); log(traceback.format_exc())
        tg_send(S.TG_CHAT_DEBUG, f"❌ QC внутренняя ошибка: {e}")

    # Подготовка кратких сводок для релиз-сообщения
    cot_summary = ""
    if sql_art and sql_art.get("deliver"):
        # соберем короткий список «deliver»
        titles = [d.get("title","").strip() for d in (sql_art.get("deliver") or []) if (d.get("title") or "").strip()]
        cot_summary = " • ".join(titles[:2])[:300]

    qc_summary = ""
# Optional: verbose QC reasoning to TG
try:
    _qc = globals().get("qc_res", None)
    if int(getattr(S, "QC_VERBOSE_STEPS", 1)) and (_qc is not None):
        from qc_gate import format_qc_tg, format_qc_artifacts_tg
        tg_send(S.TG_CHAT_DEBUG, format_qc_tg(_qc))
        _mA = format_qc_artifacts_tg(_qc)
        if _mA: tg_send(S.TG_CHAT_DEBUG, _mA)
except Exception as e:
    log("QC verbose send failed:", repr(e))
# Always finalize QC (summary + reset flag) even if exceptions above
try:
    _qc = globals().get("qc_res", None)
    if _qc is not None:
        from qc_gate import format_qc_tg, format_qc_artifacts_tg
        tg_send(S.TG_CHAT_DEBUG, format_qc_tg(_qc))
        _mA = format_qc_artifacts_tg(_qc)
        if _mA: tg_send(S.TG_CHAT_DEBUG, _mA)
except Exception as e:
    log("QC final summary failed:", repr(e))
finally:
    globals()["PIPELINE_ACTIVE"] = False

qc_approved = False
qc_shots = []
if globals().get("qc_res", None) is not None:
    qc_approved = bool(getattr(qc_res, "approve", False))
    reason_short = getattr(qc_res, "reason_short", "") or getattr(qc_res, "reason", "")
    qc_shots = list(getattr(qc_res, "screenshots", []) or [])
    qc_summary = ("approve ✅" if qc_approved else "reject ⛔") + (f" — {reason_short}" if reason_short else "")

    globals()["PIPELINE_ACTIVE"]=False
# commit/push (+ теги) — только если QC одобрил
    summary = f"feat: {slug}"
    rel_created = ""; remote = ""; actual_branch = branch; push_ok = False
    if qc_approved:
        try:
            rel_created, push_ok, remote, actual_branch = VCS.git_commit_push_and_tag(S.GIT_REPO_DIR, summary, pre_tag, rel_tag)
            VCS._write_state_branch(actual_branch)
            log("GIT push ok rel_tag=", rel_created, "remote=", remote, "branch=", actual_branch)
        except Exception as e:
            failed.append(f"git:{str(e)}"); log("GIT push failed", str(e))
    else:
        tg_send(S.TG_CHAT_DEBUG, "⛔ Пуш заблокирован Quality Gate. Исправьте замечания и перезапустите задачу.")

    # optional PR
    try:
        if push_ok:
            pr_url = VCS.try_open_pr(S.GIT_REPO_DIR, f"{summary}", tz[:500])
            if pr_url:
                tg_send(S.TG_CHAT_DEBUG, f"🔗 PR: {pr_url}")
    except Exception:
        pass

    # финал — записываем историю релиза, только если пуш состоялся
    timing = {"tz":t_tz1-t_tz0, "plan":t_pl1-t_pl0, "code":t_cd1-t_cd0, "total": time.perf_counter()-t0}
    reasons_map = plan.get("reasons_map") or {}
    version_num = None
    if push_ok:
        try:
            version_num = VCS.hist_record_release(task_text, actual_branch, pre_tag, rel_created, applied, failed, timing, reasons_map)
        except Exception as e:
            log("release_history write failed:", repr(e))

    # лог по каждому файлу в БД
    try:
        conn_log = db_connect()
        if conn_log:
            db_ensure_tables(conn_log)
            head_sha = VCS.git_head_sha(S.GIT_REPO_DIR)
            patch_map = getattr(VCS, "PATCH_DUMPS", {}) or {}
            for p in applied:
                added_flag = 0
                rc,_,_ = run(["git","cat-file","-e", f"HEAD^:{p}"], cwd=S.GIT_REPO_DIR, check=False)
                if rc != 0: added_flag = 1
                patch_path = ""; patch_md5  = ""
                if patch_map.get(p):
                    for k in ("ai","rescue2","rescue1"):
                        if patch_map[p].get(k):
                            patch_path = patch_map[p][k]; break
                    try:
                        if patch_path and os.path.isfile(patch_path):
                            try:
                                with open(patch_path,"rb") as fh:
                                    import hashlib as _h
                                    patch_md5 = _h.md5(fh.read()).hexdigest()
                            except Exception as e:
                                log(f"patch md5 read failed: {patch_path} — {e!r}")
                    except Exception:
                        pass
                reason = (reasons_map.get(p) or "").strip(); topic_id = None
                lint_msg = "; ".join([m for f,m in (lint_bad or []) if f==p]) if lint_bad else ""
                db_log_file_change(conn_log, p, topic_id, task_text, reason, pre_tag, rel_created if push_ok else "", head_sha if push_ok else "", patch_path, patch_md5, added_flag, lint_msg)
    except Exception as e:
        log("file history log failed:", repr(e))
    finally:
        try:
            if conn_log: conn_log.close()
        except Exception:
            pass

    if S.REQUIRE_DB_META and not meta:
        raise RuntimeError("No DB meta (files_meta is empty)")

    # предпросмотр релиза / или fallback
    try:
        if push_ok:
            rec = {
                "task": task_text,
                "version": version_num or 0,
                "branch": actual_branch,
                "pre_tag": pre_tag,
                "rel_tag": rel_created,
                "remote": remote,
                "applied": applied,
                "failed": failed,
                "reasons_map": reasons_map,
                "timing": timing
            }
            preview = _fmt_release_msg(
                rec["task"], rec["version"], rec["branch"], rec["pre_tag"], rec["rel_tag"], (rec["remote"] or "").strip(),
                rec["applied"], rec["failed"], rec["reasons_map"], rec["timing"],
                cot_summary=cot_summary, qc_summary=qc_summary, shots=qc_shots
            )
            rm = _release_buttons(int(rec["version"]))
            sent = tg_send(S.TG_CHAT_DEBUG, "🔍 Предпросмотр релиз-отчёта (только после «Принять» уйдёт в прод):\n\n"+preview, html_mode=True, reply_markup=rm)
            if sent.get("ok"):
                mid = sent["result"]["message_id"]
                import threading
                def _disable_later():
                    time.sleep(getattr(S, "ACCEPT_ROLLBACK_TTL_SEC", 900))
                    tg_edit_markup(S.TG_CHAT_DEBUG, mid, _disable_buttons_markup())
                threading.Thread(target=_disable_later, daemon=True).start()
        else:
            fallback = (
                "🧾 <b>Пакет изменений (push не завершён)</b>\n"
                f"🧩 <b>Задача:</b> {html.escape(task_text[:300])}\n"
                f"🏷 <b>Бранч:</b> {html.escape(branch)}\n"
                f"🔖 <b>PRE:</b> {html.escape(pre_tag)}\n"
                f"🗂 <b>WRITE (applied):</b> {', '.join(applied) if applied else '—'}\n"
                f"⚠️ <b>Failed:</b> {', '.join(failed) if failed else '—'}\n"
                f"⏱ TZ={timing['tz']:.1f}s • PLAN={timing['plan']:.1f}s • CODE={timing['code']:.1f}s • TOTAL={timing['total']:.1f}s\n"
                f"🧠 <b>SQL-CoT:</b> {html.escape(cot_summary or '—')}\n"
                f"🧪 <b>QC:</b> {html.escape(qc_summary or '—')}"
            )
            tg_send(S.TG_CHAT_DEBUG, fallback, html_mode=True)
    except Exception as e:
        log("preview send failed:", repr(e))

    log("PIPE done applied", len(applied), "failed", len(failed))

def _lint_file(repo: str, path: str) -> Tuple[bool,str]:
    # локальный thin-адаптер вокруг app_utils.run, чтобы не тянуть всё сюда
    p = path.lower(); abspath = os.path.join(repo, path)
    if p.endswith(".php"):
        rc,out,err = run(["php","-l",abspath], check=False)
        return (rc==0, (out+err).strip())
    if p.endswith(".js"):
        rc,_,_ = run(["node","--version"], check=False)
        if rc==0:
            rc2,out,err = run(["node","--check",abspath], check=False)
            return (rc2==0, (out+err).strip())
    if p.endswith(".sql"):
        return (True, "skip-sql")
    return (True, "skip")

# ===== poll =====


# ---- Rotator endpoint discovery ----
_ROTATOR_RESOLVED = {"get": None, "done": None}

def _rotator_candidate_urls() -> dict:
    base = (S.ROTATOR_BASE_URL or "").rstrip("/")
    # preferred filenames
    get_name  = "CoDick_get_task.php"
    done_name = "CoDick_task_done.php"
    cand_get = []
    cand_done = []

    # 1) Explicit ENV overrides first
    if getattr(S, "ROTATOR_GET_TASK_URL", None):
        cand_get.append(S.ROTATOR_GET_TASK_URL)
    if getattr(S, "ROTATOR_TASK_DONE_URL", None):
        cand_done.append(S.ROTATOR_TASK_DONE_URL)

    # 2) Base-derived common patterns
    if base:
        # /pilot first (as per known deployment)
        cand_get.append(base + "/pilot/" + get_name)
        cand_done.append(base + "/pilot/" + done_name)
        # direct under base
        cand_get.append(base + "/" + get_name)
        cand_done.append(base + "/" + done_name)
        # if base ends with /rtb -> try sibling /pilot (replace)
        if base.endswith("/rtb"):
            cand_get.append(base[:-4] + "/pilot/" + get_name)
            cand_done.append(base[:-4] + "/pilot/" + done_name)
            # also try root /pilot
            root = base[:-4]
            cand_get.append(root + "/pilot/" + get_name)
            cand_done.append(root + "/pilot/" + done_name)

    # dedupe preserve order
    def _dedupe(seq):
        seen=set(); out=[]
        for x in seq:
            if not x: continue
            if x in seen: continue
            seen.add(x); out.append(x)
        return out
    return {"get": _dedupe(cand_get), "done": _dedupe(cand_done)}

def _rotator_discover_endpoints() -> dict:
    global _ROTATOR_RESOLVED
    if _ROTATOR_RESOLVED.get("get") and _ROTATOR_RESOLVED.get("done"):
        return _ROTATOR_RESOLVED
    from core_utils import http_get_json_tg
    cand = _rotator_candidate_urls()
    tried = []
    for url in cand["get"]:
        tried.append(url)
        j = http_get_json_tg(url, {"project": S.ROTATOR_PROJECT}, timeout=10)
        # Accept if JSON-ish dict and has ok/status or task keys
        if isinstance(j, dict) and (j.get("ok") is True or isinstance(j.get("status"), str) or isinstance(j.get("task"), dict)):
            # build 'done' url parallel to this 'get', unless explicit override set
            done_url = None
            if getattr(S, "ROTATOR_TASK_DONE_URL", None):
                done_url = S.ROTATOR_TASK_DONE_URL
            else:
                done_url = re.sub(r"CoDick_get_task\.php(?:\?.*)?$", "CoDick_task_done.php", url)
            _ROTATOR_RESOLVED = {"get": url, "done": done_url}
            try:
                tg_send(S.TG_CHAT_DEBUG, "🧭 Rotator discovery: OK → " + html.escape(url))
            except Exception:
                pass
            return _ROTATOR_RESOLVED
    try:
        tg_send(S.TG_CHAT_DEBUG, "🧭 Rotator discovery: failed. Tried:\\n" + "\\n".join(tried))
    except Exception:
        pass
    # fallback to provided settings even if not validated
    _ROTATOR_RESOLVED = {
        "get": getattr(S, "ROTATOR_GET_TASK_URL", None) or (((getattr(S,"ROTATOR_BASE_URL","") or "")).rstrip("/") + "/pilot/CoDick_get_task.php"),
        "done": getattr(S, "ROTATOR_TASK_DONE_URL", None) or (((getattr(S,"ROTATOR_BASE_URL","") or "")).rstrip("/") + "/pilot/CoDick_task_done.php"),
    }
    return _ROTATOR_RESOLVED
def rotator_check_once() -> bool:
    """AutoTask → Pipeline → Close via GET. No Pilot touching, minimal changes."""
    if not getattr(S, 'ROTATOR_ENABLED', True):
        return False
    from core_utils import http_get_json_tg, http_post_form_tg, tg_send
    try:
        ep = _rotator_discover_endpoints() if getattr(S, 'ROTATOR_DISCOVERY', False) else {
            "get": S.ROTATOR_GET_TASK_URL,
            "done": S.ROTATOR_TASK_DONE_URL,
        }
        # 1) Fetch a task
        j = http_get_json_tg(ep["get"], {} if "?" in ep["get"] else {"project": S.ROTATOR_PROJECT})
        status = (str(j.get("status") or "")).lower()
        if status in ("empty", "busy") or (not j.get("ok", True)) or (not j.get("task")):
            return False
        task = j.get("task") or {}
        task_id = int(task.get("id") or 0)
        title = (task.get("title") or "").strip()
        desc = (task.get("desc_md") or task.get("desc") or "").strip()
        task_text = title + ("\n\n" + desc if desc else "")

        # 2) Dry-run? Only log
        if getattr(S, 'ROTATOR_DRY_RUN', True):
            tg_send(S.TG_CHAT_DEBUG, f"🤖 AutoTask exec (dry-run): id={task_id} title={title[:80]}")
            return True

        # 3) Run full pipeline
        tg_send(S.TG_CHAT_DEBUG, f"🤖 AutoTask exec: [{task_id}] {title[:80]}")
        try:
            run_pipeline(task_text or title or f"AutoTask #{task_id}")
        except Exception as e:
            tg_send(S.TG_CHAT_DEBUG, f"💥 Pipeline failed: {html.escape(repr(e))}")
            return True  # We did act, but failed — don't close

                # 4) Close task via GET ?Task_ID=
        try:
            done_url = ep.get("done") or S.ROTATOR_TASK_DONE_URL
            try:
                full = done_url + ("?Task_ID=%s" % task_id if "?" not in done_url else "&Task_ID=%s" % task_id)
                if getattr(S, "ROTATOR_TG_DEBUG", True):
                    tg_send(S.TG_CHAT_DEBUG, "🧷 TASK_DONE GET: " + html.escape(full))
            except Exception:
                pass
            res = http_get_json_tg(done_url, {
                "Task_ID": task_id,
                "debug": 1 if getattr(S, "ROTATOR_TG_DEBUG", True) else 0
            })
            if getattr(S, "ROTATOR_TG_DEBUG", True):
                try:
                    tg_send(S.TG_CHAT_DEBUG, "✅ Task close response:\n<pre>"+html.escape(json.dumps(res, ensure_ascii=False)[:1500])+"</pre>", html_mode=True)
                except Exception:
                    pass
        except Exception as e:
            tg_send(S.TG_CHAT_DEBUG, f"💥 Close failed: {html.escape(repr(e))}")
        return True
    except Exception as e:
        try:
            tg_send(S.TG_CHAT_DEBUG, f"🧭 rotator_check_once error: {html.escape(repr(e))}")
        except Exception:
            pass
        return False


def poll():
    log("START poll", f"chat_debug={getattr(S, 'TG_CHAT_DEBUG', 0)} repo={getattr(S, 'GIT_REPO_DIR', '?')} mode={getattr(S, 'CODER_MODE_STATE', getattr(S, 'CODER_MODE', 'patch'))}")
    try:
        tg_send(S.TG_CHAT_DEBUG, f"online (mode={S.CODER_MODE_STATE})")
    except Exception:
        pass

    # Startup Rotator kick
    try:
        if getattr(S, "ROTATOR_ENABLED", True):
            rotator_check_once()
    except Exception:
        pass

    offset=None; idle=0; last_activity_ts = time.time()
    while True:
        try:
            payload={"timeout": getattr(S, 'POLL_TIMEOUT_S', 2)}
            data = json.dumps(payload).encode("utf-8")
            payload["allowed_updates"] = ["message","channel_post","callback_query"]
            if offset is not None: payload["offset"]=offset
            token = getattr(S, "TG_BOT_TOKEN", "")
            token = getattr(S, "TG_BOT_TOKEN", "")

            base  = getattr(S, "TG_API_BASE", "https://api.telegram.org")

            if (not getattr(S, "TG_ENABLED", True)) or (not token):

                token = "0"

            url = f"{base}/bot{token}/getUpdates"

            # Telegram getUpdates лучше вызывать как x-www-form-urlencoded; но json тоже работает
            import urllib.request
            req=urllib.request.Request(url, data=data, headers={"Content-Type":"application/json"})
            with urllib.request.urlopen(req, timeout=getattr(S, 'POLL_TIMEOUT_S', 2)+10) as r:
                upd=json.loads(r.read().decode("utf-8"))
            if not upd.get("ok"):
                log("POLL not ok:", upd); time.sleep(1); continue

            results = upd.get("result", [])
            if not results:
                idle += 1
                now = time.time()
                if now - last_activity_ts >= S.ROTATOR_IDLE_SEC:
                    if not globals().get("PIPELINE_ACTIVE", False):
                        if getattr(S, 'ROTATOR_ENABLED', True) and rotator_check_once():  # [FIX] enable Rotator fetch
                            if getattr(S, 'ROTATOR_ENABLED', True) and rotator_check_once():  # [FIX] enable Rotator fetch
                                last_activity_ts = now
                continue
            idle = 0; last_activity_ts = time.time()

            skip_old_logged = False if getattr(S,'TG_LOG_SKIP_OLD_ONCE', True) else True
            for it in results:
                offset=it["update_id"]+1

                # callback query
                if "callback_query" in it:
                    cb = it["callback_query"]
                    data = cb.get("data","")
                    try:
                        parts = data.split(":")
                        if len(parts) >= 3 and parts[0] in ("r","a") and parts[1].startswith("v"):
                            kind = parts[0]
                            try: version = int(parts[1][1:])
                            except Exception: version = -1
                            try: ts0 = int(parts[2])
                            except Exception: ts0 = 0
                            alive = (int(time.time()) - ts0) <= getattr(S, "ACCEPT_ROLLBACK_TTL_SEC", 900)

                            mid = cb.get("message",{}).get("message_id")
                            chat_id = cb.get("message",{}).get("chat",{}).get("id")

                            if not alive:
                                tg_send(chat_id, "⏱ Кнопки протухли. Сгенерируй новый предпросмотр (или запусти задачу заново).")
                                if mid: tg_edit_markup(chat_id, mid, _disable_buttons_markup())
                                continue

                            rec = VCS.hist_find_by_version(version)
                            if not rec:
                                tg_send(chat_id, f"⚠️ Нет записи release_history для v{version}")
                                if mid: tg_edit_markup(chat_id, mid, _disable_buttons_markup())
                                continue

                            if kind == "r":
                                pre_tag = rec.get("pre_tag","")
                                branch  = rec.get("branch","") or VCS.git_current_branch(S.GIT_REPO_DIR)
                                ok = VCS.git_rollback_to_tag(S.GIT_REPO_DIR, pre_tag, branch)
                                msg = "⏪ Откат выполнен" if ok else "⛔ Ошибка отката"
                                tg_send(chat_id, f"{msg}: {html.escape(pre_tag)} (branch={html.escape(branch)})", html_mode=True)
                                if mid: tg_edit_markup(chat_id, mid, _disable_buttons_markup())
                                continue

                            if kind == "a":
                                try:
                                    _, remote,_ = run(["git","remote","get-url","origin"], cwd=S.GIT_REPO_DIR, check=False)
                                except Exception:
                                    remote = ""
                                version = int(rec.get("version", 0))
                                msg = _fmt_release_msg(
                                    rec.get("task",""), version, rec.get("branch",""), rec.get("pre_tag",""), rec.get("rel_tag",""), (remote or "").strip(), rec.get("applied",[]), rec.get("failed",[]), rec.get("reasons_map",{}) or {}, rec.get("timing",{}) or {}
                                )
                                tg_send(S.TG_CHAT_RELEASE, msg, html_mode=True)
                                if mid: tg_edit_markup(chat_id, mid, _disable_buttons_markup())
                                continue
                    except Exception as e:
                        log("CB error:", repr(e))
                    continue

                # обычные сообщения
                msg=it.get("message") or it.get("channel_post") or {}
                chat=msg.get("chat",{})
                chat_id=chat.get("id")
                # Chat allowlist: skip messages not from allowed chats
                try:
                    allowed = set(getattr(S, "TG_ALLOWED_CHATS", [getattr(S,"TG_CHAT_DEBUG", 0)]))
                    if chat_id not in allowed:
                        continue
                except Exception:
                    pass
                text=(msg.get("text") or "").strip()
                from_bot = bool((msg.get("from",{}) or {}).get("is_bot"))
                msg_id = msg.get('message_id')
                msg_date = int(msg.get("date") or 0)
                log("MSG", f"chat_id={chat_id} len={len(text)} bot={from_bot} msg_id={msg_id} text_preview={text[:80]!r}")
                if not text: continue
                if msg_date and msg_date < START_TS:
                        
                    if not skip_old_logged:
                        log("SKIP old msg", f"date={msg_date} < start={START_TS}")
                        skip_old_logged = True
                    
                    continue

                if text.lower().startswith("/ping"):
                    tg_send(chat_id, f"pong chat_id={chat_id} (mode={S.CODER_MODE_STATE})")
                    continue

                if chat_id == S.TG_CHAT_DEBUG:
                    low = text.lower()
                    if low.startswith("/rollback"):
                        tg_send(chat_id, VCS.handle_rollback_command(text)); continue
                    if low.startswith("/relhist"):
                        tg_send(chat_id, VCS.handle_relhist_command(), html_mode=True); continue
                    if low.startswith("/mode"):
                        m=re.match(r"^/mode\s+(full|patch)\s*$", low)
                        if not m:
                            tg_send(chat_id, "usage: /mode full|patch (текущий: %s)" % S.CODER_MODE_STATE)
                        else:
                            S.CODER_MODE_STATE = m.group(1)
                            tg_send(chat_id, f"режим изменён: {S.CODER_MODE_STATE}")
                        continue

                if chat_id != S.TG_CHAT_DEBUG: continue

                if text.startswith("/run"):
                    m=re.match(r"^/run\s+(.+)$", text, re.S)
                    if not m:
                        tg_send(S.TG_CHAT_DEBUG, "format: /run текст задачи"); continue
                    task=m.group(1).strip()
                else:
                    task=text

                try:
                    run_pipeline(task)
                except Exception as e:
                    log("PIPE EXC", repr(e)); log(traceback.format_exc())
                    tg_send(S.TG_CHAT_DEBUG, f"error: {e}")

        except Exception as e:
            log("POLL EXC", repr(e)); log(traceback.format_exc()); time.sleep(2)

# ===== main =====

# --- Finalize (minimal, no Pilot touch): ENV-ONLY -----------------------------

if __name__ == "__main__":
    try:
        import core_cfg as S
    except Exception as _e:
        S = type("S", (), {})()
    try:
        from core_utils import tg_api_raw
        probe_text = (
            f"START poll chat_debug={getattr(S, 'TG_CHAT_DEBUG', '?')} "
            f"repo={getattr(S, 'GIT_REPO_DIR', '?')} "
            f"mode={getattr(S, 'CODER_MODE', 'patch')}"
        )
        chat_id = getattr(S, "TG_CHAT_DEBUG", 0)
        if chat_id:
            status, body = tg_api_raw("sendMessage", {
                "chat_id": chat_id,
                "text": probe_text,
                "disable_web_page_preview": True,
            })
            print(f"[TG-RAW] status={status} body={body}")
        else:
            print("[TG-RAW] skipped (no TG_CHAT_DEBUG)")
    except Exception as e:
        print(f"[TG-RAW] probe error: {repr(e)}")
    # VCS safepoint: commit+push any pending changes before starting the poll loop
    try:
        if getattr(S, 'VCS_SAFEPOINT', True):
            import http_client as VCS
            pushed, branch, commit_short, remote = VCS.git_autosave_push(getattr(S, 'GIT_REPO_DIR', '.'))
            if pushed:
                try:
                    from core_utils import tg_send
                    tg_send(getattr(S,'TG_CHAT_DEBUG',0), f"🧿 VCS safepoint: {branch} {commit_short} → {remote}")
                except Exception:
                    pass
    except Exception as e:
        try:
            from core_utils import tg_send
            import html
            tg_send(getattr(S,'TG_CHAT_DEBUG',0), f"⚠️ VCS safepoint error: {html.escape(repr(e))}")
        except Exception:
            pass
    # enter main loop
    poll()

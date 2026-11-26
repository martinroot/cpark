<?php
require_once __DIR__ . '/../lib/update_lib.php';

// Robust BASE URL so page works both via router and direct access.
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$base = '';
if (basename($script) === 'index.php') {
  $base = rtrim(dirname($script), '/');           // /rtb
} else {
  // e.g. /rtb/page/updates.php  -> go one level up to /rtb
  $base = rtrim(dirname(dirname($script)), '/');  // /rtb
}
if ($base === '') $base = '/';

use function RTB\Update\{load_releases};
$list = load_releases();
?>
<link rel="stylesheet" href="<?= htmlspecialchars($base) ?>/assets/updates.css">
<div class="updates-wrap">
  <h1>Обновление проекта</h1>
  <form id="uploadForm" class="upload-box" action="<?= htmlspecialchars($base) ?>/index.php?route=update_upload" method="post" enctype="multipart/form-data">
    <label class="file-label">
      <input type="file" name="zip" accept=".zip" required>
      <span>Выберите ZIP с новой версией</span>
    </label>
    <button type="submit">Загрузить и применить</button>
    <div id="uploadMsg" class="msg"></div>
  </form>
  <div class="card">
    <div class="note">Если видите ошибки загрузки, проверьте <code class="k">php.ini</code>: <code>upload_max_filesize</code> и <code>post_max_size</code> должны быть больше размера ZIP.</div>
  </div>
  <h2>История версий</h2>
  <table class="tbl"><thead><tr><th>#</th><th>ID</th><th>Применено</th><th>Изменено</th><th>Трейс</th><th>Действия</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="6" class="muted">История пуста</td></tr><?php else: foreach ($list as $i=>$r):
    $id=htmlspecialchars($r['id']??''); $applied=htmlspecialchars($r['applied_at']??''); $changed=intval($r['files_changed']??0); $rolled=htmlspecialchars($r['rolled_back_at']??'');
  ?>
  <tr>
    <td><?= $i+1 ?></td>
    <td><code class="k"><?= $id ?></code></td>
    <td><?= $applied ?><?= $rolled ? "<div class='muted'>Откат: $rolled</div>" : "" ?></td>
    <td><?= $changed ?></td>
    <td><a class="btn small" href="<?= htmlspecialchars($base) ?>/releases/<?= $id ?>/trace.log" target="_blank">trace.log</a></td>
    <td>
      <button class="btn small" data-act="view" data-id="<?= $id ?>">Состав</button>
      <button class="btn small danger" data-act="rollback" data-id="<?= $id ?>" <?= $rolled?'disabled':'' ?>>Откат</button>
    </td>
  </tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>

<template id="tpl-files">
  <div class="modal">
    <div class="modal-inner">
      <div class="modal-head">
        <strong>Файлы версии <span data-bind="id"></span></strong>
        <button class="btn small" data-close>&times;</button>
      </div>
      <div class="modal-body">
        <ul class="filelist" data-bind="files"></ul>
      </div>
    </div>
  </div>
</template>

<script>
const $ = s=>document.querySelector(s);
const $$ = s=>Array.from(document.querySelectorAll(s));
const BASE = <?= json_encode($base, JSON_UNESCAPED_SLASHES) ?>;

async function postForm(url, form){
  const fd = new FormData(form);
  const res = await fetch(url, { method:'POST', body:fd });
  let text = await res.text();
  try { return [res.ok, JSON.parse(text), text]; } catch(_) { return [res.ok, null, text]; }
}

const form = $('#uploadForm'); const msg = $('#uploadMsg');
form?.addEventListener('submit', async (e)=>{
  e.preventDefault(); msg.textContent='Загрузка...';
  try{
    const [ok, json, raw] = await postForm(form.action, form);
    if(ok && json && json.ok){
      msg.textContent = `Готово. Применено файлов: ${json.applied}`;
      location.reload();
    } else {
      msg.innerHTML = '<span class="err">Ошибка:</span> ' + (json?.error || ('HTTP '+(ok?'200':'!ok')+' / '+raw.slice(0,400)));
      if(json?.trace_url){ msg.innerHTML += '<br><a href="'+json.trace_url+'" target="_blank">Открыть trace.log</a>'; }
    }
  }catch(err){
    msg.textContent = 'Сбой сети: ' + (err?.message || err);
  }
});

$$('.tbl [data-act="view"]').forEach(btn=>btn.addEventListener('click', async ()=>{
  const id = btn.dataset.id;
  const res = await fetch(`${BASE}/releases/${id}/manifest.json?_=${Date.now()}`);
  if(!res.ok){ alert('Не удалось загрузить manifest.json'); return; }
  const m = await res.json(); const files = (m.changes || []).map(c=>c.rel);
  const tpl = document.getElementById('tpl-files').content.cloneNode(true);
  tpl.querySelector('[data-bind="id"]').textContent = id;
  const ul = tpl.querySelector('[data-bind="files"]');
  files.forEach(f=>{ const li=document.createElement('li'); li.textContent=f; ul.appendChild(li); });
  const modal = tpl.querySelector('.modal'); document.body.appendChild(modal);
  modal.addEventListener('click',(e)=>{ if(e.target===modal || e.target.hasAttribute('data-close')) modal.remove(); });
}));

$$('.tbl [data-act="rollback"]').forEach(btn=>btn.addEventListener('click', async ()=>{
  if(!confirm('Откатить выбранную версию?')) return; btn.disabled = true;
  const id = btn.dataset.id; const fd = new FormData(); fd.append('action','rollback'); fd.append('id', id);
  const res = await fetch(`${BASE}/index.php?route=update_action`, {method:'POST', body:fd});
  const raw = await res.text(); let data = null; try{ data = JSON.parse(raw); }catch{}
  if(data?.ok){ alert('Откат выполнен'); location.reload(); } else { alert('Ошибка отката: ' + (data?.error || raw.slice(0,400))); btn.disabled=false; }
}));
</script>

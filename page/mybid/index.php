<?php
// Safe bootstrap: no fatals, controlled headers, logging enabled
try {
    // Error handling: log everything but don't display to user
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    @ini_set('display_errors', '0');
    @ini_set('log_errors', '1');

    // Load optional config (token, api_base)
    $cfgPath = __DIR__ . '/../../config/mybid.php';
    $cfg = [];
    if (is_file($cfgPath)) {
        $tmp = include $cfgPath;
        if (is_array($tmp)) { $cfg = $tmp; }
    }

    // Try to take token from automation (auto/module26.php) if not set in config
    $autoToken = '';
    $autoPath = __DIR__ . '/../../auto/module26.php';
    if (empty($cfg['token']) && is_file($autoPath)) {
        // Isolate scope while including
        $autoToken = (static function($p){
            $MYBID_TOKEN = '';
            try {
                include $p; // defines $MYBID_TOKEN inside this closure scope
            } catch (Throwable $e) {}
            return isset($MYBID_TOKEN) && is_string($MYBID_TOKEN) ? $MYBID_TOKEN : '';
        })($autoPath);
        if ($autoToken) {
            $cfg['token'] = $autoToken; // do not persist to disk, runtime only
        }
    }

    // Compute application base (/rtb) and page base (/rtb/page/mybid)
    $script = $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '');
    $pageBase = rtrim(dirname($script), '/');                 // /rtb/page/mybid
    $appBase  = rtrim(dirname(dirname(dirname($script))), '/'); // /rtb
    if ($pageBase === '') $pageBase = '/';
    if ($appBase === '') $appBase = '/';

    // Assets and API endpoints
    $assetsBase = $appBase . '/assets';
    $apiUrl = $appBase . '/page/mybid_api.php';

    // Safe token preview
    $tok = isset($cfg['token']) && is_string($cfg['token']) ? $cfg['token'] : '';
    $tokenPreview = $tok !== '' ? (mb_substr($tok, 0, 4) . '…' . (mb_strlen($tok) > 8 ? mb_substr($tok, -2) : '')) : '—';
    $apiBasePreview = isset($cfg['api_base']) && is_string($cfg['api_base']) ? $cfg['api_base'] : '—';

    // Auto-create toggle via query (?auto=0 to disable)
    $autoCreate = true;
    if (isset($_GET['auto']) && $_GET['auto'] === '0') { $autoCreate = false; }

} catch (Throwable $e) {
    // Last-resort fallback HTML without leaking details
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><div style="font:14px/1.4 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Arial;">
    <h1>MyBid</h1><p>Произошла ошибка при загрузке страницы. Попробуйте позже.</p></div>';
    // Log into default PHP error log
    error_log('[mybid/index] Fatal bootstrap error: ' . $e->getMessage());
    exit;
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars($assetsBase) ?>/updates.css">
<style>
/* Local-only styles to prevent content from going under fixed menus/sidebars */
.mybid-container {
  box-sizing: border-box;
  width: 100%;
  position: relative;
  z-index: 1; /* keep content above background/overlay layers, below nav if needed */
  padding: 16px;
  /* Respect possible global CSS var for fixed header height, fallback to 56px */
  --mbid-header-h: var(--fixed-header-h, 56px);
  padding-top: calc(var(--mbid-header-h) + 16px);
}
@media (min-width: 768px) {
  .mybid-container { padding-top: calc(var(--mbid-header-h) + 20px); }
}
@media (min-width: 992px) {
  .mybid-container { padding-left: 24px; padding-right: 24px; }
}
/* Keep page content centered and readable */
.mybid-container .updates-wrap { max-width: 1200px; margin: 0 auto; }
/* Small visual tweaks */
.updates-wrap .card { margin-bottom: 16px; }
.note code.k { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono","Courier New", monospace; }
.diag { font: 12px/1.45 ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono","Courier New", monospace; background:#0b1020; color:#dfe6ee; padding:12px; border-radius:8px; overflow:auto; }
.diag b { color:#9ad; }
.diag .muted { color:#9aa3ad; }
</style>
<div class="mybid-container">
<div class="updates-wrap">
  <h1>MyBid API</h1>

  <div class="card">
    <h3>Расход сегодня</h3>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
      <div class="note" id="spendTodayWrap">
        <span>Текущий расход:</span>
        <b id="spendTodayValue">—</b>
        <span id="spendTodayCur"></span>
      </div>
      <button class="btn" id="btnSpendRefresh" type="button">Обновить</button>
      <div class="note" id="spendTodayMsg"></div>
    </div>
  </div>

  <div class="card">
    <h3>Создание новой РК на основе EPM стран</h3>
    <form id="formCreate" class="form-grid">
      <div><label>Название кампании<input name="name" placeholder="Название"></label></div>
      <div><label>Бюджет в день, $<input name="daily_budget" type="number" step="0.01" value="50"></label></div>
      <div><label>Лимит, $<input name="total_budget" type="number" step="0.01" value="0"></label></div>
      <div><label>Min EPM (фильтр стран)<input name="min_epm" type="number" step="0.01" value="0.10"></label></div>
      <div><label>Макс стран<input name="max_countries" type="number" value="10"></label></div>
      <div><label>Базовый CPM, $<input name="base_cpm" type="number" step="0.001" value="0.05"></label></div>
      <div style="grid-column:1/-1"><label>Override payload (JSON, опционально)<textarea name="extra_json" rows="4" placeholder='{"extra":"values"}'></textarea></label></div>
      <input type="hidden" name="action" value="create_campaign">
      <button class="btn" type="submit">Создать РК</button>
      <div id="msgCreate" class="note"></div>
    </form>
  </div>

  <div class="card">
    <h3>Блэклист паблишеров (по РК)</h3>
    <form id="formBL" class="form-grid">
      <div><label>ID кампании<input name="campaign_id" placeholder="12345" required></label></div>
      <div style="grid-column:1/-1"><label>Publisher IDs (через запятую или перенос строки)<textarea name="publishers" rows="4" placeholder="4794459, 4948160, ..."></textarea></label></div>
      <input type="hidden" name="action" value="blacklist_publishers">
      <button class="btn danger" type="submit">Отправить блэклист</button>
      <div id="msgBL" class="note"></div>
    </form>
  </div>

  <div class="card">
    <h3>Изменение ставок (CPM)</h3>
    <form id="formBid" class="form-grid">
      <div><label>ID кампании<input name="campaign_id" placeholder="12345" required></label></div>
      <div><label>Новый CPM, $ (по умолчанию)<input name="cpm" type="number" step="0.001" value="0.05"></label></div>
      <div><label>ГЕО таргет (опц.)<input name="geo" placeholder="US,GB,DE"></label></div>
      <input type="hidden" name="action" value="update_bids">
      <button class="btn" type="submit">Изменить ставки</button>
      <div id="msgBid" class="note"></div>
    </form>
  </div>

  <div class="note">Токен (из автоматизации/конфига): <code class="k"><?= htmlspecialchars($tokenPreview) ?></code> • API: <code class="k"><?= htmlspecialchars($apiBasePreview) ?></code></div>

  <div class="card">
    <h3>DIAGNOSTICS: Request/Response Trace</h3>
    <div class="diag" id="diagBox">
      <div class="muted">Диагностика появится после первого запроса. Токены и пароли маскируются.</div>
    </div>
  </div>
</div>
</div>

<script>
const $ = s=>document.querySelector(s);
const API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
const AUTO_CREATE = <?= $autoCreate ? 'true' : 'false' ?>;

function safeJsonStringify(o){
  try { return JSON.stringify(o, null, 2); } catch(e){ return String(o); }
}
function maskSensitive(s){
  if (!s) return s;
  // mask any token-like sequences
  return String(s)
    .replace(/(X-Auth-Token["':\s]*)([A-Za-z0-9_\-=]{8,})/ig, (_,p,token)=>p + (token.slice(0,4)+'…'+token.slice(-2)))
    .replace(/("token"\s*:\s*")([^"]{8,})(")/ig, (_,a,b,c)=>a + (b.slice(0,4)+'…'+b.slice(-2)) + c);
}
function appendDiag(parts){
  const box = $('#diagBox');
  const now = new Date().toISOString();
  const lines = [];
  if (parts.title) lines.push('['+now+'] '+parts.title);
  if (parts.method || parts.url) lines.push('HTTP: ' + (parts.method||'') + ' ' + (parts.url||''));
  if (parts.status !== undefined) lines.push('Status: ' + parts.status + (parts.statusText ? (' '+parts.statusText) : ''));
  if (parts.payload) lines.push('Payload: ' + safeJsonStringify(parts.payload));
  if (parts.responseText !== undefined) {
    const preview = (typeof parts.responseText === 'string') ? parts.responseText : safeJsonStringify(parts.responseText);
    lines.push('Response: ' + maskSensitive(preview));
  }
  if (parts.error) lines.push('Error: ' + parts.error);
  const pre = document.createElement('pre');
  pre.textContent = lines.join('\n');
  box.appendChild(pre);
}

async function postJSON(url, formOrData){
  let body;
  let payloadView = {};
  if (formOrData instanceof HTMLFormElement) {
    body = new FormData(formOrData);
  } else if (formOrData instanceof FormData) {
    body = formOrData;
  } else {
    body = new FormData();
    for (const k in (formOrData||{})) body.append(k, formOrData[k]);
  }
  try {
    // Build payload view (for diagnostics)
    body.forEach((v,k)=>{
      if (typeof v === 'string') {
        // mask potentially sensitive fields by name
        const key = (k||'').toLowerCase();
        if (key.includes('token') || key.includes('password') || key.includes('auth')) {
          payloadView[k] = v.length > 8 ? (v.slice(0,4)+'…'+v.slice(-2)) : '***';
        } else {
          payloadView[k] = v;
        }
      } else {
        payloadView[k] = '[binary]';
      }
    });
  } catch(e){}
  let res, text;
  try{
    res = await fetch(url, { method:'POST', body, credentials:'same-origin' });
    text = await res.text();
  }catch(err){
    appendDiag({
      title: 'Network error',
      method: 'POST',
      url: url,
      status: -1,
      payload: payloadView,
      error: String(err && err.message || err)
    });
    return [false, null, String(err)];
  }
  let data=null;
  try{ data = JSON.parse(text); }catch(e){}
  appendDiag({
    title: 'API call trace',
    method: 'POST',
    url: url,
    status: res.status,
    statusText: res.statusText,
    payload: payloadView,
    responseText: text
  });
  return [res.ok, data, text];
}
function formatMoney(v){
  if (v == null || isNaN(v)) return '—';
  const n = Number(v);
  const digits = Math.abs(n) < 1 ? 5 : 2;
  return n.toFixed(digits);
}

// Spend today UI
const spendMsg = document.getElementById('spendTodayMsg');
const spendVal = document.getElementById('spendTodayValue');
const spendCur = document.getElementById('spendTodayCur');
async function fetchSpendToday(){
  spendMsg.textContent = 'Загрузка…';
  spendVal.textContent = '…';
  spendCur.textContent = '';
  const tz = (Intl.DateTimeFormat().resolvedOptions().timeZone || '').toString();
  const fd = new FormData();
  fd.append('action', 'spend_today');
  fd.append('tz', tz);
  const [ok, data, raw] = await postJSON(API_URL, fd);
  if (ok && data && (data.ok || data.spend!==undefined)) {
    spendVal.textContent = formatMoney(data.spend ?? data.total ?? data.value ?? 0);
    spendCur.textContent = data.currency ? (' '+data.currency) : ' $';
    spendMsg.textContent = data.desc || 'OK';
  } else {
    spendMsg.textContent = 'Ошибка: '+((data && (data.error||data.message)) || String(raw).slice(0,200));
    spendVal.textContent = '—';
  }
}
document.getElementById('btnSpendRefresh').addEventListener('click', fetchSpendToday);
document.addEventListener('DOMContentLoaded', fetchSpendToday);

// Forms
const msgCreate = document.getElementById('msgCreate');
document.getElementById('formCreate').addEventListener('submit', async (e)=>{
  e.preventDefault(); msgCreate.textContent='…';
  const [ok, data, raw] = await postJSON(API_URL, e.target);
  msgCreate.textContent = (ok && data?.ok) ? ('OK: '+(data.desc||'')) : ('Ошибка: '+(data?.error || String(raw).slice(0,400)));
});
const msgBL = document.getElementById('msgBL');
document.getElementById('formBL').addEventListener('submit', async (e)=>{
  e.preventDefault(); msgBL.textContent='…';
  const [ok, data, raw] = await postJSON(API_URL, e.target);
  msgBL.textContent = (ok && data?.ok) ? ('OK: '+(data.desc||'')) : ('Ошибка: '+(data?.error || String(raw).slice(0,400)));
});
const msgBid = document.getElementById('msgBid');
document.getElementById('formBid').addEventListener('submit', async (e)=>{
  e.preventDefault(); msgBid.textContent='…';
  const [ok, data, raw] = await postJSON(API_URL, e.target);
  msgBid.textContent = (ok && data?.ok) ? ('OK: '+(data.desc||'')) : ('Ошибка: '+(data?.error || String(raw).slice(0,400)));
});

// Auto-fill + auto-submit for creating campaign on page load
document.addEventListener('DOMContentLoaded', async ()=>{
  try{
    const form = document.getElementById('formCreate');
    if (!form) return;

    // Autocomplete sensible defaults
    const now = new Date();
    const pad = n => String(n).padStart(2,'0');
    const stamp = now.getFullYear()+'-'+pad(now.getMonth()+1)+'-'+pad(now.getDate())+' '+pad(now.getHours())+':'+pad(now.getMinutes());
    const nameEl = form.querySelector('input[name="name"]');
    if (nameEl && !nameEl.value) nameEl.value = 'Auto MyBid ' + stamp;

    // Ensure numeric defaults if empty
    const setIfEmpty = (sel, val) => { const el=form.querySelector(sel); if (el && (el.value==='' || el.value==null)) el.value = val; };
    setIfEmpty('input[name="daily_budget"]', '50');
    setIfEmpty('input[name="total_budget"]', '0');
    setIfEmpty('input[name="min_epm"]', '0.10');
    setIfEmpty('input[name="max_countries"]', '10');
    setIfEmpty('input[name="base_cpm"]', '0.05');

    if (AUTO_CREATE) {
      // Auto-submit once on load
      form.dispatchEvent(new Event('submit', {cancelable:true, bubbles:true}));
    } else {
      appendDiag({ title: 'Auto-create disabled (?auto=0)' });
    }
  }catch(e){
    appendDiag({ title:'Auto-init error', error: String(e && e.message || e) });
  }
});
</script>
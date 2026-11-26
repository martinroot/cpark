<?php
if (($_COOKIE['log'] ?? '') !== 'OK' || ($_COOKIE['pass'] ?? '') !== 'OK') {
    http_response_code(403);
    exit;
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <div>
      <h1 class="h2">Пилот Qwen по данным трекера</h1>
      <p class="text-muted mb-0">Локальная панель сбора и разметки диагностических срезов.</p>
    </div>
  </div>
  <div class="alert alert-info" role="status">
    Панель намеренно доступна только на localhost сервера. Откройте SSH-туннель в терминале своей рабочей машины, затем нажмите кнопку ниже.
  </div>
  <section class="card mb-3">
    <div class="card-body">
      <h2 class="h5">1. Откройте туннель</h2>
      <pre class="p-3 bg-light border rounded"><code>ssh -N -L 8093:127.0.0.1:8093 main@145.223.69.147</code></pre>
      <p class="text-muted">Оставьте терминал открытым, пока работаете с пилотом.</p>
      <a class="btn btn-primary" href="http://127.0.0.1:8093/" target="_blank" rel="noopener noreferrer">2. Открыть панель пилота ↗</a>
    </div>
  </section>
  <section class="card mb-3">
    <div class="card-body">
      <h2 class="h5">Подключённый срез</h2>
      <p class="mb-1">Read-only источник `rtb_report` → база `push`; агрегаты кампаний 1290, 1291 и 1292 за текущий день трекера (MSK, UTC+03:00).</p>
      <p class="mb-1">Расход/клики берутся из `click`; payout связывается с кликом по `postback_log.subid` и `click.id`. IP, subid, токены и рефереры в набор не попадают.</p>
      <p class="mb-0">Панель и сбор работают локально. Qwen inference/LoRA пока отключены: на этом VPS нет GPU, локального llama-server и чекпоинта модели. Сейчас доступны правила и сбор подтверждаемых примеров.</p>
    </div>
  </section>
</main>

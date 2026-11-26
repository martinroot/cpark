<?php
// Заглушка-страница: генерация новых РК в MyBid
// Не ломает окружение/БД, без внешних зависимостей.
$q = $_GET;
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$base = (basename($script) === 'index.php') ? rtrim(dirname($script), '/') : rtrim(dirname(dirname($script)), '/');
if ($base === '') $base = '/';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>MyBid — Генерация новых РК (заглушка)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { color-scheme: light dark; }
    body {
      margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Arial, sans-serif;
      background: #f7f7f9; color: #222;
    }
    .wrap { max-width: 900px; margin: 32px auto; background: #fff; border-radius: 10px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
    h1 { margin: 0 0 12px; font-size: 22px; }
    .muted { color: #666; font-size: 14px; margin-bottom: 18px; }
    .card { border: 1px solid #e7e7ea; border-radius: 8px; padding: 16px; margin: 12px 0; background: #fafafb; }
    .card h3 { margin: 0 0 8px; font-size: 16px; }
    ul { margin: 8px 0 0 18px; }
    .actions { display: flex; gap: 12px; margin-top: 18px; flex-wrap: wrap; }
    .btn {
      display: inline-block; padding: 10px 14px; border-radius: 8px; text-decoration: none; font-weight: 600;
      background: #2d6cdf; color: #fff;
    }
    .btn.secondary { background: #e9ecf5; color: #1a1f36; }
    .note { font-size: 13px; color: #555; margin-top: 8px; }
    code, pre { background: #f3f4f8; padding: 2px 6px; border-radius: 6px; }
  </style>
  <meta http-equiv="Content-Security-Policy" content="default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'">
</head>
<body>
  <div style="padding:10px"><a class="btn secondary" href="<?= htmlspecialchars($base) ?>/?p=api_sources_mybid">← Назад к списку кампаний/связкам</a></div>
  <div class="wrap">
    <h1>Генерация новых РК (MyBid) — заглушка</h1>
    <div class="muted">Этот раздел подготовлен для последующей автоматической генерации рекламных кампаний через MyBid API.</div>

    <div class="card">
      <h3>Задача раздела</h3>
      <ul>
        <li>Создание новых РК в MyBid по заданным правилам (например, по EPM стран).</li>
        <li>Автоматическое сохранение маппинга SOURCE_ID → CAMP_ID в нашей системе.</li>
        <li>Валидация на дубли перед созданием и логирование ошибок.</li>
        <li>Совместимость с текущим окружением, роутингом и БД без их модификации.</li>
      </ul>
    </div>

    <div class="card">
      <h3>Как это будет работать</h3>
      <ul>
        <li>Форма с параметрами РК (название, стартовая ставка, бюджеты, таргетинги).</li>
        <li>Вызов автономного скрипта автосоздания РК (CLI/веб), который уже присутствует в репозитории.</li>
        <li>Запись результата (успех/ошибка) и связки идентификаторов в БД.</li>
      </ul>
      <div class="note">На этом этапе реализована только заглушка интерфейса и ссылка на автономный скрипт.</div>
    </div>

    <div class="card">
      <h3>Автономный файл для генерации РК</h3>
      <p>Доступен существующий автономный скрипт:</p>
      <pre>auto/autosetup/mybid_epm_autocreate.php</pre>
      <div class="actions">
        <a class="btn" href="<?= htmlspecialchars($base) ?>/auto/autosetup/mybid_epm_autocreate.php" target="_blank" rel="noopener">Открыть автономный файл</a>
        <a class="btn secondary" href="<?= htmlspecialchars($base) ?>/page/mybid/index.php">К инструментам MyBid</a>
      </div>
      <div class="note">В браузере скрипт выводит текстовый результат. Для production-потоков предполагается запуск из CLI/cron.</div>
    </div>

    <div class="card">
      <h3>Технические примечания</h3>
      <ul>
        <li>API-ключ и базовый URL берутся из существующей конфигурации MyBid.</li>
        <li>При интеграции UI будет использовать уже готовые клиенты и вспомогательные файлы проекта.</li>
        <li>Существующий роутинг и БД не изменяются.</li>
      </ul>
    </div>

    <div class="card">
      <h3>Примеры автопроцессов, которые уже используются</h3>
      <ul>
        <li>
          Autobidder (обновление CPC на уровне кампании):
          <code>auto/module28.php</code>
          <div class="note">Логика: CPC ≈ EPC/2 по статистике за 60 минут. Параметры: camp_id, source_id, source_camp.</div>
        </li>
        <li>
          Антибот (отправка token1 в blacklist кампании):
          <code>auto/module26.php</code>
          <div class="note">Фильтрация ботов по сигналам/iframe, отправка в MyBid blacklist. Параметры: camp_id, source_id, source_camp, min_clicks, период.</div>
        </li>
      </ul>
    </div>

    <div class="note">
      Следующий шаг: подключить форму параметров и связать вызов автономного скрипта с обработкой результата, а также записью маппинга SOURCE_ID → CAMP_ID.
    </div>
  </div>
</body>
</html>

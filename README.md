# RTB tracker (velvetflux.click)

Исходный код RTB-трекера / клик-трекера сети maximhot.

## Состав

- `click.php`, `postback.php`, `get_url.php`, `include_click.php` — ядро приёма кликов и постбеков.
- `page/` — админ-интерфейс (дашборд, статистика по GEO/паблишерам, редакторы кампаний, офферов и сплитов).
- `auto/`, `auto.php` — фоновые модули (Kadam, MyBid, Propeller, ClickAdu и др.). Часть historical-скриптовhas синтаксические ошибки в проде и не используется.
- `config/`, `include/`, `js/`, `css/`, `sql/`, `api_docs/` — конфигурация, хелперы, фронтенд, SQL-шаблоны, спецификации API.

## Важно: секреты удалены

Репозиторий публичный. Все реальные ключи/токены/пароли заменены на плейсхолдеры вида
`<API_KEY>`, `<API_TOKEN>`, `<API_BEARER_TOKEN>`, `<TELEGRAM_BOT_TOKEN>`,
`<TELEGRAM_CHAT_ID>`, `<KADAM_SECRET_KEY>`, `<CLICKADU_TOKEN>`,
`<ROTATOR_BEARER>`, `<TRACKER_PASSWORD>`, `<CONVERSION_KEY>`.

**Не коммитьте реальные секреты.** Перед деплоем подставьте значения из защищённых
источников на сервере (/env, `/etc/...`, CRM), но не в исходники репо.

База данных: `push` (MySQL 8.0), пользователь и пароль читаются из
`/etc/rtb-migration/db_password`, хардкода в репо нет.

Часовой пояс: интерфейс и метки кликов в MSK (`+03:00`), PHP CLI в UTC —
в cron не задавать часы, только `*/N`.

## История

Перенесено с production-сервера 145.223.69.147 (профиль main).
Исходная директория: `/var/www/velvetflux.click/rtb`.

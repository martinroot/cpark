<?php
// Clickadilla API configuration
return [
    'api_base' => rtrim(getenv('CLICKADILLA_API_BASE') ?: 'https://core.clickadilla.com/api/v1', '/'),
    'token' => getenv('CLICKADILLA_TOKEN') ?: '',
    'timeout' => (int)(getenv('CLICKADILLA_TIMEOUT') ?: 10),
    'connect_timeout' => (int)(getenv('CLICKADILLA_CONNECT_TIMEOUT') ?: 5),
    'user_agent' => getenv('CLICKADILLA_UA') ?: 'RTB-Dashboard/1.0 (+clickadilla)',
    'page_size' => (int)(getenv('CLICKADILLA_PAGE_SIZE') ?: 25),
];

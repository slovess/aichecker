

<?php

return [
    'api_key' => env('YANDEX_API_KEY', ''),
    'folder_id' => env('YANDEX_FOLDER_ID', ''),
    'model_uri' => env('YANDEX_MODEL_URI', 'gpt://' . env('YANDEX_FOLDER_ID') . '/yandexgpt-lite'),
    // verify: set to true in production so curl verifies SSL; set to false for local dev if you have SSL issues
    'verify' => env('YANDEX_VERIFY', false),
];
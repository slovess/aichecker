<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YandexGptClient
{
    /** @var string URL эндпоинта YandexGPT API */
    protected const API_URL = 'https://llm.api.cloud.yandex.net/foundationModels/v1/completion';

    /** @var string API-ключ */
    protected string $apiKey;

    /** @var string URI используемой модели */
    protected string $modelUri;

    /**
     * Конструктор класса. Laravel автоматически передаст сюда значения из config/yandexgpt.php
     */
    public function __construct()
    {
        $this->apiKey = config('yandexgpt.api_key');
        $this->modelUri = config('yandexgpt.model_uri');

        if (empty($this->apiKey) || empty($this->modelUri)) {
            throw new \InvalidArgumentException('YandexGPT API Key или Model URI не настроены в .env файле.');
        }
    }

    /**
     * Отправляет текст на анализ в YandexGPT.
     *
     * @param string $systemPrompt Системный промпт (инструкция для модели).
     * @param string $userText Текст пользователя для анализа.
     * @return string|array
     */
    public function analyzeText(string $systemPrompt, string $userText)
    {
        try {
            $verify = config('yandexgpt.verify', false);

            $response = Http::withToken($this->apiKey, 'Api-Key') // Устанавливаем правильный заголовок авторизации
                ->withOptions([
                    // По умолчанию отключаем проверку SSL для внутреннего окружения, можно включить в config/yandexgpt.php
                    'verify' => $verify,
                ])
                ->timeout(180) // Увеличиваем таймаут запроса до 180 секунд
                ->post(self::API_URL, [
                    'modelUri' => $this->modelUri,
                    'completionOptions' => [
                        'stream' => false,
                        'temperature' => 0.2, // Низкая температура для более предсказуемых ответов
                        'maxTokens' => '2000',
                    ],
                    'messages' => [
                        [
                            'role' => 'system',
                            'text' => $systemPrompt,
                        ],
                        [
                            'role' => 'user',
                            'text' => $userText,
                        ],
                    ],
                ]);

            // Если запрос не прошел (ошибка 4xx или 5xx), выбрасываем исключение
            $response->throw();

            // Извлекаем текстовый ответ из JSON-структуры
            return $response->json('result.alternatives.0.message.text');

        } catch (\Throwable $e) {
            // Логируем ошибку для отладки
            Log::error('YandexGPT API request failed: ' . $e->getMessage());

            // Возвращаем структуру с ошибкой, чтобы фронтенд мог ее обработать
            return [
                'error' => 'Запрос к YandexGPT не удался',
                'message' => $e->getMessage(),
            ];
        }
    }
}
<?php
class ChatGPT {
    private $endpoint;
    private $apiKey;
    private $languageModel;
    private $systemMessage;

    public function __construct(
        $apiKey,
        $languageModel = 'gemini-3.5-flash-lite',
        $systemMessage = '',
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
    ) {
        $this->endpoint = rtrim($endpoint, '/') . '/';
        $this->apiKey = trim((string) $apiKey);
        $this->languageModel = trim((string) $languageModel) ?: 'gemini-3.5-flash-lite';
        $this->systemMessage = trim((string) $systemMessage);
    }

    public function sendMessage($question, $sessionId = null) {
        $url = $this->endpoint . rawurlencode($this->languageModel) . ':generateContent';

        $headers = [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $this->apiKey,
        ];

        $data = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => (string) $question]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
            ]
        ];

        if ($this->systemMessage !== '') {
            $data['system_instruction'] = [
                'parts' => [
                    ['text' => $this->systemMessage]
                ]
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 25,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("Bağlantı hatası: $error");
        }

        curl_close($ch);

        return [
            'http_code' => $httpCode,
            'body' => $response,
        ];
    }
}
?>

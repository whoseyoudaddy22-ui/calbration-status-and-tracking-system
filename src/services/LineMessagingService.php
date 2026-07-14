<?php

/**
 * LINE Messaging API (Push Message) client — LINE Notify is not used because
 * it was discontinued 2025-03-31 (see CLAUDE.md Tech Stack notes).
 */
class LineMessagingService
{
    private const PUSH_ENDPOINT = 'https://api.line.me/v2/bot/message/push';

    private ?string $accessToken;
    private ?string $targetId;

    public function __construct()
    {
        $this->accessToken = getenv('LINE_CHANNEL_ACCESS_TOKEN') ?: null;
        $this->targetId = getenv('LINE_TARGET_ID') ?: null;
    }

    public function isConfigured(): bool
    {
        return !empty($this->accessToken) && !empty($this->targetId);
    }

    /**
     * @throws RuntimeException when the API call fails or credentials are missing
     */
    public function pushText(string $text): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('LINE_CHANNEL_ACCESS_TOKEN or LINE_TARGET_ID is not set in .env');
        }

        $payload = json_encode([
            'to' => $this->targetId,
            'messages' => [['type' => 'text', 'text' => $text]],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init(self::PUSH_ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->accessToken,
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('LINE push request failed: ' . $curlError);
        }

        if ($httpCode !== 200) {
            throw new RuntimeException("LINE push request returned HTTP {$httpCode}: {$response}");
        }
    }
}

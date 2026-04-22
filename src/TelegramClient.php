<?php

declare(strict_types=1);

namespace App;

final class TelegramClient
{
    public function __construct(
        private readonly string $botToken
    ) {
    }

    public function sendMessage(int $chatId, string $text, ?array $replyMarkup = null): void
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = json_encode($replyMarkup, JSON_UNESCAPED_UNICODE);
        }

        $this->request('sendMessage', $payload);
    }

    public function sendPhoto(int $chatId, string $photoUrl, string $caption): void
    {
        $payload = [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ];

        $this->request('sendPhoto', $payload);
    }

    private function request(string $method, array $payload): void
    {
        $url = sprintf('https://api.telegram.org/bot%s/%s', $this->botToken, $method);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 10,
        ]);

        curl_exec($ch);
        curl_close($ch);
    }
}

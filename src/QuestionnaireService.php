<?php

declare(strict_types=1);

namespace App;

use App\Models\SurveyResult;

final class QuestionnaireService
{
    private const QUESTIONS = [
        'name' => 'Как вас зовут?',
        'age' => 'Сколько вам лет?',
        'city' => 'Из какого вы города?',
        'feedback' => 'Что вы хотите улучшить в нашем сервисе?',
    ];

    public function __construct(
        private readonly string $storageFile,
        private readonly string $adminEmail,
        private readonly string $fromEmail
    ) {
    }

    public function resetState(int $userId): void
    {
        $state = $this->readState();
        $state[(string)$userId] = [
            'step' => 0,
            'answers' => [],
        ];
        $this->writeState($state);
    }

    public function getCurrentQuestion(int $userId): ?string
    {
        $state = $this->readState();
        $userState = $state[(string)$userId] ?? null;
        if ($userState === null) {
            return null;
        }

        $keys = array_keys(self::QUESTIONS);
        $step = $userState['step'] ?? 0;
        if (!isset($keys[$step])) {
            return null;
        }

        return self::QUESTIONS[$keys[$step]];
    }

    public function processAnswer(int $userId, string $answer): array
    {
        $state = $this->readState();
        $userState = $state[(string)$userId] ?? [
            'step' => 0,
            'answers' => [],
        ];

        $keys = array_keys(self::QUESTIONS);
        $step = $userState['step'] ?? 0;

        if (!isset($keys[$step])) {
            return ['done' => true, 'nextQuestion' => null];
        }

        $currentKey = $keys[$step];
        $userState['answers'][$currentKey] = trim($answer);
        $userState['step'] = $step + 1;
        $state[(string)$userId] = $userState;
        $this->writeState($state);

        if (!isset($keys[$userState['step']])) {
            $this->saveSurveyResult($userId, $userState['answers']);
            $this->sendResultsEmail($userId, $userState['answers']);
            unset($state[(string)$userId]);
            $this->writeState($state);

            return ['done' => true, 'nextQuestion' => null];
        }

        $nextKey = $keys[$userState['step']];

        return ['done' => false, 'nextQuestion' => self::QUESTIONS[$nextKey]];
    }

    private function sendResultsEmail(int $userId, array $answers): void
    {
        $subject = 'Новый результат опроса Telegram-бота';
        $lines = [
            'Пользователь ID: ' . $userId,
            '',
            'Ответы:',
        ];

        foreach ($answers as $key => $value) {
            $lines[] = sprintf('- %s: %s', $key, $value);
        }

        $body = implode(PHP_EOL, $lines);
        $headers = [
            'From: ' . $this->fromEmail,
            'Reply-To: ' . $this->fromEmail,
            'Content-Type: text/plain; charset=UTF-8',
        ];

        @mail($this->adminEmail, $subject, $body, implode("\r\n", $headers));
    }

    private function saveSurveyResult(int $userId, array $answers): void
    {
        SurveyResult::query()->create([
            'user_id' => $userId,
            'name' => $answers['name'] ?? null,
            'age' => $answers['age'] ?? null,
            'city' => $answers['city'] ?? null,
            'feedback' => $answers['feedback'] ?? null,
            'answers_json' => json_encode($answers, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function readState(): array
    {
        if (!is_file($this->storageFile)) {
            return [];
        }

        $content = file_get_contents($this->storageFile);
        if ($content === false || $content === '') {
            return [];
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function writeState(array $state): void
    {
        file_put_contents($this->storageFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

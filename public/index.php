<?php

declare(strict_types=1);

use App\QuestionnaireService;
use App\TelegramClient;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require_once __DIR__ . '/../src/bootstrap.php';

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

$app->post('/', function (Request $request, Response $response): Response {
    $botToken = $_ENV['TELEGRAM_BOT_TOKEN'] ?? null;
    $adminEmail = $_ENV['ADMIN_EMAIL'] ?? null;
    $fromEmail = $_ENV['FROM_EMAIL'] ?? 'bot@example.com';
    $webhookSecret = $_ENV['BOT_WEBHOOK_SECRET'] ?? '';

    if ($botToken === null || $adminEmail === null) {
        $response->getBody()->write('Config error');
        return $response->withStatus(500);
    }

    if ($webhookSecret !== '') {
        $header = $request->getHeaderLine('X-Telegram-Bot-Api-Secret-Token');
        if (!hash_equals($webhookSecret, $header)) {
            $response->getBody()->write('Forbidden');
            return $response->withStatus(403);
        }
    }

    $update = $request->getParsedBody();
    if (!is_array($update) || !isset($update['message'])) {
        $response->getBody()->write('ok');
        return $response->withStatus(200);
    }

    $message = $update['message'];
    $chatId = (int)($message['chat']['id'] ?? 0);
    $userId = (int)($message['from']['id'] ?? 0);
    $text = trim((string)($message['text'] ?? ''));

    if ($chatId === 0 || $userId === 0 || $text === '') {
        $response->getBody()->write('ok');
        return $response->withStatus(200);
    }

    $telegram = new TelegramClient($botToken);
    $questionnaire = new QuestionnaireService(
        __DIR__ . '/../storage/questionnaire_state.json',
        $adminEmail,
        $fromEmail
    );

    $mainMenu = [
        'keyboard' => [
            [['text' => '/start'], ['text' => '/survey']],
            [['text' => '/test1'], ['text' => '/test2']],
        ],
        'resize_keyboard' => true,
    ];

    switch ($text) {
        case '/start':
            $telegram->sendMessage(
                $chatId,
                "Привет! Я бот-опросник.\n\nКоманды:\n/survey - начать опрос\n/test1 - показать тест 1\n/test2 - показать тест 2",
                $mainMenu
            );
            break;

        case '/survey':
            $questionnaire->resetState($userId);
            $firstQuestion = $questionnaire->getCurrentQuestion($userId) ?? 'Ошибка инициализации опроса.';
            $telegram->sendMessage($chatId, "Начинаем опрос.\n\n" . $firstQuestion, $mainMenu);
            break;

        case '/test1':
            $telegram->sendPhoto(
                $chatId,
                'https://picsum.photos/seed/test1/800/400',
                "Тест 1\n\nЭто пример текста для команды /test1."
            );
            break;

        case '/test2':
            $telegram->sendPhoto(
                $chatId,
                'https://picsum.photos/seed/test2/800/400',
                "Тест 2\n\nЭто пример текста для команды /test2."
            );
            break;

        default:
            $currentQuestion = $questionnaire->getCurrentQuestion($userId);
            if ($currentQuestion !== null) {
                $result = $questionnaire->processAnswer($userId, $text);
                if ($result['done'] === true) {
                    $telegram->sendMessage($chatId, 'Спасибо! Опрос завершен. Результаты отправлены на email и в БД.', $mainMenu);
                } else {
                    $telegram->sendMessage($chatId, (string)$result['nextQuestion'], $mainMenu);
                }
                break;
            }

            $telegram->sendMessage(
                $chatId,
                "Неизвестная команда.\nИспользуйте /start, /survey, /test1 или /test2.",
                $mainMenu
            );
            break;
    }

    $response->getBody()->write('ok');
    return $response->withStatus(200);
});

$app->run();

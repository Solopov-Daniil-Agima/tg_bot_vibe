# Telegram бот-опросник на PHP 8+ (Slim + Eloquent)

Готовый шаблон Telegram-бота с функциями:
- опросник (`/survey`) с сохранением прогресса;
- сохранение результатов опроса в БД;
- отправка результатов опроса на email;
- команды `/test1` и `/test2` (текст + картинка);
- простое меню-клавиатура.

## 1) Требования

- PHP 8.0+
- Composer
- Включенный `curl`
- Почтовая отправка через `mail()` (или настроенный SMTP/Sendmail в системе)
- Публичный HTTPS URL для webhook (например, через VPS, nginx, Caddy, Cloudflare Tunnel, ngrok)

## 2) Настройка

1. Установите зависимости:

```bash
composer install
```

2. Скопируйте `.env.example` в `.env`:

```bash
cp .env.example .env
```

3. Заполните переменные:

- `TELEGRAM_BOT_TOKEN` - токен от `@BotFather`
- `ADMIN_EMAIL` - куда отправлять результаты опроса
- `FROM_EMAIL` - email отправителя
- `BOT_WEBHOOK_SECRET` - любой секрет для защиты webhook
- `DB_DRIVER` - `mysql` (по умолчанию) или `mysql`
- `DB_DATABASE` - путь имя БД MySQL
- `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` - для MySQL

4. Выполните миграцию:

```bash
php scripts/migrate.php
```

## 3) Локальный запуск

```bash
php -S 0.0.0.0:8080 -t public
```

Webhook точка входа: `https://ваш-домен/` (или `/index.php`).

## 4) Регистрация webhook в Telegram

Выполните (замените значения):

```bash
curl -X POST "https://api.telegram.org/bot<TELEGRAM_BOT_TOKEN>/setWebhook" \
  -d "url=https://your-domain.com/" \
  -d "secret_token=<BOT_WEBHOOK_SECRET>"
```

Проверить webhook:

```bash
curl "https://api.telegram.org/bot<TELEGRAM_BOT_TOKEN>/getWebhookInfo"
```

## 5) Поведение бота

- `/start` - приветствие и меню
- `/survey` - запуск опроса:
  - Как вас зовут?
  - Сколько вам лет?
  - Из какого вы города?
  - Что вы хотите улучшить в нашем сервисе?
- После последнего ответа бот:
  - сохраняет результат в таблицу `survey_results`
  - отправляет результат на `ADMIN_EMAIL`
- `/test1` - текст + случайная картинка
- `/test2` - текст + случайная картинка

## 6) Куда смотреть код

- `public/index.php` - основной обработчик webhook и команд
- `src/bootstrap.php` - загрузка окружения и инициализация Eloquent
- `src/TelegramClient.php` - вызовы Telegram Bot API
- `src/QuestionnaireService.php` - логика опросника, запись в БД и отправка email
- `src/Models/SurveyResult.php` - модель результата опроса
- `scripts/migrate.php` - создание таблицы `survey_results`

## 7) Дальше можно улучшить

- подключить SMTP (например, PHPMailer) вместо `mail()`;
- хранить не только итоги, но и состояние опроса в БД;
- добавить кнопки "Пропустить" и валидацию ответов;
- добавить админ-команду для просмотра статистики.

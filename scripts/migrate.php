<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

require_once __DIR__ . '/../src/bootstrap.php';

$databasePath = __DIR__ . '/../' . ($_ENV['DB_DATABASE'] ?? 'storage/database.sqlite');
if (($_ENV['DB_DRIVER'] ?? 'sqlite') === 'sqlite' && !is_file($databasePath)) {
    touch($databasePath);
}

if (!Capsule::schema()->hasTable('survey_results')) {
    Capsule::schema()->create('survey_results', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->string('name')->nullable();
        $table->string('age')->nullable();
        $table->string('city')->nullable();
        $table->text('feedback')->nullable();
        $table->longText('answers_json');
        $table->timestamps();
    });
}

echo "Migrations completed.\n";

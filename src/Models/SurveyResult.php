<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class SurveyResult extends Model
{
    protected $table = 'survey_results';

    protected $fillable = [
        'user_id',
        'name',
        'age',
        'city',
        'feedback',
        'answers_json',
    ];
}

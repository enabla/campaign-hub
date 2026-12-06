<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TranslationGlossary extends Model
{
    protected $fillable = [
        'term_en',
        'preferred_sw',
        'context_note',
    ];
}
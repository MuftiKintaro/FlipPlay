<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'title',
        'type',
        'genre',
        'rating',
        'description',
        'thumbnail_path',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    // [UAP QUIZ] Relasi One-to-Many: media sebagai jawaban benar pada soal kuis.
    public function quizQuestionsAsCorrect(): HasMany
    {
        return $this->hasMany(QuizQuestion::class, 'correct_media_id');
    }

    // [UAP QUIZ] Relasi One-to-Many: media sebagai jawaban yang dipilih pengguna pada soal kuis.
    public function quizQuestionsAsSelected(): HasMany
    {
        return $this->hasMany(QuizQuestion::class, 'selected_media_id');
    }
}

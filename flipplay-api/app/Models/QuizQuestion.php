<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// [UAP QUIZ] Model Eloquent untuk tabel quiz_questions beserta relasi ke User dan Media.
class QuizQuestion extends Model
{
    protected $table = 'quiz_questions';

    protected $fillable = [
        'user_id',
        'correct_media_id',
        'selected_media_id',
        'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }

    /**
     * Relasi ke pengguna pemilik soal.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke media yang menjadi jawaban benar.
     */
    public function correctMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'correct_media_id');
    }

    /**
     * Relasi ke media yang dipilih pengguna sebagai jawaban.
     */
    public function selectedMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'selected_media_id');
    }

    /**
     * Mengecek apakah soal sudah pernah dijawab.
     * Menggunakan is_correct agar tetap akurat meskipun media distraktor yang dipilih dihapus.
     */
    public function isAnswered(): bool
    {
        return $this->is_correct !== null;
    }
}

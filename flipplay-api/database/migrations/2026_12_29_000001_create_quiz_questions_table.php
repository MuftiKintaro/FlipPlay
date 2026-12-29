<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [UAP QUIZ] Migrasi tabel baru untuk menyimpan data soal kuis tebak judul media.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table) {
            // Identitas soal
            $table->id();

            // [UAP QUIZ] Relasi ke tabel users (pemilik soal)
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // [UAP QUIZ] Relasi ke tabel media sebagai jawaban yang benar
            $table->foreignId('correct_media_id')
                ->constrained('media')
                ->cascadeOnDelete();

            // [UAP QUIZ] Relasi ke tabel media sebagai jawaban pengguna (nullable sebelum dijawab)
            $table->foreignId('selected_media_id')
                ->nullable()
                ->constrained('media')
                ->nullOnDelete();

            // [UAP QUIZ] Hasil jawaban: null (belum dijawab), true (benar), false (salah)
            $table->boolean('is_correct')->nullable();

            // Waktu pembuatan dan perubahan data
            $table->timestamps();

            // [UAP QUIZ] Indeks untuk mempercepat perhitungan skor per pengguna
            $table->index(['user_id', 'is_correct']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};

<?php

namespace Database\Seeders;

use App\Models\Media;
use Illuminate\Database\Seeder;

// [UAP QUIZ] Seeder katalog minimal (6 media) dengan sinopsis yang TIDAK menyebutkan judulnya.
class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'title' => 'Attack on Titan',
                'type' => 'Anime',
                'genre' => 'Action, Dark Fantasy',
                'rating' => 9.0,
                'description' => 'Umat manusia hidup terkurung di dalam tembok raksasa untuk berlindung dari makhluk pemakan manusia. Setelah tembok luar runtuh, seorang pemuda bersumpah membasmi seluruh monster tersebut.',
            ],
            [
                'title' => 'Death Note',
                'type' => 'Anime',
                'genre' => 'Mystery, Thriller',
                'rating' => 8.6,
                'description' => 'Seorang pelajar jenius menemukan buku catatan misterius yang mampu mengakhiri nyawa siapa pun yang namanya tertulis di dalamnya. Ia pun terlibat permainan kucing dan tikus melawan detektif terbaik dunia.',
            ],
            [
                'title' => 'Spirited Away',
                'type' => 'Movie',
                'genre' => 'Adventure, Fantasy',
                'rating' => 8.8,
                'description' => 'Dalam perjalanan pindahan keluarga, seorang gadis kecil tersesat ke dunia para roh tempat kedua orang tuanya berubah menjadi babi. Ia harus bekerja di sebuah pemandian kuno demi membebaskan mereka.',
            ],
            [
                'title' => 'Fullmetal Alchemist: Brotherhood',
                'type' => 'Anime',
                'genre' => 'Action, Adventure',
                'rating' => 9.1,
                'description' => 'Dua bersaudara kehilangan bagian tubuh mereka akibat ritual terlarang untuk menghidupkan kembali sang ibu. Keduanya berkelana melintasi negeri demi menemukan batu bertuah yang dapat memulihkan tubuh mereka.',
            ],
            [
                'title' => 'Your Name',
                'type' => 'Movie',
                'genre' => 'Romance, Drama',
                'rating' => 8.4,
                'description' => 'Seorang remaja laki-laki di kota besar dan seorang gadis dari desa pegunungan secara misterius saling bertukar tubuh saat tertidur. Ketika fenomena itu tiba-tiba berhenti, mereka berusaha saling menemukan melintasi ruang dan waktu.',
            ],
            [
                'title' => 'Steins;Gate',
                'type' => 'Anime',
                'genre' => 'Sci-Fi, Thriller',
                'rating' => 9.1,
                'description' => 'Sekelompok ilmuwan amatir di Akihabara tak sengaja mengubah oven microwave menjadi alat pengirim pesan ke masa lalu. Eksperimen tersebut memicu perubahan garis waktu berbahaya dan mengundang perhatian organisasi rahasia.',
            ],
        ];

        foreach ($items as $item) {
            // [UAP QUIZ] Menggunakan firstOrCreate agar seeder aman dijalankan berulang kali tanpa duplikasi.
            Media::firstOrCreate(
                ['title' => $item['title']],
                $item
            );
        }
    }
}

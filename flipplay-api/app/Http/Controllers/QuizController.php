<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerQuizRequest;
use App\Models\Media;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\DB;

// [UAP QUIZ] Controller untuk fitur Quiz: Media Title Guessing.
class QuizController extends Controller
{
    /**
     * [UAP QUIZ] Mengambil 1 soal baru (acak) untuk pengguna yang sedang login.
     * Endpoint: POST /api/quiz/questions
     *
     * Soal baru selalu boleh diambil meskipun soal sebelumnya belum dijawab.
     * Respons TIDAK memuat jawaban benar, penanda benar, maupun cover/thumbnail media.
     */
    public function generate()
    {
        /** @var \App\Models\User $user */
        $user = auth('api')->user();

        if (Media::count() < 4) {
            return response()->json([
                'message' => 'Katalog minimal harus memiliki 4 media untuk membuat soal kuis.',
            ], 422);
        }

        // [UAP QUIZ] Aturan bisnis #1: pilih 1 media acak sebagai jawaban benar (prioritaskan yang memiliki sinopsis).
        $correctMedia = Media::whereNotNull('description')
            ->where('description', '!=', '')
            ->inRandomOrder()
            ->first() ?? Media::inRandomOrder()->first();

        // [UAP QUIZ] Ambil 3 media berbeda lainnya sebagai pengecoh.
        $distractors = Media::where('id', '!=', $correctMedia->id)
            ->inRandomOrder()
            ->limit(3)
            ->get(['id', 'title']);

        // [UAP QUIZ] Gabungkan jawaban benar + 3 pengecoh, lalu acak urutannya.
        $options = $distractors
            ->push($correctMedia)
            ->map(fn (Media $media) => [
                'id' => $media->id,
                'title' => $media->title,
            ])
            ->shuffle()
            ->values();

        // [UAP QUIZ] Simpan soal dengan identitas pengguna dari token JWT yang terautentikasi.
        $question = QuizQuestion::create([
            'user_id' => $user->id,
            'correct_media_id' => $correctMedia->id,
            'selected_media_id' => null,
            'is_correct' => null,
        ]);

        // [UAP QUIZ] Aturan bisnis #2 & ketentuan teknis #5: hanya kirim id soal, sinopsis, dan 4 pilihan judul.
        return response()->json([
            'data' => [
                'id' => $question->id,
                'synopsis' => $correctMedia->description ?: 'Sinopsis belum tersedia.',
                'options' => $options,
            ],
        ], 201);
    }

    /**
     * [UAP QUIZ] Menjawab soal kuis milik pengguna yang sedang login.
     * Endpoint: POST /api/quiz/questions/{question}/answer
     *
     * Aturan yang dijaga:
     * - Kepemilikan soal (403 jika bukan pemilik)
     * - Validasi media_id ada di katalog (422 jika tidak ada; ID di luar 4 pilihan tetap dihitung salah)
     * - Penolakan jawaban kedua dengan row-level lock dalam transaksi (409)
     * - Penentuan benar/salah sepenuhnya di backend
     * - Judul jawaban benar baru dikembalikan setelah soal dijawab
     */
    public function answer(AnswerQuizRequest $request, QuizQuestion $question)
    {
        /** @var \App\Models\User $user */
        $user = auth('api')->user();
        $selectedMediaId = (int) $request->validated('media_id');

        $result = DB::transaction(function () use ($question, $user, $selectedMediaId) {
            // [UAP QUIZ] Kunci baris soal untuk mencegah race condition (double submit bersamaan).
            $lockedQuestion = QuizQuestion::whereKey($question->id)
                ->lockForUpdate()
                ->firstOrFail();

            // [UAP QUIZ] Aturan bisnis #5: pastikan hanya pemilik soal yang bisa menjawab.
            if ((int) $lockedQuestion->user_id !== (int) $user->id) {
                return ['status' => 403, 'message' => 'Anda tidak memiliki akses untuk menjawab soal ini.'];
            }

            // [UAP QUIZ] Aturan bisnis #4: setiap soal hanya boleh dijawab 1 kali.
            if ($lockedQuestion->isAnswered()) {
                return ['status' => 409, 'message' => 'Soal ini sudah pernah dijawab dan tidak dapat dijawab ulang.'];
            }

            // [UAP QUIZ] Aturan bisnis #3: benar/salah ditentukan backend.
            // Jika media_id valid di katalog tetapi di luar 4 pilihan, perbandingan ini otomatis false (salah).
            $isCorrect = $selectedMediaId === (int) $lockedQuestion->correct_media_id;

            $lockedQuestion->update([
                'selected_media_id' => $selectedMediaId,
                'is_correct' => $isCorrect,
            ]);

            $lockedQuestion->load(['correctMedia:id,title,thumbnail_path', 'selectedMedia:id,title']);

            return ['status' => 200, 'question' => $lockedQuestion];
        });

        if ($result['status'] !== 200) {
            return response()->json([
                'message' => $result['message'],
            ], $result['status']);
        }

        /** @var \App\Models\QuizQuestion $answered */
        $answered = $result['question'];
        $correctMedia = $answered->correctMedia;
        $selectedMedia = $answered->selectedMedia;

        $score = $user->quizQuestions()
            ->where('is_correct', true)
            ->count();

        // [UAP QUIZ] Baru di tahap ini judul (dan thumbnail jika ada) jawaban benar dikirim ke frontend.
        return response()->json([
            'message' => $answered->is_correct
                ? 'Jawaban Anda benar!'
                : 'Jawaban Anda salah.',
            'data' => [
                'id' => $answered->id,
                'is_correct' => (bool) $answered->is_correct,
                'selected_media' => [
                    'id' => $selectedMedia->id,
                    'title' => $selectedMedia->title,
                ],
                'correct_media' => [
                    'id' => $correctMedia->id,
                    'title' => $correctMedia->title,
                    'thumbnail_url' => $correctMedia->thumbnail_path
                        ? asset('storage/' . $correctMedia->thumbnail_path)
                        : null,
                ],
                'score' => $score,
            ],
        ]);
    }

    /**
     * [UAP QUIZ] Melihat skor milik pengguna yang sedang login saja.
     * Endpoint: GET /api/quiz/score
     */
    public function score()
    {
        /** @var \App\Models\User $user */
        $user = auth('api')->user();

        // [UAP QUIZ] Aturan bisnis #5: skor hanya dihitung dari soal milik pengguna terautentikasi.
        $score = $user->quizQuestions()
            ->where('is_correct', true)
            ->count();

        return response()->json([
            'data' => [
                'score' => $score,
            ],
        ]);
    }
}

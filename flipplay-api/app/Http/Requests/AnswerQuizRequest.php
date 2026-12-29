<?php

namespace App\Http\Requests;

use App\Models\QuizQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

// [UAP QUIZ] FormRequest untuk validasi jawaban dan pembatasan kepemilikan soal kuis.
class AnswerQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('api')->user();
        $question = $this->route('question');

        if (! $user || ! $question instanceof QuizQuestion) {
            return false;
        }

        // [UAP QUIZ] Aturan bisnis #5: pengguna hanya boleh menjawab soal miliknya sendiri.
        return (int) $question->user_id === (int) $user->id;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Anda tidak memiliki akses untuk menjawab soal ini.',
        ], 403));
    }

    public function rules(): array
    {
        return [
            // [UAP QUIZ] Ketentuan teknis #4: jawaban dikirim sebagai ID media yang wajib ada di katalog.
            // ID media di luar 4 pilihan tetapi masih ada di katalog tetap diterima dan dihitung salah oleh controller.
            'media_id' => 'required|integer|exists:media,id',
        ];
    }

    public function messages(): array
    {
        return [
            'media_id.required' => 'ID media jawaban wajib diisi.',
            'media_id.integer' => 'ID media jawaban harus berupa angka.',
            'media_id.exists' => 'ID media tidak ditemukan dalam katalog.',
        ];
    }
}

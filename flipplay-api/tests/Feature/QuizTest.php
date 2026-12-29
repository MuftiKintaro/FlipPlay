<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\QuizQuestion;
use App\Models\User;
use Database\Seeders\MediaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

// [UAP QUIZ] Feature test untuk memastikan seluruh aturan bisnis dan ketentuan teknis kuis terpenuhi.
class QuizTest extends TestCase
{
    use RefreshDatabase;

    private function createMediaCatalog(int $count = 5): \Illuminate\Support\Collection
    {
        $items = collect();

        for ($i = 1; $i <= $count; $i++) {
            $items->push(Media::create([
                'title' => "Judul Rahasia {$i}",
                'type' => 'Anime',
                'genre' => 'Action',
                'rating' => 8.5,
                'description' => "Ini adalah sinopsis cerita nomor {$i} tanpa menyebutkan nama aslinya.",
                'thumbnail_path' => "thumbnails/cover-{$i}.jpg",
            ]));
        }

        return $items;
    }

    private function authHeaders(User $user): array
    {
        // Reset guard & token cache pada kedua singleton tymon/jwt-auth agar setiap
        // request di PHPUnit mensimulasikan lifecycle request HTTP yang benar-benar terpisah.
        $this->app['auth']->forgetGuards();
        $this->app['tymon.jwt']->unsetToken();
        JWTAuth::unsetToken();

        $token = JWTAuth::fromUser($user);

        return [
            'Accept' => 'application/json',
            'Authorization' => "Bearer {$token}",
        ];
    }

    public function test_quiz_endpoints_require_authentication(): void
    {
        $this->postJson('/api/quiz/questions')->assertStatus(401);
        $this->postJson('/api/quiz/questions/1/answer', ['media_id' => 1])->assertStatus(401);
        $this->getJson('/api/quiz/score')->assertStatus(401);
    }

    public function test_generate_question_fails_when_catalog_has_fewer_than_four_media(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(3);

        $this->withHeaders($this->authHeaders($user))
            ->postJson('/api/quiz/questions')
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('quiz_questions', 0);
    }

    public function test_generate_question_returns_four_unique_options_without_leaking_answer_or_cover(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(6);

        $response = $this->withHeaders($this->authHeaders($user))
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'synopsis',
                    'options' => [
                        ['id', 'title'],
                    ],
                ],
            ]);

        $data = $response->json('data');

        // Hanya 4 pilihan unik dan tidak boleh membocorkan jawaban benar ataupun thumbnail
        $this->assertCount(4, $data['options']);
        $optionIds = array_column($data['options'], 'id');
        $this->assertCount(4, array_unique($optionIds));

        $this->assertArrayNotHasKey('correct_media_id', $data);
        $this->assertArrayNotHasKey('correct_media', $data);
        $this->assertArrayNotHasKey('selected_media_id', $data);
        $this->assertArrayNotHasKey('is_correct', $data);
        $this->assertArrayNotHasKey('thumbnail_url', $data);
        $this->assertArrayNotHasKey('thumbnail_path', $data);

        foreach ($data['options'] as $option) {
            $this->assertSame(['id', 'title'], array_keys($option));
        }

        // Jawaban benar wajib tercatat di database & termasuk dalam 4 pilihan
        $question = QuizQuestion::findOrFail($data['id']);
        $this->assertSame($user->id, $question->user_id);
        $this->assertContains($question->correct_media_id, $optionIds);
        $this->assertNull($question->selected_media_id);
        $this->assertNull($question->is_correct);
        $this->assertStringNotContainsString(
            $question->correctMedia->title,
            $data['synopsis']
        );
    }

    public function test_user_can_fetch_new_question_even_when_previous_is_unanswered(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(5);
        $headers = $this->authHeaders($user);

        $first = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data.id');

        $second = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data.id');

        $this->assertNotSame($first, $second);
        $this->assertDatabaseCount('quiz_questions', 2);
    }

    public function test_answering_correctly_reveals_title_and_increments_score(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(5);
        $headers = $this->authHeaders($user);

        $questionId = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data.id');

        $question = QuizQuestion::findOrFail($questionId);

        $response = $this->withHeaders($headers)
            ->postJson("/api/quiz/questions/{$questionId}/answer", [
                'media_id' => $question->correct_media_id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.correct_media.id', $question->correct_media_id)
            ->assertJsonPath('data.correct_media.title', $question->correctMedia->title)
            ->assertJsonPath('data.score', 1);

        $this->assertNotNull($response->json('data.correct_media.thumbnail_url'));

        $this->assertDatabaseHas('quiz_questions', [
            'id' => $questionId,
            'selected_media_id' => $question->correct_media_id,
            'is_correct' => true,
        ]);
    }

    public function test_answering_with_wrong_option_counts_as_wrong_and_reveals_correct_title(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(5);
        $headers = $this->authHeaders($user);

        $payload = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data');

        $question = QuizQuestion::findOrFail($payload['id']);
        $wrongOptionId = collect($payload['options'])
            ->pluck('id')
            ->first(fn ($id) => (int) $id !== (int) $question->correct_media_id);

        $this->withHeaders($headers)
            ->postJson("/api/quiz/questions/{$question->id}/answer", [
                'media_id' => $wrongOptionId,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.selected_media.id', $wrongOptionId)
            ->assertJsonPath('data.correct_media.id', $question->correct_media_id)
            ->assertJsonPath('data.correct_media.title', $question->correctMedia->title)
            ->assertJsonPath('data.score', 0);
    }

    public function test_answering_with_catalog_media_outside_four_options_counts_as_wrong(): void
    {
        $user = User::factory()->create();
        $catalog = $this->createMediaCatalog(6);
        $headers = $this->authHeaders($user);

        $payload = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data');

        $optionIds = array_column($payload['options'], 'id');
        $outsideMediaId = $catalog->pluck('id')
            ->first(fn ($id) => ! in_array($id, $optionIds, true));

        $this->assertNotNull($outsideMediaId);

        $this->withHeaders($headers)
            ->postJson("/api/quiz/questions/{$payload['id']}/answer", [
                'media_id' => $outsideMediaId,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.selected_media.id', $outsideMediaId)
            ->assertJsonPath('data.score', 0);
    }

    public function test_answering_with_nonexistent_media_id_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(5);
        $headers = $this->authHeaders($user);

        $questionId = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data.id');

        $this->withHeaders($headers)
            ->postJson("/api/quiz/questions/{$questionId}/answer", [
                'media_id' => 999999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['media_id']);

        $this->assertDatabaseHas('quiz_questions', [
            'id' => $questionId,
            'selected_media_id' => null,
            'is_correct' => null,
        ]);
    }

    public function test_second_answer_for_same_question_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->createMediaCatalog(5);
        $headers = $this->authHeaders($user);

        $payload = $this->withHeaders($headers)
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data');

        $question = QuizQuestion::findOrFail($payload['id']);
        $wrongId = collect($payload['options'])
            ->pluck('id')
            ->first(fn ($id) => (int) $id !== (int) $question->correct_media_id);

        // Jawaban pertama (salah)
        $this->withHeaders($headers)
            ->postJson("/api/quiz/questions/{$question->id}/answer", [
                'media_id' => $wrongId,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_correct', false);

        // Jawaban kedua (meskipun mengirim jawaban benar) wajib ditolak
        $this->withHeaders($headers)
            ->postJson("/api/quiz/questions/{$question->id}/answer", [
                'media_id' => $question->correct_media_id,
            ])
            ->assertStatus(409);

        // Pastikan hasil di database tidak berubah
        $this->assertDatabaseHas('quiz_questions', [
            'id' => $question->id,
            'selected_media_id' => $wrongId,
            'is_correct' => false,
        ]);
    }

    public function test_user_cannot_answer_other_users_question_and_scores_are_isolated(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $this->createMediaCatalog(5);

        $questionAId = $this->withHeaders($this->authHeaders($userA))
            ->postJson('/api/quiz/questions')
            ->assertStatus(201)
            ->json('data.id');

        $questionA = QuizQuestion::findOrFail($questionAId);

        // User B tidak boleh menjawab soal milik User A (bahkan dengan media_id tidak valid)
        $this->withHeaders($this->authHeaders($userB))
            ->postJson("/api/quiz/questions/{$questionAId}/answer", [
                'media_id' => $questionA->correct_media_id,
            ])
            ->assertStatus(403);

        $this->withHeaders($this->authHeaders($userB))
            ->postJson("/api/quiz/questions/{$questionAId}/answer", [
                'media_id' => 999999,
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('quiz_questions', [
            'id' => $questionAId,
            'selected_media_id' => null,
            'is_correct' => null,
        ]);

        // User A menjawab soalnya dengan benar
        $this->withHeaders($this->authHeaders($userA))
            ->postJson("/api/quiz/questions/{$questionAId}/answer", [
                'media_id' => $questionA->correct_media_id,
            ])
            ->assertStatus(200);

        // Skor User A = 1, Skor User B = 0
        $this->withHeaders($this->authHeaders($userA))
            ->getJson('/api/quiz/score')
            ->assertStatus(200)
            ->assertJsonPath('data.score', 1);

        $this->withHeaders($this->authHeaders($userB))
            ->getJson('/api/quiz/score')
            ->assertStatus(200)
            ->assertJsonPath('data.score', 0);
    }

    public function test_media_seeder_contains_at_least_four_media_without_title_in_synopsis(): void
    {
        $this->seed(MediaSeeder::class);

        $allMedia = Media::all();
        $this->assertGreaterThanOrEqual(4, $allMedia->count());

        foreach ($allMedia as $media) {
            $this->assertNotEmpty($media->description);
            $this->assertFalse(
                str_contains(mb_strtolower($media->description), mb_strtolower($media->title)),
                "Sinopsis untuk '{$media->title}' tidak boleh menyebutkan judulnya."
            );
        }

        // Menjalankan ulang seeder tidak boleh menggandakan data
        $initialCount = $allMedia->count();
        $this->seed(MediaSeeder::class);
        $this->assertSame($initialCount, Media::count());
    }

    public function test_eloquent_relationships_between_user_media_and_quiz_question(): void
    {
        $user = User::factory()->create();
        $catalog = $this->createMediaCatalog(4);

        $question = QuizQuestion::create([
            'user_id' => $user->id,
            'correct_media_id' => $catalog[0]->id,
            'selected_media_id' => $catalog[1]->id,
            'is_correct' => false,
        ]);

        $this->assertSame($user->id, $question->user->id);
        $this->assertSame($catalog[0]->id, $question->correctMedia->id);
        $this->assertSame($catalog[1]->id, $question->selectedMedia->id);
        $this->assertTrue($user->quizQuestions->contains($question));
        $this->assertTrue($catalog[0]->quizQuestionsAsCorrect->contains($question));
        $this->assertTrue($catalog[1]->quizQuestionsAsSelected->contains($question));
    }
}

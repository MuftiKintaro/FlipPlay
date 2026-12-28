<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class JikanController extends Controller
{
    private string $baseUrl = 'https://api.jikan.moe/v4';

    public function anime(Request $request)
    {
        $limit = $request->query('limit', 8);

        return $this->fetchFromJikan("{$this->baseUrl}/top/anime", [
            'limit' => $limit,
        ], 'Anime');
    }

    public function manga(Request $request)
    {
        $limit = $request->query('limit', 8);

        return $this->fetchFromJikan("{$this->baseUrl}/top/manga", [
            'limit' => $limit,
        ], 'Manga');
    }

    public function movies(Request $request)
    {
        $limit = $request->query('limit', 8);

        return $this->fetchFromJikan("{$this->baseUrl}/top/anime", [
            'type' => 'movie',
            'limit' => $limit,
        ], 'Movie');
    }

    public function search(Request $request)
    {
        $keyword = $request->query('q') ?? $request->query('title') ?? '';
        $limit = $request->query('limit', 8);

        if (empty(trim($keyword))) {
            return response()->json(['data' => []]);
        }

        return $this->fetchFromJikan("{$this->baseUrl}/anime", [
            'q' => $keyword,
            'limit' => $limit,
        ], 'Anime');
    }

    private function fetchFromJikan(string $url, array $params, string $defaultType)
    {
        $response = Http::timeout(10)->get($url, $params);

        if ($response->failed()) {
            return response()->json([
                'message' => 'Gagal mengambil data dari Jikan API',
                'data' => [],
            ], 502);
        }

        $items = $response->json('data') ?? [];

        $formatted = collect($items)->map(function ($item) use ($defaultType) {
            $genres = collect($item['genres'] ?? [])
                ->pluck('name')
                ->take(2)
                ->implode(', ');

            return [
                'mal_id' => $item['mal_id'] ?? null,
                'title' => $item['title'] ?? 'Untitled',
                'type' => $item['type'] ?? $defaultType,
                'genre' => $genres ?: '-',
                'rating' => $item['score'] ?? '-',
                'description' => $item['synopsis'] ?? 'Tidak ada sinopsis.',
                'thumbnail_url' => $item['images']['jpg']['large_image_url']
                    ?? $item['images']['jpg']['image_url']
                    ?? null,
                'source_url' => $item['url'] ?? null,
            ];
        })->values();

        return response()->json([
            'data' => $formatted,
        ]);
    }
}

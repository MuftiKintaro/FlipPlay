<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class JikanController extends Controller
{
    private string $endpoint = 'https://graphql.anilist.co';

    public function anime(Request $request)
    {
        $limit = (int) $request->query('limit', 8);

        return $this->fetchFromAniList('ANIME', ['TV', 'OVA', 'ONA'], $limit, 'Anime');
    }

    public function manga(Request $request)
    {
        $limit = (int) $request->query('limit', 8);

        return $this->fetchFromAniList('MANGA', ['MANGA'], $limit, 'Manga');
    }

    public function movies(Request $request)
    {
        $limit = (int) $request->query('limit', 8);

        return $this->fetchFromAniList('ANIME', ['MOVIE'], $limit, 'Movie');
    }

    public function search(Request $request)
    {
        $keyword = trim($request->query('q') ?? $request->query('title') ?? '');
        $limit = (int) $request->query('limit', 8);

        if ($keyword === '') {
            return response()->json(['data' => []]);
        }

        $query = <<<'GRAPHQL'
        query ($search: String, $perPage: Int) {
            Page(page: 1, perPage: $perPage) {
                media(search: $search, type: ANIME, sort: POPULARITY_DESC) {
                    id
                    title { romaji english }
                    format
                    genres
                    averageScore
                    description(asHtml: false)
                    coverImage { large extraLarge }
                    siteUrl
                }
            }
        }
        GRAPHQL;

        return $this->executeQuery($query, [
            'search' => $keyword,
            'perPage' => $limit,
        ], 'Anime');
    }

    private function fetchFromAniList(string $type, array $formats, int $limit, string $defaultType)
    {
        $query = <<<'GRAPHQL'
        query ($type: MediaType, $formatIn: [MediaFormat], $perPage: Int) {
            Page(page: 1, perPage: $perPage) {
                media(type: $type, format_in: $formatIn, sort: SCORE_DESC, isAdult: false) {
                    id
                    title { romaji english }
                    format
                    genres
                    averageScore
                    description(asHtml: false)
                    coverImage { large extraLarge }
                    siteUrl
                }
            }
        }
        GRAPHQL;

        return $this->executeQuery($query, [
            'type' => $type,
            'formatIn' => $formats,
            'perPage' => $limit,
        ], $defaultType);
    }

    private function executeQuery(string $query, array $variables, string $defaultType)
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent' => 'FlipPlay/1.0',
            ])->timeout(15)->post($this->endpoint, [
                'query' => $query,
                'variables' => $variables,
            ]);

            if ($response->failed()) {
                return response()->json([
                    'message' => 'Gagal mengambil data dari AniList API',
                    'status' => $response->status(),
                    'data' => [],
                ], 502);
            }

            $items = $response->json('data.Page.media') ?? [];

            $formatted = collect($items)->map(function ($item) use ($defaultType) {
                $title = $item['title']['english'] ?? $item['title']['romaji'] ?? 'Untitled';
                $genres = collect($item['genres'] ?? [])->take(2)->implode(', ');
                $score = isset($item['averageScore']) ? number_format($item['averageScore'] / 10, 1) : '-';
                $cleanDesc = strip_tags($item['description'] ?? 'Tidak ada sinopsis.');

                return [
                    'mal_id' => $item['id'] ?? null,
                    'title' => $title,
                    'type' => $item['format'] ?? $defaultType,
                    'genre' => $genres ?: '-',
                    'rating' => $score,
                    'description' => $cleanDesc,
                    'thumbnail_url' => $item['coverImage']['extraLarge']
                        ?? $item['coverImage']['large']
                        ?? null,
                    'source_url' => $item['siteUrl'] ?? null,
                ];
            })->values();

            return response()->json([
                'data' => $formatted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Terjadi error di server: ' . $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }
}

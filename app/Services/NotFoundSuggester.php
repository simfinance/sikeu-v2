<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Saran halaman untuk 404. Hanya menu yang boleh diakses user yang pernah disarankan,
 * karena sumbernya sama dengan sidebar (MenuService::sidebarFor).
 */
class NotFoundSuggester
{
    /** Skor kemiripan minimum (0-100) agar sebuah menu disarankan. */
    private const THRESHOLD = 50.0;

    private const AVAILABLE_LIMIT = 8;

    public function __construct(private readonly MenuService $menus)
    {
    }

    /**
     * @return array{
     *     matches: array<int, array{name: string, url: string}>,
     *     available: array<int, array{name: string, url: string}>
     * }
     */
    public function suggest(Request $request, ?User $user, int $limit = 3): array
    {
        if ($user === null) {
            return ['matches' => [], 'available' => []];
        }

        $pages = $this->flatten($this->menus->sidebarFor($user));
        $needle = Str::lower(trim($request->path(), '/'));

        $scored = [];

        foreach ($pages as $page) {
            $score = $this->score($needle, $page);

            if ($score >= self::THRESHOLD) {
                $scored[] = ['page' => $page, 'score' => $score];
            }
        }

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return [
            'matches'   => array_map(
                fn (array $row): array => $this->present($row['page']),
                array_slice($scored, 0, $limit),
            ),
            'available' => array_map(
                fn (array $page): array => $this->present($page),
                array_slice($pages, 0, self::AVAILABLE_LIMIT),
            ),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{name: string, url: string, path: string}>
     */
    private function flatten(array $items): array
    {
        $pages = [];

        foreach ($items as $item) {
            if ($item['url'] !== null) {
                $pages[] = [
                    'name' => $item['name'],
                    'url'  => $item['url'],
                    'path' => Str::lower(trim((string) parse_url($item['url'], PHP_URL_PATH), '/')),
                ];
            }

            array_push($pages, ...$this->flatten($item['children']));
        }

        return $pages;
    }

    /** @param  array{name: string, url: string, path: string}  $page */
    private function score(string $needle, array $page): float
    {
        if ($needle === '' || $page['path'] === '') {
            return 0.0;
        }

        // Alamat diawali path menu, misalnya pengaturan/user/999 untuk menu pengaturan/user
        if (str_starts_with($needle.'/', $page['path'].'/')) {
            return 100.0;
        }

        $lastSegment = Str::afterLast($needle, '/');

        similar_text($needle, $page['path'], $byPath);
        similar_text($lastSegment, Str::afterLast($page['path'], '/'), $bySegment);
        similar_text($lastSegment, Str::slug($page['name']), $byName);

        return max($byPath, $bySegment, $byName);
    }

    /**
     * @param  array{name: string, url: string, path: string}  $page
     * @return array{name: string, url: string}
     */
    private function present(array $page): array
    {
        return ['name' => $page['name'], 'url' => $page['url']];
    }
}
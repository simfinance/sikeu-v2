<?php

namespace App\Support;

use App\Models\LogActivity;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;

/**
 * Mengubah old_values dan new_values sebuah aktivitas menjadi baris yang mudah dibaca:
 * nama isian yang rapi, nilai terjemahan (id menjadi nama), dan perubahan akses menu sebagai
 * daftar yang ditambah dan dicabut. Nilai yang disamarkan oleh ActivityLogger tetap tersamarkan.
 */
class ActivityDiff
{
    private const MASK = '********';

    /** Isian yang tidak perlu ditampilkan: sudah ada di ringkasan aktivitas. */
    private const SKIP = ['id'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function rows(LogActivity $activity): array
    {
        $old = (array) ($activity->old_values ?? []);
        $new = (array) ($activity->new_values ?? []);

        $keys = array_values(array_diff(
            array_unique(array_map('strval', array_merge(array_keys($old), array_keys($new)))),
            self::SKIP,
        ));

        $lookups = self::lookups($old, $new);
        $rows = [];

        foreach ($keys as $key) {
            if ($key === 'menu_ids') {
                $rows[] = self::listRow($key, (array) ($old[$key] ?? []), (array) ($new[$key] ?? []), $lookups['menus']);

                continue;
            }

            $oldValue = $old[$key] ?? null;
            $newValue = $new[$key] ?? null;

            $rows[] = [
                'type'   => 'value',
                'key'    => $key,
                'label'  => ActivityCatalog::fieldLabel($key),
                'masked' => $oldValue === self::MASK || $newValue === self::MASK,
                'old'    => array_key_exists($key, $old) ? self::display($key, $oldValue, $lookups) : null,
                'new'    => array_key_exists($key, $new) ? self::display($key, $newValue, $lookups) : null,
            ];
        }

        return $rows;
    }

    /**
     * Nama untuk id yang muncul pada nilai (role, induk menu, penyelesai error, akses menu).
     * Dibaca sekaligus agar tidak ada query berulang per baris. Data terhapus lunak tetap ditemukan.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array{roles: array<int, string>, menus: array<int, string>, users: array<int, string>}
     */
    private static function lookups(array $old, array $new): array
    {
        $roleIds = [];
        $menuIds = [];
        $userIds = [];

        foreach ([$old, $new] as $values) {
            if (isset($values['role_id'])) {
                $roleIds[] = (int) $values['role_id'];
            }

            if (isset($values['parent_id'])) {
                $menuIds[] = (int) $values['parent_id'];
            }

            if (isset($values['resolved_by'])) {
                $userIds[] = (int) $values['resolved_by'];
            }

            foreach ((array) ($values['menu_ids'] ?? []) as $id) {
                $menuIds[] = (int) $id;
            }
        }

        $names = fn (string $model, array $ids): array => $ids === []
            ? []
            : $model::withTrashed()->whereIn('id', array_values(array_unique($ids)))->pluck('name', 'id')->all();

        return [
            'roles' => $names(Role::class, $roleIds),
            'menus' => $names(Menu::class, $menuIds),
            'users' => $names(User::class, $userIds),
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $lookups
     * @return array{text: string, empty: bool}
     */
    private static function display(string $key, mixed $value, array $lookups): array
    {
        if ($value === null || $value === '') {
            return ['text' => 'Kosong', 'empty' => true];
        }

        $text = match (true) {
            $key === 'role_id'                  => $lookups['roles'][(int) $value] ?? 'Role #'.$value,
            $key === 'parent_id'                => $lookups['menus'][(int) $value] ?? 'Menu #'.$value,
            $key === 'resolved_by'              => $lookups['users'][(int) $value] ?? 'User #'.$value,
            $key === 'is_active' && is_bool($value) => $value ? 'Aktif' : 'Nonaktif',
            $key === 'status'                   => match ($value) {
                'open'     => 'Terbuka',
                'resolved' => 'Selesai',
                default    => (string) $value,
            },
            is_bool($value)                     => $value ? 'Ya' : 'Tidak',
            is_array($value)                    => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
            default                             => (string) $value,
        };

        return ['text' => $text, 'empty' => false];
    }

    /**
     * Perubahan daftar id (akses menu) sebagai menu yang ditambah, dicabut, dan tetap.
     *
     * @param  array<int, mixed>  $old
     * @param  array<int, mixed>  $new
     * @param  array<int, string>  $menus
     * @return array<string, mixed>
     */
    private static function listRow(string $key, array $old, array $new, array $menus): array
    {
        $oldIds = array_map('intval', $old);
        $newIds = array_map('intval', $new);

        $names = function (array $ids) use ($menus): array {
            $list = array_map(fn (int $id): string => $menus[$id] ?? 'Menu #'.$id, array_values($ids));
            sort($list);

            return $list;
        };

        return [
            'type'    => 'list',
            'key'     => $key,
            'label'   => ActivityCatalog::fieldLabel($key),
            'added'   => $names(array_diff($newIds, $oldIds)),
            'removed' => $names(array_diff($oldIds, $newIds)),
            'kept'    => $names(array_intersect($newIds, $oldIds)),
        ];
    }
}
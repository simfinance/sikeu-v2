<?php

namespace App\Support;

use App\Models\LogActivity;
use App\Models\LogError;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Nama tampilan untuk Log Aktivitas: modul (model), aksi, dan isian, serta pencarian nama data.
 *
 * Model yang memakai trait Auditable otomatis tercatat dan tampil dengan nama class-nya.
 * Untuk nama yang rapi dan pencarian nama data, daftarkan modelnya di registry() di bawah.
 */
class ActivityCatalog
{
    /** Nama tampilan isian. Isian yang tidak ada di sini tampil dengan nama aslinya yang dirapikan. */
    private const FIELDS = [
        'name'              => 'Nama',
        'username'          => 'Username',
        'email'             => 'Email',
        'password'          => 'Password',
        'role_id'           => 'Role',
        'is_active'         => 'Status aktif',
        'is_super_admin'    => 'Super Admin',
        'is_system'         => 'Menu sistem',
        'parent_id'         => 'Induk menu',
        'route_name'        => 'Nama route',
        'uri'               => 'URI',
        'controller'        => 'Controller',
        'icon'              => 'Ikon',
        'sort_order'        => 'Urutan',
        'menu_ids'          => 'Akses menu',
        'status'            => 'Status',
        'note'              => 'Catatan',
        'resolved_at'       => 'Diselesaikan pada',
        'resolved_by'       => 'Diselesaikan oleh',
        'email_verified_at' => 'Email terverifikasi',
        'last_login_at'     => 'Login terakhir',
    ];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $registry = null;

    /**
     * Modul yang dikenal. Kunci: nama class model.
     *
     * label   : nama modul
     * icon    : ikon Heroicons (outline)
     * columns : kolom yang dibaca untuk membuat judul data
     * search  : kolom yang dicari saat pengguna mengetik nama data
     * title   : closure pembuat judul data dari baris model
     *
     * @return array<string, array{label: string, icon: string, columns: array<int, string>, search: array<int, string>, title: \Closure}>
     */
    public static function registry(): array
    {
        return self::$registry ??= [
            User::class => [
                'label'   => 'User',
                'icon'    => 'users',
                'columns' => ['name', 'username'],
                'search'  => ['name', 'username', 'email'],
                'title'   => fn (Model $m): string => $m->getAttribute('name').' ('.$m->getAttribute('username').')',
            ],
            Role::class => [
                'label'   => 'Role',
                'icon'    => 'shield-check',
                'columns' => ['name'],
                'search'  => ['name'],
                'title'   => fn (Model $m): string => (string) $m->getAttribute('name'),
            ],
            Menu::class => [
                'label'   => 'Menu',
                'icon'    => 'list-bullet',
                'columns' => ['name'],
                'search'  => ['name'],
                'title'   => fn (Model $m): string => (string) $m->getAttribute('name'),
            ],
            LogError::class => [
                'label'   => 'Log Error',
                'icon'    => 'exclamation-triangle',
                'columns' => ['fingerprint', 'exception_class'],
                'search'  => ['exception_class'],
                'title'   => fn (Model $m): string => Str::upper(substr((string) $m->getAttribute('fingerprint'), 0, 8))
                    .' · '.class_basename((string) $m->getAttribute('exception_class')),
            ],
        ];
    }

    public static function typeLabel(string $type): string
    {
        return self::registry()[$type]['label'] ?? Str::headline(class_basename($type));
    }

    public static function typeIcon(string $type): string
    {
        return self::registry()[$type]['icon'] ?? 'squares-2x2';
    }

    /** @return array{label: string, badge: string, icon: string} */
    public static function event(string $event): array
    {
        return match ($event) {
            'created'  => ['label' => 'Ditambah', 'badge' => 'badge-green', 'icon' => 'plus-circle'],
            'updated'  => ['label' => 'Diubah', 'badge' => 'badge-brand', 'icon' => 'pencil-square'],
            'deleted'  => ['label' => 'Dihapus', 'badge' => 'badge-red', 'icon' => 'trash'],
            'restored' => ['label' => 'Dipulihkan', 'badge' => 'badge-amber', 'icon' => 'arrow-uturn-left'],
            default    => ['label' => Str::headline($event), 'badge' => 'badge-gray', 'icon' => 'bolt'],
        };
    }

    public static function fieldLabel(string $key): string
    {
        return self::FIELDS[$key] ?? Str::headline($key);
    }

    /** Ringkasan satu baris untuk kolom Perubahan di daftar. */
    public static function summary(LogActivity $activity): string
    {
        return match ($activity->event) {
            'created'  => 'Data baru ditambahkan',
            'deleted'  => 'Data dihapus',
            'restored' => 'Data dipulihkan',
            'updated'  => self::updatedSummary($activity),
            default    => '',
        };
    }

    private static function updatedSummary(LogActivity $activity): string
    {
        $keys = array_keys((array) ($activity->new_values ?? []));

        if ($keys === []) {
            return 'Data diubah';
        }

        $labels = array_map(fn ($key): string => self::fieldLabel((string) $key), array_slice($keys, 0, 3));
        $extra = count($keys) - 3;

        return implode(', ', $labels).($extra > 0 ? " +{$extra} lainnya" : '');
    }

    /**
     * Judul data untuk sekumpulan aktivitas, dibaca sekaligus per modul (satu query per modul).
     * Data yang dihapus lunak tetap ditemukan. Modul yang tidak dikenal atau data yang sudah
     * dihapus permanen tidak punya judul.
     *
     * @param  Collection<int, LogActivity>  $activities
     * @return array<string, string> kunci "NamaClass:id"
     */
    public static function titles(Collection $activities): array
    {
        $registry = self::registry();
        $titles = [];

        foreach ($activities->groupBy('subject_type') as $type => $group) {
            $type = (string) $type;

            if (! isset($registry[$type]) || ! class_exists($type)) {
                continue;
            }

            $entry = $registry[$type];

            $query = $type::query();

            if (self::usesSoftDeletes($type)) {
                $query->withTrashed();
            }

            $rows = $query
                ->whereIn('id', $group->pluck('subject_id')->unique()->values()->all())
                ->get(array_merge(['id'], $entry['columns']));

            foreach ($rows as $row) {
                $titles[$type.':'.$row->getKey()] = (string) ($entry['title'])($row);
            }
        }

        return $titles;
    }

    /**
     * Data yang namanya cocok dengan kata pencarian, per modul. Dipakai untuk mencari aktivitas
     * berdasarkan nama data (misalnya nama role). Dibatasi agar tetap ringan.
     *
     * @return array<string, array<int, int>> nama class => daftar id
     */
    public static function subjectMatches(string $search, int $limit = 200): array
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $matches = [];

        foreach (self::registry() as $type => $entry) {
            if (! class_exists($type) || $entry['search'] === []) {
                continue;
            }

            $query = $type::query();

            if (self::usesSoftDeletes($type)) {
                $query->withTrashed();
            }

            $ids = $query
                ->where(function ($where) use ($entry, $like): void {
                    foreach ($entry['search'] as $i => $column) {
                        $i === 0 ? $where->where($column, 'like', $like) : $where->orWhere($column, 'like', $like);
                    }
                })
                ->limit($limit)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if ($ids !== []) {
                $matches[$type] = $ids;
            }
        }

        return $matches;
    }

    private static function usesSoftDeletes(string $class): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($class), true);
    }
}
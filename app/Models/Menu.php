<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasUserStamps;
use App\Services\MenuService;
use App\Support\DynamicRoutes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use Auditable, HasUserStamps, SoftDeletes;

    /** is_system sengaja tidak mass-assignable: hanya seeder yang boleh menandai menu sistem. */
    protected $fillable = [
        'parent_id',
        'name',
        'route_name',
        'uri',
        'controller',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected static function booted(): void
    {
        // Setiap perubahan menu menghapus cache menu, akses, dan definisi route.
        // Catatan: update/delete massal (Menu::where()->update()) tidak memicu event ini.
        $flush = static function (): void {
            app(MenuService::class)->flush();
            DynamicRoutes::forget();
        };

        static::saved($flush);
        static::deleted($flush);
        static::restored($flush);
    }

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'is_system'  => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_menu');
    }
}
<?php

namespace App\Services;

use App\Models\LogActivity;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

/**
 * Mencatat tambah, ubah, dan hapus data ke tabel log_activity.
 *
 * - Hanya field yang berubah yang dicatat pada event 'updated'.
 * - Field sensitif (password, token, secret, api_key) dicatat tanpa nilai.
 * - Gagal menulis log tidak boleh menggagalkan proses utama: error ditulis ke log file.
 * - Perubahan massal (Model::where()->update()) tidak memicu event model, jadi tidak tercatat.
 */
class ActivityLogger
{
    private const MASK = '********';

    /** Tidak pernah dicatat. */
    private const OMITTED = [
        'remember_token',
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
    ];

    /** Key yang mengandung salah satu kata ini dicatat tanpa nilai. */
    private const SENSITIVE_PARTS = ['password', 'passwd', 'secret', 'token', 'api_key', 'apikey'];

    private static bool $enabled = true;

    /** Jalankan blok kode tanpa pencatatan, misalnya untuk impor data besar. */
    public static function withoutLogging(Closure $callback): mixed
    {
        $previous = self::$enabled;
        self::$enabled = false;

        try {
            return $callback();
        } finally {
            self::$enabled = $previous;
        }
    }

    public function created(Model $model): void
    {
        $this->run($model, 'created', fn (): array => [
            null,
            $this->values($model, array_keys($model->getAttributes())),
        ]);
    }

    public function updated(Model $model): void
    {
        $this->run($model, 'updated', function () use ($model): ?array {
            $keys = array_keys($model->getChanges());
            $new = $this->values($model, $keys);

            if ($new === []) {
                return null; // hanya field yang tidak dicatat yang berubah (timestamp, remember_token, dsb)
            }

            return [$this->values($model, $keys, original: true), $new];
        });
    }

    public function deleted(Model $model): void
    {
        $this->run($model, 'deleted', fn (): array => [
            $this->values($model, array_keys($model->getAttributes())),
            null,
        ]);
    }

    public function restored(Model $model): void
    {
        $this->run($model, 'restored', fn (): array => [null, null]);
    }

    /**
     * Catat perubahan relasi pivot (misalnya akses menu sebuah role).
     *
     * @param  array<int, int|string>  $old
     * @param  array<int, int|string>  $new
     */
    public function pivotChanged(Model $subject, string $name, array $old, array $new): void
    {
        $this->run($subject, 'updated', function () use ($name, $old, $new): ?array {
            $old = $this->sortedIds($old);
            $new = $this->sortedIds($new);

            if ($old === $new) {
                return null;
            }

            return [[$name => $old], [$name => $new]];
        });
    }

    /**
     * @param  Closure(): (array{0: array<string, mixed>|null, 1: array<string, mixed>|null}|null)  $build
     */
    private function run(Model $subject, string $event, Closure $build): void
    {
        if (! self::$enabled) {
            return;
        }

        try {
            $values = $build();

            if ($values === null) {
                return;
            }

            [$old, $new] = $values;

            $this->write($subject, $event, $old, $new);
        } catch (Throwable $e) {
            $this->fallback($subject, $event, $e);
        }
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function write(Model $subject, string $event, ?array $old, ?array $new): void
    {
        $key = $subject->getKey();

        if (! is_numeric($key)) {
            Log::warning('log_activity dilewati: kunci utama '.$subject::class.' bukan angka.');

            return;
        }

        LogActivity::create([
            'user_id'      => $this->causerId(),
            'subject_type' => $subject->getMorphClass(),
            'subject_id'   => (int) $key,
            'event'        => $event,
            'old_values'   => $old ?: null,
            'new_values'   => $new ?: null,
            'ip_address'   => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    private function causerId(): ?int
    {
        try {
            $id = Auth::id();

            return $id === null ? null : (int) $id;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private function values(Model $model, array $keys, bool $original = false): array
    {
        $omitted = $this->omitted($model);
        $result = [];

        foreach ($keys as $key) {
            if (in_array($key, $omitted, true)) {
                continue;
            }

            $result[$key] = $this->isSensitive($key)
                ? self::MASK
                : $this->normalize($original ? $model->getOriginal($key) : $model->getAttribute($key));
        }

        return $result;
    }

    /** @return array<int, string> */
    private function omitted(Model $model): array
    {
        $extra = method_exists($model, 'auditExcluded') ? $model->auditExcluded() : [];

        return array_merge(self::OMITTED, $extra);
    }

    private function isSensitive(string $key): bool
    {
        return Str::contains(Str::lower($key), self::SENSITIVE_PARTS);
    }

    /** Ubah nilai atribut menjadi bentuk yang aman untuk disimpan sebagai JSON. */
    private function normalize(mixed $value, int $depth = 0): mixed
    {
        return match (true) {
            $value === null, is_bool($value), is_int($value), is_float($value) => $value,
            is_string($value)                  => Str::limit($value, 1000, '...'),
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof BackedEnum       => $value->value,
            $value instanceof UnitEnum         => $value->name,
            is_array($value)                   => $depth >= 3
                ? '[dipotong]'
                : array_map(fn (mixed $item): mixed => $this->normalize($item, $depth + 1), $value),
            $value instanceof Arrayable        => $this->normalize($value->toArray(), $depth + 1),
            default                            => '['.get_debug_type($value).']',
        };
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function sortedIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    private function fallback(Model $subject, string $event, Throwable $e): void
    {
        $message = sprintf(
            'Gagal menulis log_activity (%s #%s %s): %s',
            $subject::class,
            (string) $subject->getKey(),
            $event,
            $e->getMessage(),
        );

        try {
            Log::error($message);
        } catch (Throwable) {
            error_log($message);
        }
    }
}
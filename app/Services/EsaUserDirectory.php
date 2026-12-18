<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class EsaUserDirectory
{
    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2)
        {
            return [];
        }

        return $this->query()
            ->where(function (Builder $query) use ($term): void
            {
                $like = '%' . addcslashes($term, '\\%_') . '%';

                $query->where('user', 'like', $like)
                    ->orWhere('nama', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('no_pegawai', 'like', $like);
            })
            ->orderBy('nama')
            ->limit(20)
            ->get(['id', 'user', 'nama', 'email', 'no_pegawai'])
            ->map(fn (stdClass $user): array => [
                'id' => (int) $user->id,
                'username' => $user->user,
                'name' => $user->nama,
                'email' => $user->email,
                'employee_number' => $user->no_pegawai,
            ])
            ->all();
    }

    public function find(int $id): stdClass
    {
        $user = $this->query()
            ->where('id', $id)
            ->first(['id', 'user', 'nama', 'password', 'email', 'no_pegawai']);

        if (
            $user === null
            || trim((string) $user->user) === ''
            || trim((string) $user->nama) === ''
            || trim((string) $user->email) === ''
            || trim((string) $user->password) === ''
        )
        {
            throw ValidationException::withMessages([
                'esa_user_id' => 'Identitas ESA tidak ditemukan atau data username, nama, email, dan password belum lengkap.',
            ]);
        }

        return $user;
    }

    public function assertAvailable(stdClass $source, ?int $ignoreUserId = null): void
    {
        $username = mb_strtolower(trim((string) $source->user));
        $email = mb_strtolower(trim((string) $source->email));

        $exists = DB::table('users')
            ->where(function (Builder $query) use ($username, $email): void
            {
                $query->where('username', $username)
                    ->orWhere('email', $email);
            })
            ->when($ignoreUserId !== null, fn (Builder $query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();

        if ($exists)
        {
            throw ValidationException::withMessages([
                'esa_user_id' => 'Username atau email dari ESA sudah digunakan oleh akun SIKEU lain, termasuk akun yang telah dihapus.',
            ]);
        }
    }

    private function query(): Builder
    {
        return DB::connection('db200')->table('users');
    }
}

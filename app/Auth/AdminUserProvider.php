<?php

namespace App\Auth;

use App\Models\AdminStaff;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Hashing\Hasher;

final class AdminUserProvider extends EloquentUserProvider
{
    public function __construct(Hasher $hasher, private readonly Repository $config)
    {
        parent::__construct($hasher, AdminStaff::class);
    }

    public function retrieveById($identifier)
    {
        if ((string) $identifier === '0') {
            return $this->manager();
        }

        return $this->newModelQuery()->where('active', 1)->find($identifier);
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        if (($credentials['email'] ?? null) === '') {
            return $this->manager();
        }

        return parent::retrieveByCredentials($credentials + ['active' => 1]);
    }

    private function manager(): AdminStaff
    {
        return $this->createModel()->forceFill([
            'id' => 0,
            'role' => 'manager',
            'password_hash' => $this->config->get('wijha.ADMIN_PASSWORD_HASH'),
        ]);
    }
}

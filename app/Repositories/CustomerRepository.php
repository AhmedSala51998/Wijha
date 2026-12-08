<?php

namespace App\Repositories;

use App\Models\Customer;

final class CustomerRepository
{
    public function __construct(private readonly Customer $customers) {}

    public function register(string $name, string $email, string $passwordHash): Customer
    {
        return $this->customers->newQuery()->create([
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);
    }
}

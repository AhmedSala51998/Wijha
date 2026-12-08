<?php

namespace App\Repositories;

use App\Models\Offer;

final class OfferRepository
{
    public function __construct(private readonly Offer $offers) {}

    public function findActive(int $id): ?array
    {
        return $this->offers->newQuery()
            ->where('active', 1)->find($id)?->getAttributes();
    }
}

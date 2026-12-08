<?php

namespace App\Repositories;

use App\Models\HotelProperty;
use App\Models\HotelRoom;

final class HotelRepository
{
    public function __construct(
        private readonly HotelProperty $properties,
        private readonly HotelRoom $rooms,
    ) {}

    public function propertyForOffer(int $offerId): ?array
    {
        return $this->properties->newQuery()->find($offerId)?->getAttributes();
    }

    public function activeRoom(int $roomId): ?array
    {
        return $this->rooms->newQuery()
            ->join('offers', 'offers.id', '=', 'hotel_rooms.offer_id')
            ->where('hotel_rooms.id', $roomId)
            ->where('hotel_rooms.active', 1)
            ->where('offers.active', 1)
            ->where('offers.kind', 'hotel')
            ->first(['hotel_rooms.*', 'offers.title', 'offers.city_to', 'offers.image_url'])
            ?->getAttributes();
    }
}

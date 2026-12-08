<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Offer extends Model
{
    public $timestamps = false;

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}

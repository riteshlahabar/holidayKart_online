<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'points',
        'passport_front',
        'passport_back',
        'pan_card_registration',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function packageBookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function transferBookings()
    {
        return $this->hasMany(TransferBooking::class);
    }

    public function customPackageSaves()
    {
        return $this->hasMany(CustomPackageSave::class);
    }

    public function hasIdentityDocuments(): bool
    {
        return ! empty($this->passport_front)
            && ! empty($this->passport_back)
            && ! empty($this->pan_card_registration);
    }
}

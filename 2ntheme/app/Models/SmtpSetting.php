<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;

class SmtpSetting extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'smtp_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'host',
        'port',
        'username',
        'password',
        'encryption',
        'from_email',
        'from_name',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'boolean',
        'port' => 'integer',
    ];

    /**
     * Encrypt/Decrypt SMTP Password automatically.
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value) {
                    return null;
                }
                try {
                    return Crypt::decryptString($value);
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    \Illuminate\Support\Facades\Log::error('SMTP password decryption failed: ' . $e->getMessage() . '. Please re-save your SMTP settings in the Admin Panel.');
                    return null;
                }
            },
            set: function ($value) {
                return $value ? Crypt::encryptString($value) : null;
            }
        );
    }
}

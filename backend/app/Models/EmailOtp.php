<?php

namespace App\Models;

use App\Enums\OtpPurpose;
use Illuminate\Database\Eloquent\Model;

class EmailOtp extends Model
{
    protected $fillable = [
        'email',
        'purpose',
        'code_hash',
        'expires_at',
        'attempts',
        'last_sent_at',
        'send_count',
        'send_window_started_at',
        'consumed_at',
    ];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'send_window_started_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
            'send_count' => 'integer',
        ];
    }
}

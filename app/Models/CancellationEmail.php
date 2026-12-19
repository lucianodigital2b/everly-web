<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CancellationEmail extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'send_after' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}

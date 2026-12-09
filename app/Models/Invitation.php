<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $token
 * @property string $partner_a
 * @property string $partner_b
 * @property Carbon|null $wedding_date
 * @property bool $date_estimated
 * @property string|null $color_hex
 * @property string|null $footer
 * @property string|null $theme
 * @property array<string, mixed>|null $details
 * @property string $locale
 * @property int $views
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable([
    'user_id',
    'partner_a',
    'partner_b',
    'wedding_date',
    'date_estimated',
    'color_hex',
    'footer',
    'theme',
    'details',
    'locale',
])]
class Invitation extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Invitation $invitation): void {
            $invitation->token ??= self::newToken();
        });
    }

    public static function newToken(): string
    {
        do {
            $token = Str::lower(Str::random(10));
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'wedding_date' => 'date',
            'date_estimated' => 'boolean',
            'views' => 'integer',
            'details' => 'array',
        ];
    }
}

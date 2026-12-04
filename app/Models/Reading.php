<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A shared reading (share-link spec). Only the server fills set, stick and time;
 * the public link uses a ULID, never the auto-increment id (SHARE-REQ-010).
 *
 * @property int $id
 * @property string $public_id
 * @property string $set
 * @property int $stick_number
 * @property string|null $name
 * @property Carbon $confirmed_at
 */
class Reading extends Model
{
    /** @var list<string> */
    protected $fillable = ['set', 'stick_number', 'name', 'confirmed_at'];

    /** @var list<string> */
    protected $hidden = ['id'];

    protected static function booted(): void
    {
        static::creating(function (Reading $reading) {
            $reading->public_id = (string) Str::ulid();
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['confirmed_at' => 'immutable_datetime', 'stick_number' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}

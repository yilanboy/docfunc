<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property bool|int|float|string|array<array-key, mixed>|null $value
 */
class Setting extends Model
{
    protected $fillable = ['name', 'key', 'value'];

    protected $casts = ['value' => 'json'];
}

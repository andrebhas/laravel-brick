<?php

declare(strict_types=1);

namespace Bricks\Hotel\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Hotel Eloquent Model
 *
 * @property int    $id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Hotel extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = '{{ table }}';

    protected $fillable = [
        //
    ];

    protected $casts = [
        //
    ];
}

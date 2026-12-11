<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $date
 * @property string $name
 */
class PublicHoliday extends Model
{
    public $timestamps = false;

    protected $fillable = ['date', 'name'];
}

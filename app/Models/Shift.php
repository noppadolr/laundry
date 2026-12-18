<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $start_time
 * @property string $end_time
 */
#[Fillable(['name', 'start_time', 'end_time'])]
class Shift extends Model
{
    public function timeRange(): string
    {
        return str_replace(':', '.', substr($this->start_time, 0, 5).'-'.substr($this->end_time, 0, 5)).' น.';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artist extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_solo' => 'boolean',
        ];
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
}
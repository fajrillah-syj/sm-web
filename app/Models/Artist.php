<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artist extends Model
{
    protected $guarded = ['id'];

    public function group() {
        return $this->belongsTo(Group::class);
    }
}
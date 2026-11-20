<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    protected $guarded = ['id'];

    public function agency() {
        return $this->belongsTo(Agency::class);
    }

    public function artists() {
        return $this->hasMany(Artist::class);
    }

    public function albums() {
        return $this->hasMany(Album::class);
    }
}
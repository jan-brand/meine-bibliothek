<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shelf extends Model
{
    protected $fillable = ['name', 'location_id'];

    public function location() { return $this->belongsTo(Location::class); }
    public function copies() { return $this->hasMany(Copy::class); }
}

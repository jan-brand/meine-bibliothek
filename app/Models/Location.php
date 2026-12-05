<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = ['name'];

    public function shelves() { return $this->hasMany(Shelf::class); }
    public function copies() { return $this->hasMany(Copy::class); }
}

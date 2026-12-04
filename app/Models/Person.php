<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    protected $table = 'people';
    protected $fillable = ['name', 'gnd_id'];

    public function books() { return $this->belongsToMany(Book::class)->withPivot('role'); }
}

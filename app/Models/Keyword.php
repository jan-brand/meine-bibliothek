<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    protected $fillable = ['name', 'normalized_name', 'gnd_id'];

    public function books() { return $this->belongsToMany(Book::class); }
}

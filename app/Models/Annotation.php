<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Annotation extends Model
{
    protected $fillable = ['book_id', 'user_id', 'body', 'is_shared'];
    protected function casts(): array { return ['is_shared' => 'boolean']; }

    public function user() { return $this->belongsTo(User::class); }
    public function book() { return $this->belongsTo(Book::class); }
}

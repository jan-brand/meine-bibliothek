<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReadingStatus extends Model
{
    protected $fillable = ['book_id', 'user_id', 'status', 'on_wishlist', 'started_at', 'finished_at'];
    protected function casts(): array
    {
        return ['on_wishlist' => 'boolean', 'started_at' => 'date', 'finished_at' => 'date'];
    }
    public function user() { return $this->belongsTo(User::class); }
    public function book() { return $this->belongsTo(Book::class); }
}

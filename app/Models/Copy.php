<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Copy extends Model
{
    use SoftDeletes;

    protected $fillable = ['book_id', 'owner_id', 'location_id', 'shelf_id', 'condition_note'];

    protected static function booted(): void
    {
        static::creating(function (self $copy) {
            $copy->media_id = \App\Support\MediaId::reserve();
        });
        static::updating(function (self $copy) {
            if ($copy->isDirty('media_id')) {
                throw new \LogicException('Media IDs cannot be changed.');
            }
        });
    }

    public function book() { return $this->belongsTo(Book::class); }
    public function owner() { return $this->belongsTo(Owner::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function shelf() { return $this->belongsTo(Shelf::class); }
}

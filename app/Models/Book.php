<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'issn', 'doi', 'volume', 'issue', 'duration_minutes', 'map_scale', 'media_type', 'isbn13', 'isbn10', 'title', 'subtitle', 'publisher', 'publication_year',
        'edition', 'page_count', 'language', 'cover_url', 'description',
        'classification_id', 'ddc_notations', 'dnb_subject_groups', 'created_by', 'updated_by',
    ];

    public function digitalMedia() { return $this->hasMany(DigitalMedium::class); }

    public function classification()
    {
        return $this->belongsTo(Classification::class);
    }

    public function copies()
    {
        return $this->hasMany(Copy::class);
    }

    public function people()
    {
        return $this->belongsToMany(Person::class)->withPivot('role');
    }

    public function keywords()
    {
        return $this->belongsToMany(Keyword::class);
    }

    public function readingStatuses()
    {
        return $this->hasMany(ReadingStatus::class);
    }

    public function annotations()
    {
        return $this->hasMany(Annotation::class);
    }
}

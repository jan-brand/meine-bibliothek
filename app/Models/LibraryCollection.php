<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LibraryCollection extends Model {
    protected $fillable=['name','kind','description'];
    public function books(){return $this->belongsToMany(Book::class)->withPivot('volume');}
}

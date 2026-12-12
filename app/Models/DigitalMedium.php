<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DigitalMedium extends Model
{
    use SoftDeletes;
    protected $table='digital_media';
    protected $fillable=['book_id','user_id','label','original_name','path','mime','bytes','sha256'];
    protected $hidden=['path'];
    public function book(){return $this->belongsTo(Book::class);}
}

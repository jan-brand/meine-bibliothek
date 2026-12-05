<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('digital_media',function(Blueprint $t){
            $t->id();$t->foreignId('book_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('label',255);$t->string('original_name',255);
            $t->string('path',255)->unique();$t->string('mime',100);
            $t->unsignedBigInteger('bytes');$t->string('sha256',64);
            $t->timestamps();$t->softDeletes();
        });
    }
    public function down(): void {Schema::dropIfExists('digital_media');}
};

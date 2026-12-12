<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('library_collections',function(Blueprint $t){$t->id();$t->string('name');$t->string('kind',20);$t->text('description')->nullable();$t->timestamps();$t->unique(['kind','name']);});
        Schema::create('book_library_collection',function(Blueprint $t){$t->foreignId('book_id')->constrained()->cascadeOnDelete();$t->foreignId('library_collection_id')->constrained()->cascadeOnDelete();$t->string('volume',80)->nullable();$t->primary(['book_id','library_collection_id']);});
    }
    public function down(): void {Schema::dropIfExists('book_library_collection');Schema::dropIfExists('library_collections');}
};

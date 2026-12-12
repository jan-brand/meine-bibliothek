<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('books',function(Blueprint $t){
            $t->string('issn',9)->nullable()->index();
            $t->string('doi',255)->nullable()->index();
            $t->string('volume',80)->nullable();
            $t->string('issue',80)->nullable();
            $t->unsignedInteger('duration_minutes')->nullable();
            $t->string('map_scale',80)->nullable();
        });
        Schema::table('users',function(Blueprint $t){
            $t->string('theme',10)->default('system');
            $t->string('catalog_view',10)->default('table');
            $t->string('catalog_sort',10)->default('title');
            $t->unsignedSmallInteger('catalog_page_size')->default(20);
        });
        Schema::create('saved_searches',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name',120);$t->text('filters');$t->timestamps();
            $t->unique(['user_id','name']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('saved_searches');
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['theme','catalog_view','catalog_sort','catalog_page_size']));
        Schema::table('books',function(Blueprint $t){$t->dropIndex(['issn']);$t->dropIndex(['doi']);$t->dropColumn(['issn','doi','volume','issue','duration_minutes','map_scale']);});
    }
};

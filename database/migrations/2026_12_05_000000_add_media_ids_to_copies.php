<?php

use App\Support\MediaId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('media_id_registry', function(Blueprint $table) {
            $table->string('code',6)->primary();
        });
        Schema::table('copies', function(Blueprint $table) {
            $table->string('media_id',6)->nullable()->unique();
        });
        DB::table('copies')->select('id')->chunkById(100,function($copies) {
            foreach($copies as $copy) {
                DB::table('copies')->where('id',$copy->id)->update(['media_id'=>MediaId::reserve()]);
            }
        });
        Schema::table('copies', function(Blueprint $table) {
            $table->string('media_id',6)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('copies', function(Blueprint $table) {
            $table->dropUnique(['media_id']);
            $table->dropColumn('media_id');
        });
        Schema::dropIfExists('media_id_registry');
    }
};

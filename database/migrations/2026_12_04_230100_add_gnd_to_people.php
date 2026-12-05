<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {Schema::table('people',fn(Blueprint $t)=>$t->string('gnd_id')->nullable()->unique());}
    public function down(): void {Schema::table('people',function(Blueprint $t){$t->dropUnique(['gnd_id']);$t->dropColumn('gnd_id');});}
};

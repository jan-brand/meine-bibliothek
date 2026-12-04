<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('books',fn(Blueprint $t)=>$t->string('media_type',30)->default('book')->index());
        Schema::create('loans',function(Blueprint $t){$t->id();$t->foreignId('copy_id')->constrained()->restrictOnDelete();$t->string('borrower');$t->date('loaned_on');$t->date('due_on')->nullable();$t->date('returned_on')->nullable();$t->foreignId('user_id')->constrained();$t->timestamps();});
        \Illuminate\Support\Facades\DB::statement('CREATE UNIQUE INDEX loans_one_open_copy ON loans(copy_id) WHERE returned_on IS NULL');
        Schema::create('inventory_sessions',function(Blueprint $t){$t->id();$t->string('name');$t->foreignId('location_id')->constrained();$t->foreignId('user_id')->constrained();$t->timestamp('closed_at')->nullable();$t->timestamps();});
        Schema::create('inventory_items',function(Blueprint $t){$t->id();$t->foreignId('inventory_session_id')->constrained()->cascadeOnDelete();$t->foreignId('copy_id')->constrained()->restrictOnDelete();$t->timestamp('seen_at')->nullable();$t->unique(['inventory_session_id','copy_id']);});
        Schema::create('wish_items',function(Blueprint $t){$t->id();$t->string('title');$t->string('author')->nullable();$t->string('isbn13',13)->nullable();$t->text('note')->nullable();$t->foreignId('user_id')->constrained();$t->foreignId('book_id')->nullable()->constrained()->nullOnDelete();$t->timestamps();});
    }
    public function down(): void {
        Schema::dropIfExists('wish_items');Schema::dropIfExists('inventory_items');Schema::dropIfExists('inventory_sessions');Schema::dropIfExists('loans');
        Schema::table('books',function(Blueprint $t){$t->dropIndex(['media_type']);$t->dropColumn('media_type');});
    }
};

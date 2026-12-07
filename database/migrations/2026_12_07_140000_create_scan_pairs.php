<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('scan_pairs', function(Blueprint $table) {
            $table->string('id',64)->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('desktop_session',64);
            $table->string('phone_session',64)->nullable();
            $table->timestamp('expires_at')->index();
            $table->string('isbn',13)->nullable();
            $table->string('event_id',32)->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('scan_pairs'); }
};

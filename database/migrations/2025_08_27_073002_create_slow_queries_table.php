<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('slow_queries', function (Blueprint $table) {
            $table->id();
            $table->text('query_sql');
            $table->decimal('execution_time', 10, 4); // seconds with microsecond precision
            $table->string('database_name')->nullable();
            $table->string('user_name')->nullable();
            $table->string('host')->nullable();
            $table->integer('rows_examined')->nullable();
            $table->integer('rows_sent')->nullable();
            $table->timestamp('query_time');
            $table->string('query_hash', 64)->index(); // MD5 hash for grouping similar queries
            $table->json('bindings')->nullable(); // Query parameters if available
            $table->timestamps();
            
            $table->index(['execution_time', 'query_time']);
            $table->index(['query_hash', 'query_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('slow_queries');
    }
};

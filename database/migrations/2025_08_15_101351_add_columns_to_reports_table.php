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
        Schema::table('reports', function (Blueprint $table) {
            $table->string('type')->nullable()->after('id');
            $table->string('title')->nullable()->after('type');
            $table->json('parameters')->nullable()->after('title');
            $table->foreignId('generated_by')->nullable()->constrained('users')->after('parameters');
            $table->timestamp('generated_at')->nullable()->after('generated_by');
            $table->string('status')->default('pending')->after('generated_at');
            $table->string('file_path')->nullable()->after('status');
            $table->string('format')->nullable()->after('file_path');
            $table->bigInteger('file_size')->nullable()->after('format');
            $table->text('error_message')->nullable()->after('file_size');
            $table->timestamp('expires_at')->nullable()->after('error_message');
            
            // Add indexes for search performance
            $table->index(['type', 'status']);
            $table->index(['title', 'status']);
            $table->index('generated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['generated_by']);
            $table->dropIndex(['type', 'status']);
            $table->dropIndex(['title', 'status']);
            $table->dropIndex(['generated_at']);
            
            $table->dropColumn([
                'type',
                'title', 
                'parameters',
                'generated_by',
                'generated_at',
                'status',
                'file_path',
                'format',
                'file_size',
                'error_message',
                'expires_at'
            ]);
        });
    }
};

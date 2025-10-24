<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conflict_resolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_id')->constrained()->onDelete('cascade');
            $table->enum('resolution_type', [
                'reschedule_request',
                'reassign_vehicle', 
                'reassign_driver',
                'split_request',
                'merge_requests',
                'cancel_request',
                'priority_override',
                'pool_reallocation',
                'maintenance_reschedule'
            ]);
            $table->json('resolution_data'); // Specific resolution details
            $table->enum('status', ['proposed', 'approved', 'implemented', 'failed'])->default('proposed');
            $table->integer('priority_score')->default(0); // For ranking resolution options
            $table->text('impact_assessment')->nullable();
            $table->json('affected_parties')->nullable(); // Users/entities affected by resolution
            $table->foreignId('proposed_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('proposed_at');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('implemented_at')->nullable();
            $table->timestamps();

            $table->index(['conflict_id', 'status']);
            $table->index(['resolution_type', 'status']);
            $table->index('priority_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conflict_resolutions');
    }
};
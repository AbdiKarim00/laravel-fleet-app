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
        Schema::create('access_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id'); // user being changed
            $table->foreignId('changed_by'); // user making the change
            $table->enum('change_type', [
                'role_change', 
                'permission_change', 
                'status_change',
                'department_change',
                'access_grant',
                'access_revoke'
            ]);
            $table->string('field_name'); // what field was changed
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->text('reason')->nullable();
            $table->ipAddress('ip_address');
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable(); // additional context
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('changed_by')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes for performance
            $table->index(['user_id', 'created_at']);
            $table->index(['changed_by', 'created_at']);
            $table->index(['change_type', 'created_at']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_changes');
    }
};
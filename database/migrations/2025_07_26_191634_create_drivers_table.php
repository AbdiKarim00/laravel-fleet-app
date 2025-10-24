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
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('personal_number')->unique();
            $table->string('name');
            $table->string('license_number')->nullable();
            $table->date('license_expiry')->nullable();
            $table->string('license_class', 50)->nullable();
            $table->string('department')->nullable();
            $table->string('rank')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 50)->nullable();
            $table->string('license_document_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('has_defensive_driving')->default(false);
            $table->boolean('has_first_aid')->default(false);
            $table->string('tax_pin')->nullable();
            $table->string('id_number')->nullable();
            $table->string('gender')->nullable();
            $table->integer('age')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('designation')->nullable();
            $table->string('job_group')->nullable();
            $table->boolean('special_need')->default(false);
            $table->date('date_hired')->nullable();
            $table->string('employment_type')->nullable();
            $table->string('work_county')->nullable();
            $table->string('deployment')->nullable();
            $table->string('vote_name')->nullable();
            $table->string('sub_vote_name')->nullable();
            $table->string('head_name')->nullable();
            $table->string('sub_head_name')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('project_id')->nullable();
            $table->foreignId('user_id')->nullable()->unique();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('project_id')->references('id')->on('projects');
            $table->foreign('user_id')->references('id')->on('users');
            
            // Indexes
            $table->index(['project_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};

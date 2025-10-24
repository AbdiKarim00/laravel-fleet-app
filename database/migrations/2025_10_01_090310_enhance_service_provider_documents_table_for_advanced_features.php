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
        Schema::table('service_provider_documents', function (Blueprint $table) {
            // Drop the existing index first
            $table->dropIndex(['service_provider_id', 'document_type']);
        });
        
        Schema::table('service_provider_documents', function (Blueprint $table) {
            // Enhanced categorization - replace document_type with document_category
            $table->dropColumn('document_type');
            $table->enum('document_category', [
                'certification', 
                'insurance', 
                'license', 
                'contract', 
                'invoice', 
                'receipt', 
                'report', 
                'other'
            ])->after('work_order_id');
            
            // Add verification tracking fields
            $table->boolean('is_verified')->default(false)->after('description');
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null')->after('is_verified');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            
            // Add expiry tracking
            $table->date('expiry_date')->nullable()->after('verified_at');
            
            // Add enhanced metadata
            $table->string('original_filename')->after('file_name');
            $table->string('storage_path')->after('original_filename');
            $table->json('metadata')->nullable()->after('storage_path'); // For storing additional file metadata
            
            // Add indexes for performance
            $table->index(['document_category']);
            $table->index(['is_verified']);
            $table->index(['expiry_date']);
            $table->index(['verified_by']);
            $table->index(['uploaded_by']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_provider_documents', function (Blueprint $table) {
            // Drop new columns
            $table->dropIndex(['document_category']);
            $table->dropIndex(['is_verified']);
            $table->dropIndex(['expiry_date']);
            $table->dropIndex(['verified_by']);
            $table->dropIndex(['uploaded_by']);
            
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'document_category',
                'is_verified',
                'verified_by',
                'verified_at',
                'expiry_date',
                'original_filename',
                'storage_path',
                'metadata'
            ]);
        });
        
        Schema::table('service_provider_documents', function (Blueprint $table) {
            // Restore original document_type column
            $table->enum('document_type', ['certificate', 'license', 'receipt', 'invoice', 'photo', 'other'])
                  ->after('work_order_id');
            
            // Restore original index
            $table->index(['service_provider_id', 'document_type']);
        });
    }
};

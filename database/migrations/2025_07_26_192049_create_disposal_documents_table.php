<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('disposal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_disposal_id')->constrained()->onDelete('cascade');
            $table->string('document_type'); // certificate, valuation_report, transfer_deed, compliance_record
            $table->string('document_name');
            $table->string('file_path');
            $table->string('file_type'); // pdf, doc, jpg, etc.
            $table->integer('file_size'); // in bytes
            $table->string('document_number')->nullable(); // official document number
            $table->timestamp('issue_date')->nullable();
            $table->timestamp('expiry_date')->nullable();
            $table->string('issued_by')->nullable(); // issuing authority
            $table->text('description')->nullable();
            $table->json('metadata')->nullable(); // additional document properties
            $table->string('status')->default('active'); // active, archived, expired
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            $table->index(['asset_disposal_id', 'document_type']);
            $table->index(['document_type', 'status']);
            $table->index(['issue_date', 'expiry_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('disposal_documents');
    }
};
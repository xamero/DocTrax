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
        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->onDelete('cascade');
            $table->string('file_name');
            $table->string('original_name');
            $table->string('file_path', 500)->comment('Storage path');
            $table->unsignedBigInteger('file_size')->comment('Size in bytes');
            $table->string('mime_type', 100);
            $table->enum('file_type', [
                'request_letter',
                'justification',
                'bac_resolution',
                'bid_documents',
                'other'
            ])->default('other');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('document_id');
            $table->index('file_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
    }
};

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
        Schema::create('document_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null')->comment('NULL for public/system actions');
            $table->foreignId('office_id')->nullable()->constrained('offices')->onDelete('set null')->comment('Office where action occurred');
            $table->foreignId('to_office_id')->nullable()->constrained('offices')->onDelete('set null')->comment('For forward/return actions');
            $table->enum('action_type', [
                'document_registered',
                'document_received',
                'document_reviewed',
                'document_forwarded',
                'document_returned',
                'document_completed',
                'document_status_changed',
                'attachment_uploaded',
                'attachment_deleted',
                'document_viewed',
                'tracking_viewed'
            ]);
            $table->string('action_description', 500);
            $table->string('previous_status', 50)->nullable();
            $table->string('new_status', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->string('ip_address', 45)->nullable()->comment('IPv4 or IPv6');
            $table->text('user_agent')->nullable();
            $table->unsignedInteger('elapsed_time_seconds')->nullable()->comment('Time spent at office');
            $table->json('metadata')->nullable()->comment('Additional context');
            $table->timestamp('created_at')->useCurrent();

            // Note: No updated_at or deleted_at - logs are immutable

            $table->index('document_id');
            $table->index('user_id');
            $table->index('office_id');
            $table->index('action_type');
            $table->index('created_at');
            $table->index(['document_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_logs');
    }
};

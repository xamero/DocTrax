<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL requires recreating the enum column to add new values
        DB::statement("ALTER TABLE document_logs MODIFY COLUMN action_type ENUM(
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
            'tracking_viewed',
            'document_unregistered',
            'document_routed',
            'document_available_for_pickup',
            'document_picked_up'
        ) NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values (without the new ones)
        DB::statement("ALTER TABLE document_logs MODIFY COLUMN action_type ENUM(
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
        ) NOT NULL");
    }
};

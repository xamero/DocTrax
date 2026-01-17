<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify the status enum to include 'available_for_pickup'
        DB::statement("ALTER TABLE documents MODIFY COLUMN status ENUM(
            'draft',
            'registered',
            'in_transit',
            'received',
            'under_review',
            'approved',
            'available_for_pickup',
            'returned',
            'forwarded',
            'completed',
            'cancelled'
        ) DEFAULT 'draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'available_for_pickup' from the enum
        DB::statement("ALTER TABLE documents MODIFY COLUMN status ENUM(
            'draft',
            'registered',
            'in_transit',
            'received',
            'under_review',
            'approved',
            'returned',
            'forwarded',
            'completed',
            'cancelled'
        ) DEFAULT 'draft'");
    }
};

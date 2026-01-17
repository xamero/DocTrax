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
        // Modify the movement_type enum to include 'pickup'
        DB::statement("ALTER TABLE document_movements MODIFY COLUMN movement_type ENUM(
            'initial',
            'forward',
            'pickup',
            'return',
            'reassignment'
        ) DEFAULT 'forward'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'pickup' from the enum
        DB::statement("ALTER TABLE document_movements MODIFY COLUMN movement_type ENUM(
            'initial',
            'forward',
            'return',
            'reassignment'
        ) DEFAULT 'forward'");
    }
};

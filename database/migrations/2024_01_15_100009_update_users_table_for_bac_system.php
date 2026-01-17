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
        Schema::table('users', function (Blueprint $table) {
            // Add office_id if it doesn't exist
            if (!Schema::hasColumn('users', 'office_id')) {
                $table->foreignId('office_id')->nullable()->after('id')->constrained('offices')->onDelete('set null');
            } else {
                // Column exists but might not have foreign key
                if (!Schema::hasColumn('users', 'office_id')) {
                    $table->foreignId('office_id')->nullable()->change();
                }
            }
            
            // Add other columns if they don't exist
            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['super_admin', 'office_user'])->default('office_user')->after('email');
            }
            
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('role');
            }
            
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            }
        });
        
        // Add foreign key constraint separately if it doesn't exist
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'users' 
            AND COLUMN_NAME = 'office_id' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        if (empty($foreignKeys)) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('office_id')->references('id')->on('offices')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['office_id']);
            $table->dropColumn(['office_id', 'role', 'is_active', 'last_login_at']);
        });
    }
};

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
        Schema::create('document_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->onDelete('cascade');
            $table->foreignId('from_office_id')->nullable()->constrained('offices')->onDelete('set null')->comment('NULL for initial assignment');
            $table->foreignId('to_office_id')->constrained('offices')->onDelete('restrict');
            $table->enum('movement_type', [
                'initial',
                'forward',
                'return',
                'reassignment'
            ])->default('forward');
            $table->string('action_taken', 255)->nullable()->comment('Action description');
            $table->text('remarks')->nullable();
            $table->foreignId('moved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('moved_at');
            $table->timestamp('received_at')->nullable()->comment('When to_office received it');
            $table->unsignedInteger('elapsed_time_seconds')->nullable()->comment('Time from previous office');
            $table->timestamps();

            $table->index('document_id');
            $table->index('from_office_id');
            $table->index('to_office_id');
            $table->index('moved_at');
            $table->index('received_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_movements');
    }
};

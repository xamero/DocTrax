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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 50)->unique()->comment('BAC-YYYY-NNNNNN');
            $table->string('title', 500);
            $table->text('description')->nullable();
            $table->enum('procurement_type', [
                'shopping',
                'small_value',
                'competitive_bidding',
                'negotiated',
                'repeat_order',
                'emergency'
            ]);
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->foreignId('route_id')->constrained('routes')->onDelete('restrict')->comment('Assigned route (immutable after registration)');
            $table->foreignId('origin_office_id')->constrained('offices')->onDelete('restrict')->comment('Originating office');
            $table->foreignId('current_office_id')->nullable()->constrained('offices')->onDelete('set null')->comment('Current office (NULL if completed)');
            $table->enum('status', [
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
            ])->default('draft');
            $table->foreignId('registered_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('qr_code_path', 500)->nullable()->comment('Storage path to QR code image');
            $table->string('barcode_path', 500)->nullable()->comment('Storage path to barcode image');
            $table->string('routing_slip_path', 500)->nullable()->comment('PDF routing slip path');
            $table->json('metadata')->nullable()->comment('Additional document metadata');
            $table->timestamps();
            $table->softDeletes();

            $table->index('tracking_number');
            $table->index('status');
            $table->index('route_id');
            $table->index('origin_office_id');
            $table->index('current_office_id');
            $table->index('procurement_type');
            $table->index('registered_at');
            $table->index('completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};

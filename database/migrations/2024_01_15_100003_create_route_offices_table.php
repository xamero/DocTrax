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
        Schema::create('route_offices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->onDelete('cascade');
            $table->foreignId('office_id')->constrained('offices')->onDelete('cascade');
            $table->integer('sequence')->comment('Order in route (1, 2, 3, ...)');
            $table->boolean('is_required')->default(true)->comment('Must visit this office');
            $table->boolean('is_conditional')->default(false)->comment('Conditional routing');
            $table->text('condition_logic')->nullable()->comment('JSON: conditions for routing');
            $table->integer('estimated_days')->nullable()->comment('Estimated processing days');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['route_id', 'sequence']);
            $table->unique(['route_id', 'office_id']);
            $table->index('route_id');
            $table->index('office_id');
            $table->index('sequence');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('route_offices');
    }
};

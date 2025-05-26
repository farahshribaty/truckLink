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
        Schema::create('shipment_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_request_id')->constrained('shipment_requests')->onDelete('cascade');
            $table->foreignId('transferred_materials_id')->constrained('transferred_materials')->onDelete('cascade');
            $table->string('product_name');
            $table->string('product_image')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_fragile')->default(false);
            $table->decimal('weight', 8, 2)->nullable()->comment('Weight in kg');
            $table->decimal('volume', 8, 2)->nullable()->comment('Volume in cubic meters');
            $table->timestamps();
            
            // Indexes for improved query performance
            $table->index('shipment_request_id');
            $table->index('transferred_materials_id');
            $table->index('is_fragile');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_request_items');
    }
};
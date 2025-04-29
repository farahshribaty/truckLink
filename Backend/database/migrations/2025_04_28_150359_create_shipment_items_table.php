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
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_request_id')->constrained('shipment_requests')->onDelete('cascade');
            $table->string('name');
            $table->foreignId('category_id')->constrained('transferred__materials');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_breakable')->default(false);
            $table->timestamps();
            
            // Indexes
            $table->index('shipment_request_id');
            $table->index('category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};
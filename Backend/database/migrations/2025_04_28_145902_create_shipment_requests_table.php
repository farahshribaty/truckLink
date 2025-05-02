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
        Schema::create('shipment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->onDelete('cascade');
            $table->foreignId('factory_address_id')->constrained('factory_addresses')->onDelete('cascade');
            $table->string('customs_document', 255);
            $table->enum('shipping_type', ['partial', 'door-to-door'])->default('door-to-door');
            $table->boolean('is_express')->default(false);
            
            // Recipient information
            $table->string('receiver_name');
            $table->string('receiver_phone');
            $table->string('receiver_national_id');
            $table->foreignId('receiver_city_id')->constrained('cities')->onDelete('cascade');
            $table->decimal('receiver_latitude', 10, 8);
            $table->decimal('receiver_longitude', 11, 8);
            
            $table->enum('status', ['pending', 'processing', 'accepted', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
            
            // Indexes for improved query performance
            $table->index('factory_id');
            $table->index('factory_address_id');
            $table->index('shipping_type');
            $table->index('is_express');
            $table->index('status');
            $table->index('receiver_city_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_requests');
    }
};
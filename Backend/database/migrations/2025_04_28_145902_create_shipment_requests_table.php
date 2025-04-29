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
            $table->string('customs_declaration')->nullable();
            $table->tinyInteger('request_type')->comment('0: door-to-door, 1: partial');
            $table->boolean('is_instant')->default(false);
            $table->string('status')->default('pending');
            
            // Recipient information
            $table->string('recipient_full_name');
            $table->string('recipient_contact_number', 20);
            $table->string('recipient_national_id', 30);
            $table->foreignId('recipient_city_id')->constrained('cities');
            $table->decimal('recipient_latitude', 10, 8);
            $table->decimal('recipient_longitude', 11, 8);
            
            $table->timestamps();
            
            // Indexes
            $table->index('factory_id');
            $table->index('status');
            $table->index('request_type');
            $table->index('recipient_city_id');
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
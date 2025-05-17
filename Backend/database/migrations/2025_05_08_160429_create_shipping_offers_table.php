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
        Schema::create('shipping_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipment_request_id')->constrained()->cascadeOnDelete();
            $table->decimal('estimated_cost', 10, 2);
            $table->dateTime('estimated_time');
            $table->tinyInteger('status')->default(0);
            $table->dateTime('valid_until')->nullable(); 
            $table->text('notes')->nullable(); 
            $table->json('receiver_branch_ids')->nullable();
            $table->foreignId('delivery_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_offers');
    }
};

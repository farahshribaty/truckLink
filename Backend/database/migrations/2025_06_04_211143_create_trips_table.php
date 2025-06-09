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
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipping_company_id')->constrained()->cascadeOnDelete();
            
            $table->foreignId('start_branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('end_branch_id')->constrained('branches')->cascadeOnDelete();
        
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
        
            $table->string('total_distance')->nullable(); 
            $table->string('estimated_time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};

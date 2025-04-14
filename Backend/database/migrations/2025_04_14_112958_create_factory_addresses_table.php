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
        Schema::create('factory_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('factory_id')->constrained('factories')->onDelete('cascade');
                $table->foreignId('city_id')->constrained('cities')->onDelete('cascade');
                $table->decimal('latitude', 10, 8);
                $table->decimal('longitude', 11, 8);
                $table->string('address');
                $table->boolean('is_main')->default(false);
                $table->timestamps();
                
                // Indexing for improved performance
                $table->index('city_id');
                $table->index('is_main');
            });
       
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factory_addresses');
    }
};

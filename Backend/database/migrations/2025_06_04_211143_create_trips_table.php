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
            $table->foreignId('truck_id')->constrained();
            $table->foreignId('driver_id')->constrained();
            $table->foreignId('shipping_company_id')->constrained();
            $table->foreignId('start_city_id')->constrained('cities');
            $table->foreignId('end_city_id')->constrained('cities');
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->tinyInteger('type');
            $table->tinyInteger('status')->default(0);
            $table->float('total_distance')->nullable(); 
            $table->integer('estimated_time')->nullable();
            $table->string('public_code')->nullable()->unique();
            $table->string('private_code')->nullable()->unique();
            $table->string('device_id')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('long', 10, 7)->nullable();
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

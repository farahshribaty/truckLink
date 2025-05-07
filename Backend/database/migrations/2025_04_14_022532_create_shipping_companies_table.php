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
        Schema::create('shipping_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_company_user_id')->constrained()->cascadeOnDelete();
            $table->string('company_name', 45);
            $table->string('company_image', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->tinyInteger('start_day')->unsigned()->nullable();
            $table->tinyInteger('end_day')->unsigned()->nullable();
            $table->time('start_hour')->nullable();
            $table->time('end_hour')->nullable();
            $table->json('contact_numbers')->nullable();
            $table->tinyInteger('shipping_type');
            $table->timestamps();
            
            // Indexing for improved performance
            $table->index('company_name');
            $table->index('shipping_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_companies');
    }
};
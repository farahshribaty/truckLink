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
        Schema::create('transferred_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 45);
            $table->string('name_ar', 45);
            $table->timestamps();
            
      
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transferred_materials');
    }
};
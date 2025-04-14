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
            $table->foreignId('shipping_company_user_id')->constrained('shipping_company_users')->onDelete('cascade');
            $table->string('company_name', 45);
            $table->string('company_image', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->string('license', 45);
            $table->string('shipping_type', 45);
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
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
        Schema::create('shipping_company_users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 45);
            $table->string('last_name', 45);
            $table->string('email', 45)->unique();
            $table->string('phone', 45);
            $table->string('location', 45);
            $table->string('user_name', 45)->unique();
            $table->string('password');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->string('is_blocked', 45)->nullable();
            $table->boolean('is_company')->default(false);
            $table->foreignId('manager_id')->nullable()->default(null)->constrained('shipping_company_users')->cascadeOnDelete();
            $table->rememberToken();
            $table->timestamps();
            
            // Indexing for improved performance
            $table->index('user_name');
            $table->index('is_active');
            $table->index('is_verified');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_company_users');
    }
};
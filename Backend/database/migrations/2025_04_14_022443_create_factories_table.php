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
        Schema::create('factories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('factory_users')->onDelete('cascade');
            $table->string('factory_name', 45);
            $table->string('contact_person', 45);
            $table->string('address', 45);
            $table->timestamps();
            
            // Indexing for improved performance
            $table->index('factory_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factories');
    }
};
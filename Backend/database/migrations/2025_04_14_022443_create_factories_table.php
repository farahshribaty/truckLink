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
            $table->string('factory_name', 40);
            $table->string('factory_image', 255)->nullable();
            $table->timestamp('registration_date')->useCurrent();
            $table->boolean('active_status')->default(false);
            $table->timestamps();
            
            $table->index('factory_name');
            $table->index('active_status');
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
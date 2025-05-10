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
        Schema::create('factory_rejections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->timestamp('rejected_at');
            $table->boolean('is_update')->default(false)
                  ->comment('Indicates if this is a rejection of an update to an existing commercial record');
            $table->timestamps();
            
            // Add indexes for better performance
            $table->index('factory_id');
            $table->index('rejected_at');
            $table->index('is_update');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factory_rejections');
    }
};
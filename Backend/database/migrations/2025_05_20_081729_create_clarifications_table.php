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
        Schema::create('clarifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipping_company_id')->constrained()->cascadeOnDelete();
            $table->text('question'); 
            $table->text('answer')->nullable(); 
            $table->string('image')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->dateTime('answered_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clarifications');
    }
};

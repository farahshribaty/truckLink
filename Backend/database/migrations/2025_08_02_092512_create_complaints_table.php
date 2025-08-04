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
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->onDelete('cascade');
            $table->foreignId('type_id')->constrained('complaint_types')->onDelete('cascade');
            $table->unsignedBigInteger('complainant_id');
            $table->string('complainant_type');
            $table->unsignedBigInteger('defendant_id');
            $table->string('defendant_type');
            $table->text('description');
            $table->tinyInteger('status')->default(0); 
            $table->unsignedInteger('current_round_number')->default(1);
            $table->timestamp('current_round_start_date')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};

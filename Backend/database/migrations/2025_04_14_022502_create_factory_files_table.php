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
        Schema::create('factory_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factory_user_id')->constrained('factory_users')->onDelete('cascade');
            $table->string('file_type', 45);
            $table->string('file_path', 255);
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
            
            // Indexing for improved performance
            $table->index('file_type');
            $table->index('uploaded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factory_files');
    }
};
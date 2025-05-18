<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\RequestStatus;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factory_id')->nullable()->constrained('factories')->onDelete('cascade');
            // Use integer for enum instead of string enum
            $table->tinyInteger('status')->default(RequestStatus::Pending->value);
            $table->timestamp('submitted_at');
            $table->boolean('is_update')->default(false)->comment('Indicates if this is an update to an existing commercial record');
            $table->timestamp('processed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
            
            // Add indexes
            $table->index('status');
            $table->index('submitted_at');
            $table->index('is_update');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verification_requests');
    }
};
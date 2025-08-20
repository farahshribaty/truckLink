<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\AccountStatus;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('factory_users', function (Blueprint $table) {
            $table->id();
            // $table->foreignId('factory_id')->nullable()->constrained('factories')->onDelete('set null');
            $table->string('first_name', 45);
            $table->string('last_name', 45);
            $table->string('phone', 45);
            $table->string('user_name', 45)->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->integer('account_status')->default(AccountStatus::PENDING->value);
            $table->tinyInteger('previous_account_status')->nullable();
            $table->timestamp('blocked_until')->nullable();
            $table->string('block_reason')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_factory')->default(true);
            $table->rememberToken();
            $table->timestamps();
            
            // Indexing for improved performance
            $table->index('user_name');
            $table->index('account_status');
            $table->index('is_admin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factory_users');
    }
};
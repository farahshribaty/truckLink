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
        Schema::table('verification_requests', function (Blueprint $table) {
            $table->foreignId('company_id')->after('factory_id')->nullable()->default(null)
            ->constrained('shipping_companies')->cascadeOnDelete();
        });

        Schema::table('shipping_companies', function (Blueprint $table) {
            $table->string('cover_image', 255)->nullable()->after('company_image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verification_requests', function (Blueprint $table) {
            $table->dropColumn('company_id');
        });

        Schema::table('shipping_companies', function (Blueprint $table) {
            $table->dropColumn('cover_image');
        });
    }
};

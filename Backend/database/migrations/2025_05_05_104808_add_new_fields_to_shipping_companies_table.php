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
        Schema::table('shipping_companies', function (Blueprint $table) {
            $table->string('company_email')->after('company_name')->unique();
            $table->tinyInteger('is_available')->default(false)->after('shipping_type');
            $table->date('founding_date')->nullable()->after('is_available');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipping_companies', function (Blueprint $table) {
            $table->dropColumn('company_email');
            $table->dropColumn('is_available');
            $table->dropColumn('founding_date');
        });
    }
};

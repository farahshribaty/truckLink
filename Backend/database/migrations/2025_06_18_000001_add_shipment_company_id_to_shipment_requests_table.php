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
        Schema::table('shipment_requests', function (Blueprint $table) {
            $table->foreignId('shipment_company_id')
                ->nullable()
                ->after('factory_id')
                ->constrained('shipping_companies')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipment_requests', function (Blueprint $table) {
            $table->dropForeign(['shipment_company_id']);
            $table->dropColumn('shipment_company_id');
        });
    }
}; 
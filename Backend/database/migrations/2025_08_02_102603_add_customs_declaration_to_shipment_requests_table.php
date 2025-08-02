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
            // Add customs_declaration field
            $table->string('customs_declaration')->nullable()->after('factory_address_id');
            
            // Drop customs_document_id foreign key if exists
            if (Schema::hasColumn('shipment_requests', 'customs_document_id')) {
                $table->dropForeign(['customs_document_id']);
                $table->dropColumn('customs_document_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipment_requests', function (Blueprint $table) {
            // Drop customs_declaration field
            $table->dropColumn('customs_declaration');
            
            // Re-add customs_document_id field
            $table->foreignId('customs_document_id')->nullable()->constrained('factory_files')->nullOnDelete();
        });
    }
};

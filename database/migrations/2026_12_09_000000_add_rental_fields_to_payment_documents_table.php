<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_documents', function (Blueprint $table) {
            $table->string('rental_contract_number')->nullable()->after('po_termin_type');
            $table->string('rental_period')->nullable()->after('rental_contract_number');
            $table->unsignedInteger('rental_term_number')->nullable()->after('rental_period');
            $table->decimal('rental_term_amount', 15, 2)->nullable()->after('rental_term_number');
        });
    }

    public function down(): void
    {
        Schema::table('payment_documents', function (Blueprint $table) {
            $table->dropColumn(['rental_contract_number', 'rental_period', 'rental_term_number', 'rental_term_amount']);
        });
    }
};

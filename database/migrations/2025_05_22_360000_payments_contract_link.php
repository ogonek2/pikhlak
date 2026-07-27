<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_client_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('rental_client_payments', 'rental_client_contract_id')) {
                $table->foreignId('rental_client_contract_id')
                    ->nullable()
                    ->after('rental_client_id')
                    ->constrained('rental_client_contracts')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('rental_client_payments', 'currency')) {
                $table->string('currency', 3)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('rental_client_payments', 'period_start')) {
                $table->date('period_start')->nullable()->after('due_date');
            }
            if (! Schema::hasColumn('rental_client_payments', 'period_end')) {
                $table->date('period_end')->nullable()->after('period_start');
            }
        });

        Schema::table('rental_client_payments', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('rental_client_payments'))->pluck('name');
            if (! $indexes->contains('rcp_contract_type_status_idx')) {
                $table->index(
                    ['rental_client_contract_id', 'type', 'status'],
                    'rcp_contract_type_status_idx'
                );
            }
        });
    }

    public function down(): void
    {
        Schema::table('rental_client_payments', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('rental_client_payments'))->pluck('name');
            if ($indexes->contains('rcp_contract_type_status_idx')) {
                $table->dropIndex('rcp_contract_type_status_idx');
            }
            if (Schema::hasColumn('rental_client_payments', 'rental_client_contract_id')) {
                $table->dropConstrainedForeignId('rental_client_contract_id');
            }
            foreach (['currency', 'period_start', 'period_end'] as $col) {
                if (Schema::hasColumn('rental_client_payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

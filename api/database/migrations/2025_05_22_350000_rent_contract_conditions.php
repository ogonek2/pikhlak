<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_client_contracts', function (Blueprint $table) {
            $table->string('preset_key', 40)->nullable()->after('buyout_option');
            $table->string('rent_type', 40)->nullable()->after('preset_key'); // fixed|flexible
            $table->string('period_unit', 20)->nullable()->after('rent_type'); // day|week|month|period_4w
            $table->unsignedInteger('mileage_limit')->nullable()->after('period_unit');
            $table->decimal('excess_mileage_rate', 12, 2)->nullable()->after('mileage_limit');
            $table->decimal('deposit_amount', 12, 2)->nullable()->after('excess_mileage_rate');
            $table->boolean('auto_renew')->default(false)->after('deposit_amount');
            $table->unsignedSmallInteger('renew_term')->nullable()->after('auto_renew');
        });
    }

    public function down(): void
    {
        Schema::table('rental_client_contracts', function (Blueprint $table) {
            $table->dropColumn([
                'preset_key', 'rent_type', 'period_unit',
                'mileage_limit', 'excess_mileage_rate', 'deposit_amount',
                'auto_renew', 'renew_term',
            ]);
        });
    }
};

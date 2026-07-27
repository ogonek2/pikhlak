<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_client_contracts', function (Blueprint $table) {
            if (! Schema::hasColumn('rental_client_contracts', 'buyout_sum')) {
                $table->decimal('buyout_sum', 12, 2)->nullable()->after('total_amount');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'car_cost')) {
                $table->decimal('car_cost', 12, 2)->nullable()->after('buyout_sum');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'markup')) {
                $table->decimal('markup', 12, 2)->nullable()->after('car_cost');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'extra_expenses')) {
                $table->decimal('extra_expenses', 12, 2)->nullable()->after('markup');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'extra_expenses_note')) {
                $table->string('extra_expenses_note', 500)->nullable()->after('extra_expenses');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'payment_period')) {
                $table->string('payment_period', 30)->nullable()->after('period_unit');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'interest_type')) {
                $table->string('interest_type', 40)->nullable()->after('payment_period');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'one_time_commission')) {
                $table->decimal('one_time_commission', 8, 4)->nullable()->after('overpayment_rate');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'penalty_rate')) {
                $table->decimal('penalty_rate', 8, 4)->nullable()->after('one_time_commission');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'penalty_after_days')) {
                $table->unsignedSmallInteger('penalty_after_days')->nullable()->after('penalty_rate');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'first_payment_date')) {
                $table->date('first_payment_date')->nullable()->after('rent_start');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'payment_day')) {
                $table->unsignedTinyInteger('payment_day')->nullable()->after('first_payment_date');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'create_maintenance_deposit')) {
                $table->boolean('create_maintenance_deposit')->default(false)->after('deposit_amount');
            }
            if (! Schema::hasColumn('rental_client_contracts', 'deposit_currency')) {
                $table->string('deposit_currency', 3)->nullable()->after('create_maintenance_deposit');
            }
        });

        Schema::table('rental_client_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('rental_client_payments', 'principal_amount')) {
                $table->decimal('principal_amount', 12, 2)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('rental_client_payments', 'interest_amount')) {
                $table->decimal('interest_amount', 12, 2)->nullable()->after('principal_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rental_client_contracts', function (Blueprint $table) {
            foreach ([
                'buyout_sum', 'car_cost', 'markup', 'extra_expenses', 'extra_expenses_note',
                'payment_period', 'interest_type', 'one_time_commission', 'penalty_rate',
                'penalty_after_days', 'first_payment_date', 'payment_day',
                'create_maintenance_deposit', 'deposit_currency',
            ] as $col) {
                if (Schema::hasColumn('rental_client_contracts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('rental_client_payments', function (Blueprint $table) {
            foreach (['principal_amount', 'interest_amount'] as $col) {
                if (Schema::hasColumn('rental_client_payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

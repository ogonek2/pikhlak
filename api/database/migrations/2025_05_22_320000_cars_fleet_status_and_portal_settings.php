<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->string('fleet_status', 32)->default('at_base')->after('status');
            $table->index(['project_id', 'fleet_status']);
        });

        // Cars already linked to active rental contracts → mark fleet status
        $linked = DB::table('rental_client_contracts as c')
            ->join('rental_clients as rc', 'rc.id', '=', 'c.rental_client_id')
            ->where('c.status', 'active')
            ->whereNotNull('c.car_id')
            ->select('c.car_id', 'c.buyout_option')
            ->get();

        foreach ($linked as $row) {
            DB::table('cars')->where('id', $row->car_id)->update([
                'fleet_status' => $row->buyout_option ? 'buyout' : 'rent',
                'status' => 'reserved',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'fleet_status']);
            $table->dropColumn('fleet_status');
        });
    }
};

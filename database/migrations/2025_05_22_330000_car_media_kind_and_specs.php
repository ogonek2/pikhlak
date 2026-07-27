<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_media', function (Blueprint $table) {
            $table->string('kind', 32)->default('gallery')->after('type');
            $table->index(['car_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::table('car_media', function (Blueprint $table) {
            $table->dropIndex(['car_id', 'kind']);
            $table->dropColumn('kind');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_clients', function (Blueprint $table) {
            $table->string('last_name', 80)->nullable()->after('full_name');
            $table->string('first_name', 80)->nullable()->after('last_name');
            $table->string('patronymic', 80)->nullable()->after('first_name');
            $table->string('passport_number', 60)->nullable()->after('email');
            $table->string('passport_issued_by', 255)->nullable()->after('passport_number');
            $table->string('address_registered', 255)->nullable()->after('passport_issued_by');
            $table->string('address_residence', 255)->nullable()->after('address_registered');
            $table->string('tax_id', 32)->nullable()->after('address_residence');
            $table->string('driver_license', 60)->nullable()->after('tax_id');
            $table->date('birth_date')->nullable()->after('driver_license');
            $table->unsignedTinyInteger('taxi_experience_years')->nullable()->after('birth_date');
            $table->string('city_knowledge', 40)->nullable()->after('taxi_experience_years');
        });

        Schema::create('rental_client_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_client_id')->constrained('rental_clients')->cascadeOnDelete();
            $table->string('type', 20)->default('image'); // image|document
            $table->string('kind', 32)->default('document'); // photo|license|document
            $table->string('path');
            $table->string('disk', 32)->default('public');
            $table->unsignedInteger('sort')->default(0);
            $table->string('alt')->nullable();
            $table->timestamps();

            $table->index(['rental_client_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_client_media');

        Schema::table('rental_clients', function (Blueprint $table) {
            $table->dropColumn([
                'last_name', 'first_name', 'patronymic',
                'passport_number', 'passport_issued_by',
                'address_registered', 'address_residence',
                'tax_id', 'driver_license', 'birth_date',
                'taxi_experience_years', 'city_knowledge',
            ]);
        });
    }
};

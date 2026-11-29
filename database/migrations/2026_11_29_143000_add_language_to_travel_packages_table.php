<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('travel_packages') && ! Schema::hasColumn('travel_packages', 'language')) {
            Schema::table('travel_packages', function (Blueprint $table) {
                $table->string('language', 8)->default('he')->after('currency');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('travel_packages') && Schema::hasColumn('travel_packages', 'language')) {
            Schema::table('travel_packages', function (Blueprint $table) {
                $table->dropColumn('language');
            });
        }
    }
};

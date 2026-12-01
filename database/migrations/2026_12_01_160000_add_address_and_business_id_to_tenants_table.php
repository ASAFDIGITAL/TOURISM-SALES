<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'address')) {
                $table->string('address', 255)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('tenants', 'business_id')) {
                $table->string('business_id', 60)->nullable()->after('address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'business_id')) {
                $table->dropColumn('business_id');
            }
            if (Schema::hasColumn('tenants', 'address')) {
                $table->dropColumn('address');
            }
        });
    }
};

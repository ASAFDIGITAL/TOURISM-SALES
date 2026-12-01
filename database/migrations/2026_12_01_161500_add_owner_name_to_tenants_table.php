<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'owner_name')) {
                $table->string('owner_name', 255)->nullable()->after('name');
            }
        });

        // Backfill owner_name for existing agencies from their owner/first agent user
        if (Schema::hasTable('users')) {
            $tenants = DB::table('tenants')->whereNull('owner_name')->get(['id']);
            foreach ($tenants as $tenant) {
                $owner = DB::table('users')
                    ->where('tenant_id', $tenant->id)
                    ->where('role', 'agent')
                    ->orderByRaw("CASE WHEN agency_role = 'owner' THEN 0 ELSE 1 END")
                    ->orderBy('id')
                    ->first(['name']);

                if ($owner && ! empty($owner->name)) {
                    DB::table('tenants')
                        ->where('id', $tenant->id)
                        ->update(['owner_name' => $owner->name]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'owner_name')) {
                $table->dropColumn('owner_name');
            }
        });
    }
};

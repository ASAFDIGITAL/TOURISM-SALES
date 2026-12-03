<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'inactive_24h_whatsapp_sent_at')) {
                $table->timestamp('inactive_24h_whatsapp_sent_at')->nullable()->after('welcome_whatsapp_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'inactive_24h_whatsapp_sent_at')) {
                $table->dropColumn('inactive_24h_whatsapp_sent_at');
            }
        });
    }
};

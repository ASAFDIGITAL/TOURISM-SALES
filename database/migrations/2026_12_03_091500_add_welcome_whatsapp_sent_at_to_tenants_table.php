<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'welcome_whatsapp_sent_at')) {
                $table->timestamp('welcome_whatsapp_sent_at')->nullable()->after('whatsapp_connected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'welcome_whatsapp_sent_at')) {
                $table->dropColumn('welcome_whatsapp_sent_at');
            }
        });
    }
};

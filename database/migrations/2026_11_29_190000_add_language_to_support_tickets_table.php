<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_tickets') && ! Schema::hasColumn('support_tickets', 'language')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->string('language', 8)->default('he')->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('support_tickets') && Schema::hasColumn('support_tickets', 'language')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->dropColumn('language');
            });
        }
    }
};

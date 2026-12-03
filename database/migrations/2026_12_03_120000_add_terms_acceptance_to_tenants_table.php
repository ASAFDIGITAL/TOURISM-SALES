<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable()->after('joined_at');
            }
            if (! Schema::hasColumn('tenants', 'terms_accepted_ip')) {
                $table->string('terms_accepted_ip', 45)->nullable()->after('terms_accepted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('tenants', 'terms_accepted_at')) {
                $cols[] = 'terms_accepted_at';
            }
            if (Schema::hasColumn('tenants', 'terms_accepted_ip')) {
                $cols[] = 'terms_accepted_ip';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

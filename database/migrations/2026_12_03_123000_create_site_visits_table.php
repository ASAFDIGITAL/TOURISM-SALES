<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_visits')) {
            return;
        }

        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('visited_date')->index();
            $table->string('visitor_hash', 64)->index();
            $table->string('path', 120)->index();
            $table->string('source', 40)->default('direct')->index();
            $table->string('utm_source', 80)->nullable();
            $table->string('utm_medium', 80)->nullable();
            $table->string('utm_campaign', 120)->nullable()->index();
            $table->string('referrer', 255)->nullable();
            $table->string('device', 16)->default('desktop');
            $table->string('locale', 8)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['visited_date', 'source']);
            $table->index(['visited_date', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};

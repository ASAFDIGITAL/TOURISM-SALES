<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'leads_webhook_token')) {
                $table->string('leads_webhook_token', 64)->nullable()->unique()->after('inactive_24h_whatsapp_sent_at');
            }
        });

        if (! Schema::hasTable('leads')) {
            Schema::create('leads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name', 255);
                $table->string('agency_name', 255)->nullable();
                $table->string('phone', 60)->nullable();
                $table->string('email', 255)->nullable();
                $table->string('status', 40)->default('new');
                $table->string('source', 60)->default('manual');
                $table->string('source_detail', 255)->nullable();
                $table->string('destination', 255)->nullable();
                $table->decimal('budget', 12, 2)->nullable();
                $table->unsignedSmallInteger('passengers_count')->nullable();
                $table->timestamp('follow_up_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('raw_payload')->nullable();
                $table->foreignId('converted_customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignId('converted_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->timestamp('converted_at')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['tenant_id', 'source']);
                $table->index(['tenant_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');

        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'leads_webhook_token')) {
                $table->dropUnique(['leads_webhook_token']);
                $table->dropColumn('leads_webhook_token');
            }
        });
    }
};

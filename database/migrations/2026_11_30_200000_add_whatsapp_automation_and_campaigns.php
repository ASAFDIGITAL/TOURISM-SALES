<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'whatsapp_automation_enabled')) {
                $table->boolean('whatsapp_automation_enabled')->default(false)->after('monthly_package_limit');
            }
            if (! Schema::hasColumn('plans', 'monthly_whatsapp_campaign_limit')) {
                $table->unsignedInteger('monthly_whatsapp_campaign_limit')->nullable()->after('whatsapp_automation_enabled');
            }
        });

        // Backfill default entitlements on existing plans (Start=off, Pro=500/mo, Business=unlimited)
        if (Schema::hasTable('plans')) {
            DB::table('plans')->where('slug', 'basic')->update([
                'whatsapp_automation_enabled' => false,
                'monthly_whatsapp_campaign_limit' => 0,
            ]);
            DB::table('plans')->where('slug', 'pro')->update([
                'whatsapp_automation_enabled' => true,
                'monthly_whatsapp_campaign_limit' => 500,
            ]);
            DB::table('plans')->where('slug', 'business')->update([
                'whatsapp_automation_enabled' => true,
                'monthly_whatsapp_campaign_limit' => null,
            ]);
        }

        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'whatsapp_automation_enabled')) {
                $table->boolean('whatsapp_automation_enabled')->nullable()->after('extra_sms_quota');
            }
            if (! Schema::hasColumn('tenants', 'extra_whatsapp_campaign_quota')) {
                $table->unsignedInteger('extra_whatsapp_campaign_quota')->default(0)->after('whatsapp_automation_enabled');
            }
            if (! Schema::hasColumn('tenants', 'whatsapp_instance_name')) {
                $table->string('whatsapp_instance_name', 80)->nullable()->unique()->after('extra_whatsapp_campaign_quota');
            }
            if (! Schema::hasColumn('tenants', 'whatsapp_status')) {
                $table->string('whatsapp_status', 32)->default('disconnected')->after('whatsapp_instance_name');
            }
            if (! Schema::hasColumn('tenants', 'whatsapp_phone')) {
                $table->string('whatsapp_phone', 40)->nullable()->after('whatsapp_status');
            }
            if (! Schema::hasColumn('tenants', 'whatsapp_connected_at')) {
                $table->timestamp('whatsapp_connected_at')->nullable()->after('whatsapp_phone');
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'whatsapp_opt_out')) {
                $table->boolean('whatsapp_opt_out')->default(false)->after('notes');
            }
        });

        if (! Schema::hasTable('whatsapp_campaigns')) {
            Schema::create('whatsapp_campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('travel_package_id')->nullable()->constrained('travel_packages')->nullOnDelete();
                $table->string('name', 180);
                $table->text('message');
                $table->string('image_path', 255)->nullable();
                $table->string('audience_type', 32)->default('all'); // all | destination | manual
                $table->json('audience_filter')->nullable();
                $table->string('status', 32)->default('draft'); // draft | sending | paused | completed | failed
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedSmallInteger('min_delay_seconds')->default(10);
                $table->unsignedSmallInteger('max_delay_seconds')->default(22);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('last_dispatched_at')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
            });
        }

        if (! Schema::hasTable('whatsapp_campaign_recipients')) {
            Schema::create('whatsapp_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained('whatsapp_campaigns')->cascadeOnDelete();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('customer_name', 160)->nullable();
                $table->string('phone', 40);
                $table->text('rendered_message');
                $table->string('status', 24)->default('pending'); // pending | sent | failed | skipped
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['campaign_id', 'status']);
                $table->index(['tenant_id', 'status', 'sent_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_campaign_recipients');
        Schema::dropIfExists('whatsapp_campaigns');

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'whatsapp_opt_out')) {
                $table->dropColumn('whatsapp_opt_out');
            }
        });

        Schema::table('tenants', function (Blueprint $table) {
            $cols = array_filter([
                'whatsapp_automation_enabled',
                'extra_whatsapp_campaign_quota',
                'whatsapp_instance_name',
                'whatsapp_status',
                'whatsapp_phone',
                'whatsapp_connected_at',
            ], fn (string $c) => Schema::hasColumn('tenants', $c));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('plans', function (Blueprint $table) {
            $cols = array_filter([
                'whatsapp_automation_enabled',
                'monthly_whatsapp_campaign_limit',
            ], fn (string $c) => Schema::hasColumn('plans', $c));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

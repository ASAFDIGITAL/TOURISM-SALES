<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans') && ! Schema::hasColumn('plans', 'monthly_package_limit')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->unsignedInteger('monthly_package_limit')->nullable()->after('monthly_sms_limit');
            });

            DB::table('plans')->where('slug', 'basic')->update(['monthly_package_limit' => 1]);
            DB::table('plans')->where('slug', 'pro')->update(['monthly_package_limit' => 7]);
            DB::table('plans')->where('slug', 'business')->update(['monthly_package_limit' => null]);
        }

        if (! Schema::hasTable('travel_packages')) {
            Schema::create('travel_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->string('destination')->nullable();
                $table->string('image_path')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->unsignedSmallInteger('nights')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->string('currency', 8)->default('ILS');
                $table->string('price_note', 160)->nullable();
                $table->string('supplier_name', 160)->nullable();
                $table->decimal('supplier_cost', 10, 2)->default(0);
                $table->text('description')->nullable();
                $table->json('includes')->nullable();
                $table->json('hotels')->nullable();
                $table->json('flights')->nullable();
                $table->string('public_token', 64)->unique();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('views_count')->default(0);
                $table->timestamps();

                $table->index(['tenant_id', 'created_at']);
                $table->index(['tenant_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('package_leads')) {
            Schema::create('package_leads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('travel_package_id')->constrained('travel_packages')->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('trip_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('phone', 64);
                $table->string('email')->nullable();
                $table->unsignedSmallInteger('passengers_count')->default(2);
                $table->text('notes')->nullable();
                $table->string('status', 32)->default('new');
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['travel_package_id', 'created_at']);
            });
        }

        if (Schema::hasTable('trips') && ! Schema::hasColumn('trips', 'travel_package_id')) {
            Schema::table('trips', function (Blueprint $table) {
                $table->foreignId('travel_package_id')->nullable()->after('customer_id')->constrained('travel_packages')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('trips') && Schema::hasColumn('trips', 'travel_package_id')) {
            Schema::table('trips', function (Blueprint $table) {
                $table->dropConstrainedForeignId('travel_package_id');
            });
        }

        Schema::dropIfExists('package_leads');
        Schema::dropIfExists('travel_packages');

        if (Schema::hasTable('plans') && Schema::hasColumn('plans', 'monthly_package_limit')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('monthly_package_limit');
            });
        }
    }
};

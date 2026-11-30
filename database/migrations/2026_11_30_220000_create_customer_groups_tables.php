<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_groups')) {
            Schema::create('customer_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('color', 24)->default('primary');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'name']);
            });
        }

        if (! Schema::hasTable('customer_customer_group')) {
            Schema::create('customer_customer_group', function (Blueprint $table) {
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('customer_group_id')->constrained('customer_groups')->cascadeOnDelete();

                $table->primary(['customer_id', 'customer_group_id']);
                $table->index('customer_group_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_customer_group');
        Schema::dropIfExists('customer_groups');
    }
};

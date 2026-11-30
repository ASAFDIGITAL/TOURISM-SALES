<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('agency_reviews')) {
            Schema::create('agency_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('author_name', 120);
                $table->string('agency_name', 160)->nullable();
                $table->string('city', 100)->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('review_text');
                $table->string('language', 5)->default('he');
                $table->boolean('is_approved')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['is_approved', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_reviews');
    }
};

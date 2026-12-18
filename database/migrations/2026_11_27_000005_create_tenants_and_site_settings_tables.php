<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenants')) {
            Schema::create('tenants', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('owner_name');
                $table->string('email')->unique();
                $table->string('phone', 50)->nullable();
                $table->enum('shop_mode', ['single', 'multiple'])->default('single');
                $table->unsignedInteger('branch_limit')->nullable(); // 1, N, or null = unlimited
                $table->enum('status', ['active', 'suspended'])->default('active');
                $table->enum('subscription_type', ['lifetime', 'expiring'])->default('lifetime');
                $table->date('subscription_ends_at')->nullable();
                $table->unsignedTinyInteger('grace_days')->default(7);
                $table->json('features')->nullable();
                $table->timestamps();

                $table->index(['status', 'slug']);
            });
        }

        if (!Schema::hasTable('site_settings')) {
            Schema::create('site_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('key', 120);
                $table->longText('value')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'key']);
            });
        }

        Schema::table('branches', function (Blueprint $table) {
            if (!Schema::hasColumn('branches', 'tenant_id')) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'tenant_id')) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'current_branch_id')) {
                $table->foreignId('current_branch_id')->nullable()->after('branch_id')->constrained('branches')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'current_branch_id')) {
                $table->dropConstrainedForeignId('current_branch_id');
            }
            if (Schema::hasColumn('users', 'tenant_id')) {
                $table->dropConstrainedForeignId('tenant_id');
            }
        });

        Schema::table('branches', function (Blueprint $table) {
            if (Schema::hasColumn('branches', 'tenant_id')) {
                $table->dropConstrainedForeignId('tenant_id');
            }
        });

        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('tenants');
    }
};

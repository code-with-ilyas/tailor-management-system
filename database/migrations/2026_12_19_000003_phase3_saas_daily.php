<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans') && !Schema::hasColumn('plans', 'billing_days')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->unsignedInteger('billing_days')->default(30);
            });
        }

        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (!Schema::hasColumn('tenants', 'approval_status')) {
                    $table->string('approval_status', 30)->default('approved')->index();
                }
                if (!Schema::hasColumn('tenants', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
                if (!Schema::hasColumn('tenants', 'trial_ends_at')) {
                    $table->date('trial_ends_at')->nullable();
                }
                if (!Schema::hasColumn('tenants', 'current_period_started_at')) {
                    $table->date('current_period_started_at')->nullable();
                }
                if (!Schema::hasColumn('tenants', 'subscription_status')) {
                    $table->string('subscription_status', 30)->default('active')->index();
                }
            });

            DB::table('tenants')->whereNull('approved_at')->update([
                'approved_at' => DB::raw('created_at'),
            ]);

            foreach (DB::table('tenants')->get() as $tenant) {
                $state = 'active';
                if (($tenant->status ?? null) === 'suspended') {
                    $state = 'suspended';
                } elseif (($tenant->subscription_type ?? null) !== 'lifetime' && !empty($tenant->subscription_ends_at)) {
                    $ends = \Carbon\Carbon::parse($tenant->subscription_ends_at)->startOfDay();
                    $graceEnds = $ends->copy()->addDays((int) ($tenant->grace_days ?? 7));
                    if (now()->startOfDay()->greaterThan($graceEnds)) {
                        $state = 'suspended';
                    } elseif (now()->startOfDay()->greaterThan($ends)) {
                        $state = 'past_due';
                    }
                }

                DB::table('tenants')->where('id', $tenant->id)->update([
                    'approval_status' => 'approved',
                    'subscription_status' => $state,
                ]);
            }
        }

        if (!Schema::hasTable('subscription_payments')) {
            Schema::create('subscription_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('payment_method', 30)->default('bank');
                $table->date('paid_at');
                $table->date('period_started_at')->nullable();
                $table->date('period_ends_at')->nullable();
                $table->string('reference')->nullable();
                $table->string('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'paid_at']);
            });
        }

        if (!Schema::hasTable('newsletter_subscribers')) {
            Schema::create('newsletter_subscribers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('email');
                $table->string('source', 50)->default('storefront');
                $table->timestamp('subscribed_at')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'email']);
                $table->index(['tenant_id', 'subscribed_at']);
            });
        }

        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'delivery_fee')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('delivery_fee', 12, 2)->default(0);
            });
        }

        if (Schema::hasTable('staff_payouts')) {
            Schema::table('staff_payouts', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_payouts', 'status')) {
                    $table->string('status', 20)->default('paid')->index();
                }
                if (!Schema::hasColumn('staff_payouts', 'order_id')) {
                    $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                }
                if (!Schema::hasColumn('staff_payouts', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->nullable();
                }
                if (!Schema::hasColumn('staff_payouts', 'commission_base')) {
                    $table->decimal('commission_base', 12, 2)->nullable();
                }
                if (!Schema::hasColumn('staff_payouts', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable();
                }
            });

            DB::table('staff_payouts')->whereNull('paid_at')->update([
                'paid_at' => DB::raw('payout_date'),
                'status' => 'paid',
            ]);

            try {
                Schema::table('staff_payouts', function (Blueprint $table) {
                    $table->unique(['order_id', 'user_id', 'payout_type'], 'staff_payouts_order_user_type_unique');
                });
            } catch (\Throwable) {
                // Existing duplicate manual rows can block the index on legacy data;
                // CommissionService also guards with firstOrCreate.
            }
        }

        if (Schema::hasTable('cash_closings')) {
            // Backfill a branch for legacy rows, then keep only the newest
            // closing for each tenant/branch/day before adding the unique key.
            $closings = DB::table('cash_closings')->orderBy('id')->get();
            foreach ($closings as $closing) {
                $branchId = $closing->branch_id;
                if (!$branchId && !empty($closing->closed_by)) {
                    $branchId = DB::table('users')->where('id', $closing->closed_by)->value('branch_id')
                        ?: DB::table('users')->where('id', $closing->closed_by)->value('current_branch_id');
                }
                if (!$branchId && !empty($closing->tenant_id)) {
                    $branchId = DB::table('branches')->where('tenant_id', $closing->tenant_id)
                        ->orderByDesc('is_main')->orderBy('id')->value('id');
                }
                if ($branchId && $branchId !== $closing->branch_id) {
                    DB::table('cash_closings')->where('id', $closing->id)->update(['branch_id' => $branchId]);
                }
            }

            $seen = [];
            foreach (DB::table('cash_closings')->orderByDesc('id')->get() as $closing) {
                $key = ($closing->tenant_id ?? 'null') . '|' . ($closing->branch_id ?? 'null') . '|' . $closing->closing_date;
                if (isset($seen[$key])) {
                    DB::table('cash_closings')->where('id', $closing->id)->delete();
                } else {
                    $seen[$key] = true;
                }
            }

            try {
                Schema::table('cash_closings', function (Blueprint $table) {
                    $table->unique(['tenant_id', 'branch_id', 'closing_date'], 'cash_closings_tenant_branch_date_unique');
                });
            } catch (\Throwable) {
                // Application validation still guards duplicates if a legacy
                // database cannot accept the index immediately.
            }
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'tenant_id') && Schema::hasColumn('customers', 'email')) {
            // A customer email is an account identity inside one shop, not
            // across the whole platform: the same person may register at
            // two different tailor shops with the same email.
            try {
                Schema::table('customers', function (Blueprint $table) {
                    $table->dropUnique(['email']);
                });
            } catch (\Throwable) {
            }

            try {
                Schema::table('customers', function (Blueprint $table) {
                    $table->unique(['tenant_id', 'email'], 'customers_tenant_email_unique');
                });
            } catch (\Throwable) {
            }
        }

        if (Schema::hasTable('designs')) {
            // Design slugs only need to be unique inside a shop. The old
            // global unique index made two tenants unable to use the same
            // starter design names.
            try {
                Schema::table('designs', function (Blueprint $table) {
                    $table->dropUnique(['slug']);
                });
            } catch (\Throwable) {
            }

            try {
                Schema::table('designs', function (Blueprint $table) {
                    $table->unique(['tenant_id', 'slug'], 'designs_tenant_slug_unique');
                });
            } catch (\Throwable) {
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customers')) {
            try {
                Schema::table('customers', function (Blueprint $table) {
                    $table->dropUnique('customers_tenant_email_unique');
                });
            } catch (\Throwable) {
            }

            try {
                Schema::table('customers', function (Blueprint $table) {
                    $table->unique('email');
                });
            } catch (\Throwable) {
                // Cross-tenant duplicate emails created under Phase 3 cannot
                // be represented by the old global index.
            }
        }

        if (Schema::hasTable('designs')) {
            try {
                Schema::table('designs', function (Blueprint $table) {
                    $table->dropUnique('designs_tenant_slug_unique');
                });
            } catch (\Throwable) {
            }
        }

        if (Schema::hasTable('cash_closings')) {
            try {
                Schema::table('cash_closings', function (Blueprint $table) {
                    $table->dropUnique('cash_closings_tenant_branch_date_unique');
                });
            } catch (\Throwable) {
            }
        }

        if (Schema::hasTable('staff_payouts')) {
            try {
                Schema::table('staff_payouts', function (Blueprint $table) {
                    $table->dropUnique('staff_payouts_order_user_type_unique');
                });
            } catch (\Throwable) {
            }

            Schema::table('staff_payouts', function (Blueprint $table) {
                if (Schema::hasColumn('staff_payouts', 'order_id')) {
                    $table->dropConstrainedForeignId('order_id');
                }
                $columns = array_values(array_filter(
                    ['status', 'commission_rate', 'commission_base', 'paid_at'],
                    fn ($column) => Schema::hasColumn('staff_payouts', $column)
                ));
                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'delivery_fee')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('delivery_fee');
            });
        }

        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('subscription_payments');

        if (Schema::hasTable('tenants')) {
            $columns = array_values(array_filter(
                ['approval_status', 'approved_at', 'trial_ends_at', 'current_period_started_at', 'subscription_status'],
                fn ($column) => Schema::hasColumn('tenants', $column)
            ));
            if ($columns) {
                Schema::table('tenants', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('plans') && Schema::hasColumn('plans', 'billing_days')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('billing_days');
            });
        }
    }
};

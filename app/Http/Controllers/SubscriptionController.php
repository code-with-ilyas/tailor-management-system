<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\SiteSetting;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tenant = $user->tenant?->load(['plan', 'subscriptionPayments.plan', 'subscriptionPayments.recorder']);

        if (!$tenant) {
            return redirect()->route('dashboard')->with('error', 'No shop subscription is linked to this account.');
        }

        $tenant->syncSubscriptionStatus();
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;
        $state = $tenant->lifecycleState();
        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        $usage = array_merge($tenant->usageSummary(), [
            'staff' => $tenant->users()->count(),
            'staff_limit' => $plan?->user_limit,
            'orders_limit' => $plan?->monthly_order_limit,
            'customers' => \App\Models\Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count(),
            'designs' => \App\Models\Design::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count(),
        ]);
        $payments = $tenant->subscriptionPayments()->with('plan')->latest('paid_at')->paginate(10);
        $platformWhatsApp = SiteSetting::getValue('platform_whatsapp_number', '', null)
            ?: SiteSetting::getValue('footer_email', '', null);

        $upgradeMessage = "Assalam-o-Alaikum, I want to upgrade my Bespoke Tailor shop {$tenant->name} ({$tenant->slug}). Current plan: " . ($tenant->plan?->name ?: 'Starter') . '. Please share upgrade details.';
        $upgradeWhatsAppUrl = NotificationService::whatsappLink(
            is_string($platformWhatsApp) ? $platformWhatsApp : null,
            $upgradeMessage
        );

        return view('subscription.index', compact('tenant', 'plan', 'state', 'plans', 'usage', 'payments', 'upgradeWhatsAppUrl', 'platformWhatsApp'));
    }

    public function locked(Request $request)
    {
        $tenant = $request->user()?->tenant;

        if (!$tenant || !$tenant->isLocked()) {
            return redirect()->route('dashboard');
        }

        $tenant->loadMissing('plan');
        $state = $tenant->lifecycleState();
        $platformWhatsApp = SiteSetting::getValue('platform_whatsapp_number', '', null);
        $message = $tenant->isPendingApproval()
            ? "Assalam-o-Alaikum, my shop {$tenant->name} ({$tenant->slug}) is waiting for approval. Please approve my trial."
            : "Assalam-o-Alaikum, my shop {$tenant->name} ({$tenant->slug}) is suspended. I want to renew my subscription.";
        $upgradeWhatsAppUrl = NotificationService::whatsappLink(is_string($platformWhatsApp) ? $platformWhatsApp : null, $message);

        return view('subscription.locked', compact('tenant', 'state', 'upgradeWhatsAppUrl', 'platformWhatsApp'));
    }
}

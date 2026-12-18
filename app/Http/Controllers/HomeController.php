<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Services\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $activeBranch = BranchContext::active();
        $branches = BranchContext::allActive();

        $designQuery = Design::where('is_active', true)
            ->when($activeBranch, function ($q) use ($activeBranch) {
                $q->where(function ($sub) use ($activeBranch) {
                    $sub->where('branch_id', $activeBranch->id)
                        ->orWhereNull('branch_id');
                });
            });

        $featuredDesigns = (clone $designQuery)
            ->orderBy('display_order')
            ->latest('id')
            ->take(8)
            ->get();

        // Dynamic categories from database
        $categories = (clone $designQuery)
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->take(4)
            ->get();

        // Real database statistics
        $stats = [
            'branches' => $branches->count(),
            'designs' => (clone $designQuery)->count(),
            'customers' => Customer::when($activeBranch, fn ($q) => $q->where(fn ($s) => $s->where('branch_id', $activeBranch->id)->orWhereNull('branch_id')))->count(),
            'orders' => Order::when($activeBranch, fn ($q) => $q->where(fn ($s) => $s->where('branch_id', $activeBranch->id)->orWhereNull('branch_id')))->count(),
        ];

        $settings = [
            'hero_badge' => BranchContext::setting('hero_badge', 'Bespoke Tailoring & Stitching Studio'),
            'hero_title' => BranchContext::setting('hero_title', 'Tailored to Perfection, Crafted for You'),
            'hero_subtitle' => BranchContext::setting('hero_subtitle', 'Experience luxury custom tailoring, master cutting, and real-time order tracking across all our branches.'),
            'hero_cta_text' => BranchContext::setting('hero_cta_text', 'Explore Designs'),
            'hero_secondary_cta_text' => BranchContext::setting('hero_secondary_cta_text', 'Track Your Order'),
            'featured_section_title' => BranchContext::setting('featured_section_title', 'Signature Collections'),
            'featured_section_subtitle' => BranchContext::setting('featured_section_subtitle', 'Handcrafted designs tailored to your exact measurements and personal style.'),
            'services_section_title' => BranchContext::setting('services_section_title', 'Why Choose Our Atelier'),
            'services_items' => BranchContext::setting('services_items', []),
            'branches_section_title' => BranchContext::setting('branches_section_title', 'Our Shop Locations'),
            'branches_section_subtitle' => BranchContext::setting('branches_section_subtitle', 'Visit any of our branches or switch shop to view local catalog & contact details.'),
        ];

        return view('home', compact(
            'activeBranch',
            'branches',
            'featuredDesigns',
            'categories',
            'stats',
            'settings'
        ));
    }

    public function switchBranch(Branch $branch)
    {
        if (!$branch->is_active) {
            return back()->with('error', 'Selected shop branch is currently inactive.');
        }

        BranchContext::setActive($branch);

        return back()->with('success', 'Switched active shop to ' . $branch->name);
    }
}

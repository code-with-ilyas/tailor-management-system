<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\StaffAttendance;
use App\Models\StaffPayout;
use App\Models\User;
use App\Services\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StaffManagementController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $roles = [
            User::ROLE_MANAGER,
            User::ROLE_RECEPTIONIST,
            User::ROLE_CUTTING_MASTER,
            User::ROLE_TAILOR,
            User::ROLE_ACCOUNTANT,
            User::ROLE_CASHIER,
        ];

        $query = User::whereIn('role', $roles);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $query->when($request->filled('role'), fn ($q) => $q->where('role', $request->role));

        $staff = $query->orderBy('name')->paginate(5)->withQueryString();

        // Batch the per-member aggregates: 3 grouped queries for the
        // whole page instead of 3 queries per staff member.
        $staffIds = $staff->pluck('id')->all();
        $suitsByStaff = [];
        $paidByStaff = [];
        $pendingByStaff = [];
        if ($staffIds !== []) {
            Order::where(function ($q) use ($staffIds) {
                $q->whereIn('tailor_id', $staffIds)->orWhereIn('cutting_master_id', $staffIds);
            })->whereIn('status', [Order::STATUS_READY, Order::STATUS_DELIVERED])
                ->get(['tailor_id', 'cutting_master_id'])
                ->each(function ($order) use (&$suitsByStaff) {
                    foreach (array_unique(array_filter([$order->tailor_id, $order->cutting_master_id])) as $staffId) {
                        $suitsByStaff[$staffId] = ($suitsByStaff[$staffId] ?? 0) + 1;
                    }
                });

            StaffPayout::whereIn('user_id', $staffIds)
                ->selectRaw('user_id, status, SUM(amount) as total')
                ->groupBy('user_id', 'status')
                ->get()
                ->each(function ($row) use (&$paidByStaff, &$pendingByStaff) {
                    if ($row->status === StaffPayout::STATUS_PAID) {
                        $paidByStaff[$row->user_id] = $row->total;
                    } elseif ($row->status === StaffPayout::STATUS_PENDING) {
                        $pendingByStaff[$row->user_id] = $row->total;
                    }
                });
        }

        $staff->through(function (User $member) use ($suitsByStaff, $paidByStaff, $pendingByStaff) {
            $member->completed_suits = $suitsByStaff[$member->id] ?? 0;
            $member->total_paid_out = $paidByStaff[$member->id] ?? 0;
            $member->pending_commission = $pendingByStaff[$member->id] ?? 0;

            return $member;
        });

        $todayAttendances = StaffAttendance::whereDate('attendance_date', $today)
            ->get()
            ->keyBy('user_id');

        $recentPayouts = StaffPayout::with(['user', 'order'])->latest()->paginate(5, ['*'], 'recent_page')->withQueryString();
        $pendingQuery = StaffPayout::with(['user', 'order'])->where('status', StaffPayout::STATUS_PENDING)->latest();
        $pendingTotal = (clone $pendingQuery)->sum('amount');
        $pendingPayouts = $pendingQuery->paginate(5, ['*'], 'pending_page')->withQueryString();
        $allStaff = User::whereIn('role', $roles)->orderBy('name')->get();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('staff._results', compact('staff', 'todayAttendances', 'today'));
        }

        return view('staff.index', compact('staff', 'allStaff', 'todayAttendances', 'recentPayouts', 'pendingPayouts', 'pendingTotal', 'today'));
    }

    public function markAttendance(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'status' => 'required|in:present,absent,late,half_day',
            'action_type' => 'nullable|in:check_in,check_out',
        ]);

        $today = Carbon::today()->toDateString();
        $attendance = StaffAttendance::firstOrNew([
            'user_id' => $validated['user_id'],
            'attendance_date' => $today,
        ]);

        $attendance->branch_id = BranchContext::active()?->id;
        $attendance->status = $validated['status'];

        if (($validated['action_type'] ?? null) === 'check_in' && !$attendance->check_in) {
            $attendance->check_in = now()->format('H:i:s');
        }
        if (($validated['action_type'] ?? null) === 'check_out') {
            $attendance->check_out = now()->format('H:i:s');
        }

        $attendance->save();

        return back()->with('success', 'Attendance updated.');
    }

    public function storePayout(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'payout_type' => 'required|in:salary,commission,advance',
            'suits_completed' => 'nullable|integer|min:0',
            'amount' => 'required|numeric|min:1',
            'payout_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        User::findOrFail($validated['user_id']); // tenant-scoped staff only
        $validated['branch_id'] = BranchContext::active()?->id;
        $validated['suits_completed'] = $validated['suits_completed'] ?? 0;
        $validated['status'] = StaffPayout::STATUS_PAID;
        $validated['paid_at'] = now();
        $validated['created_by'] = auth()->id();

        StaffPayout::create($validated);

        return back()->with('success', 'Staff payout recorded successfully.');
    }

    public function payouts(Request $request)
    {
        $staff = User::whereIn('role', [
            User::ROLE_MANAGER, User::ROLE_RECEPTIONIST, User::ROLE_CUTTING_MASTER,
            User::ROLE_TAILOR, User::ROLE_ACCOUNTANT, User::ROLE_CASHIER,
        ])->orderBy('name')->get();

        $query = StaffPayout::with(['user', 'order']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('payout_type', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                  ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            });
        }

        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

        $payouts = $query->latest('payout_date')->paginate(5)->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('staff._payout_results', compact('payouts', 'staff'));
        }

        return view('staff.payouts', compact('staff', 'payouts'));
    }

    public function updateCommission(Request $request, User $user)
    {
        $validated = $request->validate([
            'commission_rate' => 'required|numeric|min:0|max:100',
        ]);

        $user->update(['commission_rate' => $validated['commission_rate']]);

        return back()->with('success', "Commission rate for {$user->name} updated to {$validated['commission_rate']}%.");
    }

    public function markPayoutPaid(StaffPayout $payout)
    {
        if ($payout->status === StaffPayout::STATUS_PAID) {
            return back()->with('success', 'This payout is already marked paid.');
        }

        $payout->update([
            'status' => StaffPayout::STATUS_PAID,
            'paid_at' => now(),
            'payout_date' => now()->toDateString(),
        ]);

        return back()->with('success', 'Payout marked paid.');
    }

    public function payoutSlip(StaffPayout $payout)
    {
        $payout->load(['user', 'order.customer', 'branch', 'creator']);

        return view('staff.payout-slip', compact('payout'));
    }

    /**
     * Delete a payout recorded by mistake. Paid payouts are money history
     * and can never be deleted — only pending ones, by admin/accountant
     * (route middleware enforces the role).
     */
    public function destroyPayout(StaffPayout $payout)
    {
        if ($payout->status === StaffPayout::STATUS_PAID) {
            return back()->with('error', 'Paid payouts cannot be deleted. They are part of the payment history.');
        }

        $label = \App\Support\Money::format($payout->amount) . ' for ' . ($payout->user?->name ?? 'staff');
        $payout->delete();

        \App\Models\ActivityLog::record('delete', 'staff', "Deleted pending payout {$label}.");

        return back()->with('success', 'Pending payout deleted.');
    }
}

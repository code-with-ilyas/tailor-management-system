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
    public function index()
    {
        User::findOrFail($validated['user_id']); // tenant-scoped staff only

        $today = Carbon::today()->toDateString();

        $staff = User::whereIn('role', [
            User::ROLE_MANAGER,
            User::ROLE_RECEPTIONIST,
            User::ROLE_CUTTING_MASTER,
            User::ROLE_TAILOR,
            User::ROLE_ACCOUNTANT,
            User::ROLE_CASHIER,
        ])->orderBy('name')->paginate(15)->through(function (User $member) {
            $member->completed_suits = Order::where(function ($q) use ($member) {
                $q->where('tailor_id', $member->id)->orWhere('cutting_master_id', $member->id);
            })->whereIn('status', [Order::STATUS_READY, Order::STATUS_DELIVERED])->count();

            $member->total_paid_out = StaffPayout::where('user_id', $member->id)->sum('amount');

            return $member;
        });

        $todayAttendances = StaffAttendance::whereDate('attendance_date', $today)
            ->get()
            ->keyBy('user_id');

        $recentPayouts = StaffPayout::with('user')->latest()->take(15)->get();

        return view('staff.index', compact('staff', 'todayAttendances', 'recentPayouts', 'today'));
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
        $validated['created_by'] = auth()->id();

        StaffPayout::create($validated);

        return back()->with('success', 'Staff payout recorded successfully.');
    }

    public function payouts()
    {
        $staff = User::whereIn('role', [
            User::ROLE_MANAGER, User::ROLE_RECEPTIONIST, User::ROLE_CUTTING_MASTER,
            User::ROLE_TAILOR, User::ROLE_ACCOUNTANT, User::ROLE_CASHIER,
        ])->orderBy('name')->get();
        $payouts = StaffPayout::with('user')->latest('payout_date')->paginate(15);

        return view('staff.payouts', compact('staff', 'payouts'));
    }
}

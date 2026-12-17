<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Inventory;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $now = now();

        $currentBudget = Budget::where('user_id', $user->id)
            ->where('month', $now->month)
            ->where('year', $now->year)
            ->first();

        $data = [
            'currentBudget' => $currentBudget,
            'totalSpent' => $currentBudget?->total_spent ?? 0,
            'remainingBudget' => $currentBudget?->remaining_budget ?? 0,
            'pendingTasks' => Task::where('user_id', $user->id)->pending()->count(),
            'todaySchedules' => Schedule::where('user_id', $user->id)
                ->whereDate('start_time', today())
                ->orderBy('start_time')
                ->get(),
            'lowStockItems' => Inventory::where('user_id', $user->id)
                ->whereColumn('quantity', '<=', 'minimum_stock')
                ->with('ingredient')
                ->get(),
            'upcomingReminders' => Reminder::where('user_id', $user->id)
                ->where('is_completed', false)
                ->where('reminder_time', '>=', now())
                ->orderBy('reminder_time')
                ->limit(5)
                ->get(),
        ];

        return view('dashboard', $data);
    }
}

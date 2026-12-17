<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BudgetController extends Controller
{
    public function index()
    {
        $budgets = Budget::where('user_id', Auth::id())
            ->with('expenses')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return view('budgets.index', compact('budgets'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2020',
            'total_budget' => 'required|numeric|min:0',
            'saving_target' => 'nullable|numeric|min:0',
        ]);

        $validated['user_id'] = Auth::id();

        Budget::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'month' => $validated['month'],
                'year' => $validated['year'],
            ],
            $validated
        );

        return redirect()->route('budgets.index')
            ->with('success', 'Budget berhasil disimpan.');
    }

    public function destroy(Budget $budget)
    {
        abort_if($budget->user_id !== Auth::id(), 403);
        $budget->delete();

        return redirect()->route('budgets.index')
            ->with('success', 'Budget berhasil dihapus.');
    }
}

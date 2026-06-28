<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    /**
     * Display the user's dashboard (expenses list + filters + reports).
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Filter parameters for Expense Listing
        $search = $request->input('search');
        $categoryFilter = $request->input('category');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // Build the base query for the user's expenses
        $expensesQuery = Expense::where('user_id', $user->id);

        if ($search) {
            $expensesQuery->where('description', 'like', '%' . $search . '%');
        }

        if ($categoryFilter && in_array($categoryFilter, Expense::CATEGORIES)) {
            $expensesQuery->where('category', $categoryFilter);
        }

        if ($fromDate) {
            $expensesQuery->whereDate('date', '>=', $fromDate);
        }

        if ($toDate) {
            $expensesQuery->whereDate('date', '<=', $toDate);
        }

        // Paginate the results (10 per page) and keep query strings
        $expenses = $expensesQuery->orderBy('date', 'desc')
                                  ->orderBy('created_at', 'desc')
                                  ->paginate(10)
                                  ->withQueryString();

        // 2. Reporting calculations
        // Selected month for reporting (default to current month: YYYY-MM)
        $selectedMonth = $request->input('report_month', Carbon::now()->format('Y-m'));
        try {
            $carbonMonth = Carbon::createFromFormat('Y-m', $selectedMonth);
        } catch (\Exception $e) {
            $selectedMonth = Carbon::now()->format('Y-m');
            $carbonMonth = Carbon::createFromFormat('Y-m', $selectedMonth);
        }

        $yearNum = $carbonMonth->year;
        $monthNum = $carbonMonth->month;

        // Total expenses in the selected month
        $totalMonthExpenses = Expense::where('user_id', $user->id)
            ->whereYear('date', $yearNum)
            ->whereMonth('date', $monthNum)
            ->sum('amount');

        // Calculate Average Daily Expense for selected month
        $isCurrentMonth = $carbonMonth->isCurrentMonth();
        $daysInMonth = $carbonMonth->daysInMonth;
        if ($isCurrentMonth) {
            // Divide by current day of month so average is accurate up to today
            $daysToDivide = min(Carbon::now()->day, $daysInMonth);
        } else {
            $daysToDivide = $daysInMonth;
        }
        $daysToDivide = max(1, $daysToDivide); // Avoid division by zero
        $averageDailyExpenses = $totalMonthExpenses / $daysToDivide;

        // Total monthly expenses grouped by category
        $monthlyCategoryBreakdown = Expense::where('user_id', $user->id)
            ->whereYear('date', $yearNum)
            ->whereMonth('date', $monthNum)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        // Total expenses per category for the specific user (overall)
        $overallCategoryBreakdown = Expense::where('user_id', $user->id)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        // Overall User Total Expenses
        $overallTotalExpenses = Expense::where('user_id', $user->id)->sum('amount');

        // Format predefined categories list for view
        $predefinedCategories = Expense::CATEGORIES;

        return view('dashboard', compact(
            'expenses',
            'predefinedCategories',
            'selectedMonth',
            'totalMonthExpenses',
            'averageDailyExpenses',
            'monthlyCategoryBreakdown',
            'overallCategoryBreakdown',
            'overallTotalExpenses',
            'search',
            'categoryFilter',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Store a newly created expense in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|string|in:' . implode(',', Expense::CATEGORIES),
            'date' => 'required|date',
            'description' => 'nullable|string|max:1000',
        ]);

        Expense::create([
            'user_id' => Auth::id(),
            'amount' => $request->amount,
            'category' => $request->category,
            'date' => $request->date,
            'description' => $request->description,
        ]);

        return redirect()->route('dashboard')->with('success', 'Expense added successfully.');
    }

    /**
     * Update the specified expense in storage.
     */
    public function update(Request $request, Expense $expense)
    {
        // Check authorization (ensure expense belongs to the current user)
        abort_if($expense->user_id !== Auth::id(), 403, 'Unauthorized action.');

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|string|in:' . implode(',', Expense::CATEGORIES),
            'date' => 'required|date',
            'description' => 'nullable|string|max:1000',
        ]);

        $expense->update([
            'amount' => $request->amount,
            'category' => $request->category,
            'date' => $request->date,
            'description' => $request->description,
        ]);

        return redirect()->route('dashboard')->with('success', 'Expense updated successfully.');
    }

    /**
     * Remove the specified expense from storage.
     */
    public function destroy(Expense $expense)
    {
        // Check authorization
        abort_if($expense->user_id !== Auth::id(), 403, 'Unauthorized action.');

        $expense->delete();

        return redirect()->route('dashboard')->with('success', 'Expense deleted successfully.');
    }

    /**
     * Update the user's currency preference.
     */
    public function updateCurrency(Request $request)
    {
        $request->validate([
            'currency' => 'required|string|in:USD,INR',
        ]);

        $user = Auth::user();
        $user->update(['currency' => $request->currency]);

        return back()->with('success', 'Currency preference updated to ' . $request->currency . '.');
    }
}

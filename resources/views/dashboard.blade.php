@extends('layouts.app')

@section('title', 'Dashboard - Daily Expense Tracker')

@section('content')
<div class="dashboard-wrapper">
    <!-- Navbar -->
    <header class="navbar">
        <div class="navbar-brand">
            <i class="fa-solid fa-wallet"></i>
            <span>Daily Expense Tracker</span>
        </div>
        <div class="navbar-user">
            <!-- Currency Switcher -->
            <form action="{{ route('user.currency.update') }}" method="POST" class="currency-form">
                @csrf
                <label for="currency-select" class="currency-label"><i class="fa-solid fa-coins"></i> Currency:</label>
                <select name="currency" id="currency-select" onchange="this.form.submit()" class="currency-select">
                    <option value="USD" {{ Auth::user()->currency === 'USD' ? 'selected' : '' }}>USD ($)</option>
                    <option value="INR" {{ Auth::user()->currency === 'INR' ? 'selected' : '' }}>INR (₹)</option>
                </select>
            </form>

            <span class="user-name"><i class="fa-solid fa-user-circle"></i> {{ Auth::user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST" class="logout-form">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                </button>
            </form>
        </div>
    </header>

    <div class="dashboard-content">
        <!-- Sidebar or Metrics Panel -->
        <div class="metrics-grid">
            <!-- Card 1: Selected Month Total -->
            <div class="metric-card card-primary">
                <div class="metric-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div class="metric-details">
                    <h3>Month Total ({{ Carbon\Carbon::parse($selectedMonth)->format('M Y') }})</h3>
                    <p class="metric-val">{{ Auth::user()->currency_symbol }}{{ number_format($totalMonthExpenses, 2) }}</p>
                </div>
            </div>

            <!-- Card 2: Selected Month Daily Average -->
            <div class="metric-card card-success">
                <div class="metric-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div class="metric-details">
                    <h3>Daily Average ({{ Carbon\Carbon::parse($selectedMonth)->format('M Y') }})</h3>
                    <p class="metric-val">{{ Auth::user()->currency_symbol }}{{ number_format($averageDailyExpenses, 2) }}</p>
                </div>
            </div>

            <!-- Card 3: Overall Total -->
            <div class="metric-card card-purple">
                <div class="metric-icon">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
                <div class="metric-details">
                    <h3>Overall Total</h3>
                    <p class="metric-val">{{ Auth::user()->currency_symbol }}{{ number_format($overallTotalExpenses, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Main Layout: Left Column = Expenses List & Filters, Right Column = Reports & Analytics -->
        <div class="main-workspace">
            <div class="workspace-left">
                <!-- Filters & Search -->
                <div class="card filter-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-sliders"></i> Filter Expenses</h2>
                        <button onclick="openModal('addExpenseModal')" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-plus"></i> Add Expense
                        </button>
                    </div>
                    <form method="GET" action="{{ route('dashboard') }}" class="filter-form">
                        <!-- Keep report month active in query -->
                        <input type="hidden" name="report_month" value="{{ $selectedMonth }}">
                        
                        <div class="filter-row">
                            <div class="form-group">
                                <label for="search">Description</label>
                                <input type="text" name="search" id="search" value="{{ $search }}" placeholder="Search description...">
                            </div>
                            <div class="form-group">
                                <label for="category">Category</label>
                                <select name="category" id="category">
                                    <option value="">All Categories</option>
                                    @foreach($predefinedCategories as $cat)
                                        <option value="{{ $cat }}" {{ $categoryFilter === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="from_date">From Date</label>
                                <input type="date" name="from_date" id="from_date" value="{{ $fromDate }}">
                            </div>
                            <div class="form-group">
                                <label for="to_date">To Date</label>
                                <input type="date" name="to_date" id="to_date" value="{{ $toDate }}">
                            </div>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-secondary">
                                <i class="fa-solid fa-filter"></i> Apply Filters
                            </button>
                            <a href="{{ route('dashboard', ['report_month' => $selectedMonth]) }}" class="btn btn-outline">
                                <i class="fa-solid fa-rotate-left"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Expenses List -->
                <div class="card list-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-list-ul"></i> Expenses History</h2>
                    </div>
                    
                    @if($expenses->isEmpty())
                        <div class="empty-state">
                            <div class="empty-icon"><i class="fa-solid fa-receipt"></i></div>
                            <p>No expenses found. Try updating your filters or add a new expense!</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Category</th>
                                        <th>Description</th>
                                        <th class="text-right">Amount</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($expenses as $exp)
                                        <tr>
                                            <td class="whitespace-nowrap">{{ $exp->date->format('M d, Y') }}</td>
                                            <td>
                                                <span class="category-badge cat-{{ strtolower($exp->category) }}">
                                                    {{ $exp->category }}
                                                </span>
                                            </td>
                                            <td class="desc-cell" title="{{ $exp->description }}">{{ $exp->description ?: '-' }}</td>
                                            <td class="text-right amount-cell">{{ Auth::user()->currency_symbol }}{{ number_format($exp->amount, 2) }}</td>
                                            <td class="text-center actions-cell">
                                                <div class="action-buttons">
                                                    <button onclick="openEditModal({{ json_encode($exp) }})" class="btn-action btn-edit" title="Edit">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                    <form action="{{ route('expenses.destroy', $exp->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this expense?')" class="inline-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-action btn-delete" title="Delete">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="pagination-wrapper">
                            {{ $expenses->links('vendor.pagination.custom') }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Column: Reports & Analytics -->
            <div class="workspace-right">
                <!-- Month Picker Card -->
                <div class="card month-picker-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-calendar"></i> Select Report Month</h2>
                    </div>
                    <form method="GET" action="{{ route('dashboard') }}" class="month-form">
                        <!-- Keep search filters active in query if desired -->
                        @if($search)<input type="hidden" name="search" value="{{ $search }}">@endif
                        @if($categoryFilter)<input type="hidden" name="category" value="{{ $categoryFilter }}">@endif
                        @if($fromDate)<input type="hidden" name="from_date" value="{{ $fromDate }}">@endif
                        @if($toDate)<input type="hidden" name="to_date" value="{{ $toDate }}">@endif

                        <div class="month-selector-row">
                            <input type="month" name="report_month" id="report_month" value="{{ $selectedMonth }}">
                            <button type="submit" class="btn btn-secondary">
                                <i class="fa-solid fa-check"></i> View Report
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Monthly Category Breakdown -->
                <div class="card report-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-pie"></i> Monthly Category Breakdown</h2>
                    </div>
                    <div class="card-body">
                        @if(empty($monthlyCategoryBreakdown))
                            <div class="empty-state-sm">
                                <p>No expense logs for this month.</p>
                            </div>
                        @else
                            @php
                                $maxMonthVal = max(array_values($monthlyCategoryBreakdown) ?: [1]);
                                $totalMonthReportSum = array_sum($monthlyCategoryBreakdown);
                            @endphp
                            <div class="chart-list">
                                @foreach($monthlyCategoryBreakdown as $cat => $total)
                                    @php 
                                        $pct = $totalMonthReportSum > 0 ? ($total / $totalMonthReportSum) * 100 : 0; 
                                        $barWidth = ($total / $maxMonthVal) * 100;
                                    @endphp
                                    <div class="chart-item">
                                        <div class="chart-label">
                                            <span class="category-name"><i class="fa-solid fa-circle cat-color-{{ strtolower($cat) }}"></i> {{ $cat }}</span>
                                            <span class="category-values"><strong>{{ Auth::user()->currency_symbol }}{{ number_format($total, 2) }}</strong> ({{ number_format($pct, 1) }}%)</span>
                                        </div>
                                        <div class="progress-bar-container">
                                            <div class="progress-bar-fill progress-{{ strtolower($cat) }}" style="width: {{ $barWidth }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Overall Category Breakdown -->
                <div class="card report-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-pie"></i> Overall Category Breakdown</h2>
                    </div>
                    <div class="card-body">
                        @if(empty($overallCategoryBreakdown))
                            <div class="empty-state-sm">
                                <p>No data recorded yet.</p>
                            </div>
                        @else
                            @php
                                $totalOverallReportSum = array_sum($overallCategoryBreakdown);
                                
                                $chartSlices = [];
                                $cumulativePct = 0;
                                $catColors = [
                                    'Food' => '#f97316',
                                    'Transportation' => '#0ea5e9',
                                    'Entertainment' => '#d946ef',
                                    'Utilities' => '#eab308',
                                    'Healthcare' => '#14b8a6',
                                    'Shopping' => '#ec4899',
                                    'Others' => '#64748b'
                                ];
                                
                                foreach($overallCategoryBreakdown as $cat => $total) {
                                    $pct = $totalOverallReportSum > 0 ? ($total / $totalOverallReportSum) * 100 : 0;
                                    $nextPct = $cumulativePct + $pct;
                                    $color = $catColors[$cat] ?? '#64748b';
                                    $chartSlices[] = "{$color} {$cumulativePct}% {$nextPct}%";
                                    $cumulativePct = $nextPct;
                                }
                                $conicGradient = !empty($chartSlices) ? implode(', ', $chartSlices) : '#e2e8f0 0% 100%';
                            @endphp

                            <div class="donut-chart-container">
                                <div class="donut-chart" style="background: conic-gradient({{ $conicGradient }})">
                                    <div class="donut-center">
                                        <span class="donut-total-title">Total</span>
                                        <span class="donut-total-val">{{ Auth::user()->currency_symbol }}{{ number_format($totalOverallReportSum, 2) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="chart-list">
                                @foreach($overallCategoryBreakdown as $cat => $total)
                                    @php 
                                        $pct = $totalOverallReportSum > 0 ? ($total / $totalOverallReportSum) * 100 : 0; 
                                    @endphp
                                    <div class="chart-item">
                                        <div class="chart-label">
                                            <span class="category-name">
                                                <i class="fa-solid fa-circle cat-color-{{ strtolower($cat) }}"></i> 
                                                {{ $cat }}
                                            </span>
                                            <span class="category-values">
                                                <strong>{{ Auth::user()->currency_symbol }}{{ number_format($total, 2) }}</strong> 
                                                ({{ number_format($pct, 1) }}%)
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= ADD EXPENSE MODAL ================= -->
<div id="addExpenseModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Expense</h2>
            <span class="close-btn" onclick="closeModal('addExpenseModal')">&times;</span>
        </div>
        <form action="{{ route('expenses.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label for="add_amount">Amount ({{ Auth::user()->currency_symbol }})</label>
                    <input type="number" step="0.01" name="amount" id="add_amount" min="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label for="add_category">Category</label>
                    <select name="category" id="add_category" required>
                        <option value="" disabled selected>Select Category</option>
                        @foreach($predefinedCategories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="add_date">Date</label>
                    <input type="date" name="date" id="add_date" value="{{ Carbon\Carbon::today()->format('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label for="add_description">Description (Optional)</label>
                    <textarea name="description" id="add_description" rows="3" placeholder="Brief description of the expense..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addExpenseModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Expense</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= EDIT EXPENSE MODAL ================= -->
<div id="editExpenseModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Expense</h2>
            <span class="close-btn" onclick="closeModal('editExpenseModal')">&times;</span>
        </div>
        <form id="editExpenseForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_amount">Amount ({{ Auth::user()->currency_symbol }})</label>
                    <input type="number" step="0.01" name="amount" id="edit_amount" min="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label for="edit_category">Category</label>
                    <select name="category" id="edit_category" required>
                        @foreach($predefinedCategories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_date">Date</label>
                    <input type="date" name="date" id="edit_date" required>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description (Optional)</label>
                    <textarea name="description" id="edit_description" rows="3" placeholder="Brief description..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editExpenseModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Expense</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Modal controls
    function openModal(modalId) {
        document.getElementById(modalId).classList.add('is-active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('is-active');
    }

    // Dynamic Edit Modal Pre-filling
    function openEditModal(expense) {
        // Set action route dynamically
        const form = document.getElementById('editExpenseForm');
        form.action = `/expenses/${expense.id}`;

        // Populate fields
        document.getElementById('edit_amount').value = expense.amount;
        document.getElementById('edit_category').value = expense.category;
        
        // Format date string from YYYY-MM-DD
        let formattedDate = "";
        if (expense.date) {
            // date will be passed as ISO string or timestamp from model JSON cast
            const dateObj = new Date(expense.date);
            if (!isNaN(dateObj)) {
                const year = dateObj.getFullYear();
                const month = String(dateObj.getMonth() + 1).padStart(2, '0');
                const day = String(dateObj.getDate()).padStart(2, '0');
                formattedDate = `${year}-${month}-${day}`;
            }
        }
        document.getElementById('edit_date').value = formattedDate;
        document.getElementById('edit_description').value = expense.description || '';

        // Open modal
        openModal('editExpenseModal');
    }

    // Close modal when clicking outside content area
    window.onclick = function(event) {
        const addModal = document.getElementById('addExpenseModal');
        const editModal = document.getElementById('editExpenseModal');
        if (event.target === addModal) {
            closeModal('addExpenseModal');
        }
        if (event.target === editModal) {
            closeModal('editExpenseModal');
        }
    }
</script>
@endsection

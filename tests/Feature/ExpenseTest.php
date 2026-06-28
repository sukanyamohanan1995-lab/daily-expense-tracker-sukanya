<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test guests are redirected to login.
     */
    public function test_guest_cannot_access_dashboard()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    /**
     * Test dashboard view for authenticated users.
     */
    public function test_authenticated_user_can_view_dashboard()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Expenses History');
    }

    /**
     * Test adding new expense with validation.
     */
    public function test_user_can_add_expense_with_valid_data()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/expenses', [
            'amount' => 45.50,
            'category' => 'Food',
            'date' => '2026-06-15',
            'description' => 'Groceries from local store'
        ]);

        $response->assertRedirect('/dashboard');

        $expense = Expense::first();
        $this->assertNotNull($expense);
        $this->assertEquals($user->id, $expense->user_id);
        $this->assertEquals(45.50, $expense->amount);
        $this->assertEquals('Food', $expense->category);
        $this->assertEquals('2026-06-15', $expense->date->format('Y-m-d'));
        $this->assertEquals('Groceries from local store', $expense->description);
    }

    /**
     * Test adding expense validation errors.
     */
    public function test_add_expense_fails_with_invalid_data()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/expenses', [
            'amount' => -10, // negative amount
            'category' => 'InvalidCategory',
            'date' => 'not-a-date',
            'description' => ''
        ]);

        $response->assertSessionHasErrors(['amount', 'category', 'date']);
    }

    /**
     * Test editing an expense.
     */
    public function test_user_can_update_own_expense()
    {
        $user = User::factory()->create();
        $expense = Expense::create([
            'user_id' => $user->id,
            'amount' => 15.00,
            'category' => 'Transportation',
            'date' => '2026-06-10',
            'description' => 'Taxi ride'
        ]);

        $response = $this->actingAs($user)->put("/expenses/{$expense->id}", [
            'amount' => 20.00,
            'category' => 'Transportation',
            'date' => '2026-06-10',
            'description' => 'Taxi ride upgraded'
        ]);

        $response->assertRedirect('/dashboard');

        $expense->refresh();
        $this->assertEquals(20.00, $expense->amount);
        $this->assertEquals('Taxi ride upgraded', $expense->description);
    }

    /**
     * Test editing other user's expense fails.
     */
    public function test_user_cannot_update_other_user_expense()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $expenseB = Expense::create([
            'user_id' => $userB->id,
            'amount' => 15.00,
            'category' => 'Transportation',
            'date' => '2026-06-10',
            'description' => 'Taxi B'
        ]);

        $response = $this->actingAs($userA)->put("/expenses/{$expenseB->id}", [
            'amount' => 50.00,
            'category' => 'Transportation',
            'date' => '2026-06-10',
            'description' => 'Hack attempt'
        ]);

        $response->assertStatus(403);
        
        $expenseB->refresh();
        $this->assertEquals(15.00, $expenseB->amount);
    }

    /**
     * Test deleting expense.
     */
    public function test_user_can_delete_own_expense()
    {
        $user = User::factory()->create();
        $expense = Expense::create([
            'user_id' => $user->id,
            'amount' => 10.00,
            'category' => 'Entertainment',
            'date' => '2026-06-12',
            'description' => 'Movie ticket'
        ]);

        $response = $this->actingAs($user)->delete("/expenses/{$expense->id}");

        $response->assertRedirect('/dashboard');
        $this->assertNull(Expense::find($expense->id));
    }

    /**
     * Test deleting other user's expense fails.
     */
    public function test_user_cannot_delete_other_user_expense()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $expenseB = Expense::create([
            'user_id' => $userB->id,
            'amount' => 10.00,
            'category' => 'Entertainment',
            'date' => '2026-06-12',
            'description' => 'Movie B'
        ]);

        $response = $this->actingAs($userA)->delete("/expenses/{$expenseB->id}");

        $response->assertStatus(403);
        $this->assertNotNull(Expense::find($expenseB->id));
    }

    /**
     * Test reporting calculations.
     */
    public function test_dashboard_reporting_calculations()
    {
        $user = User::factory()->create();
        
        // Let's create expenses for June 2026
        Expense::create([
            'user_id' => $user->id,
            'amount' => 100.00,
            'category' => 'Food',
            'date' => '2026-06-01',
            'description' => 'Food log'
        ]);
        Expense::create([
            'user_id' => $user->id,
            'amount' => 50.00,
            'category' => 'Food',
            'date' => '2026-06-02',
            'description' => 'Food log 2'
        ]);
        Expense::create([
            'user_id' => $user->id,
            'amount' => 90.00,
            'category' => 'Utilities',
            'date' => '2026-06-05',
            'description' => 'Power bill'
        ]);

        // Visit dashboard for June 2026
        $response = $this->actingAs($user)->get('/dashboard?report_month=2026-06');

        $response->assertStatus(200);

        // Sum = 100 + 50 + 90 = 240
        $response->assertSee('$240.00');

        // Days in June = 30
        // Daily average for past month (June 2026) = 240 / 30 = 8.00
        // If current month is June 2026 (based on local system time), it divides by current day.
        // Let's check how it renders.
        $carbonMonth = Carbon::createFromFormat('Y-m', '2026-06');
        $isCurrentMonth = $carbonMonth->isCurrentMonth();
        $daysInMonth = $carbonMonth->daysInMonth;
        if ($isCurrentMonth) {
            $daysToDivide = min(Carbon::now()->day, $daysInMonth);
        } else {
            $daysToDivide = $daysInMonth;
        }
        $expectedAvg = 240.00 / $daysToDivide;
        $response->assertSee('$' . number_format($expectedAvg, 2));
    }

    /**
     * Test user can update currency preference.
     */
    public function test_user_can_update_currency_preference()
    {
        $user = User::factory()->create(['currency' => 'USD']);

        $response = $this->actingAs($user)->post('/user/currency', [
            'currency' => 'INR'
        ]);

        $response->assertRedirect();
        $user->refresh();
        $this->assertEquals('INR', $user->currency);
        $this->assertEquals('₹', $user->currency_symbol);
    }
}

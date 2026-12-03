<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_authorized_users_can_create_view_update_and_delete_notepad_expenses()
    {
        $user = $this->createUserWithRole('manager');

        $this->actingAs($user)
            ->get(route('expenses.create'))
            ->assertOk()
            ->assertSee('Expense Notepad');

        $storeResponse = $this->actingAs($user)->post(route('expenses.store'), [
            'expense_date' => '2026-03-20',
            'title' => 'Daily Showroom Note',
            'content' => "Tea and snacks - 150\nElectricity bill - 2400\nBike polish - 300",
        ]);

        $expense = Expense::first();

        $this->assertNotNull($expense);
        $storeResponse->assertRedirect(route('expenses.show', $expense));

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'location_id' => $user->default_location_id,
            'user_id' => $user->id,
            'title' => 'Daily Showroom Note',
        ]);

        $this->actingAs($user)
            ->get(route('expenses.show', $expense))
            ->assertOk()
            ->assertSee('Daily Showroom Note')
            ->assertSee('Electricity bill - 2400');

        $updateResponse = $this->actingAs($user)->put(route('expenses.update', $expense), [
            'expense_date' => '2026-03-21',
            'title' => 'Updated Showroom Note',
            'content' => "Updated note line 1\nUpdated note line 2",
        ]);

        $updateResponse->assertRedirect(route('expenses.show', $expense));

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'title' => 'Updated Showroom Note',
        ]);

        $this->actingAs($user)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_expense_index_is_branch_scoped_and_supports_search_and_date_filters()
    {
        $user = $this->createUserWithRole('manager');
        $otherLocation = Location::create([
            'name' => 'Chattogram Branch',
            'code' => 'CTG',
            'email' => 'ctg@bikemartbd.com',
            'phone' => '01700-111222',
            'address' => 'Chattogram',
            'is_active' => true,
        ]);

        Expense::create([
            'location_id' => $user->default_location_id,
            'user_id' => $user->id,
            'expense_date' => '2026-03-20',
            'title' => 'Main Office Tea',
            'content' => 'Bought tea and sugar for showroom guests.',
        ]);

        Expense::create([
            'location_id' => $user->default_location_id,
            'user_id' => $user->id,
            'expense_date' => '2026-03-10',
            'title' => 'Old Office Note',
            'content' => 'Old utility note.',
        ]);

        Expense::create([
            'location_id' => $otherLocation->id,
            'user_id' => $user->id,
            'expense_date' => '2026-03-20',
            'title' => 'Other Branch Note',
            'content' => 'Should stay hidden in active branch.',
        ]);

        $response = $this->actingAs($user)->get(route('expenses.index', [
            'search' => 'tea',
            'date_from' => '2026-03-15',
        ]));

        $response->assertOk();
        $response->assertSee('Main Office Tea');
        $response->assertDontSee('Old Office Note');
        $response->assertDontSee('Other Branch Note');
    }

    public function test_user_with_create_expense_only_cannot_edit_or_delete_expenses()
    {
        $seller = $this->createUserWithRole('sales-operator');
        $seller->givePermissionTo(['view expenses', 'create expenses']);

        $this->actingAs($seller)->post(route('expenses.store'), [
            'expense_date' => '2026-03-22',
            'title' => 'Seller Note',
            'content' => 'Courier charge paid.',
        ])->assertRedirect();

        $expense = Expense::first();

        $this->actingAs($seller)->get(route('expenses.edit', $expense))->assertForbidden();
        $this->actingAs($seller)->delete(route('expenses.destroy', $expense))->assertForbidden();
    }
}

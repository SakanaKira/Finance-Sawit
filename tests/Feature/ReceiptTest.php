<?php

namespace Tests\Feature;

use App\Models\Receipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_is_stored_and_available_to_workspace(): void
    {
        $data = ['date' => '2025-10-28', 'type' => 'Pemasukan', 'party' => 'PT Sawit', 'description' => 'Penjualan TBS', 'amount' => 1200000, 'paid' => true];

        $this->from('/nota')->post('/receipts', $data)->assertRedirect('/nota')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receipts', ['party' => 'PT Sawit', 'amount' => 1200000]);
        $this->get('/nota')->assertOk()->assertInertia(fn ($page) => $page->component('Workspace')->has('receipts', 1));
    }

    public function test_purchase_and_stock_usage_are_linked(): void
    {
        $purchase = ['date' => '2025-10-28', 'type' => 'Pembelian', 'party' => 'CV Tani', 'description' => 'Pupuk', 'amount' => 500000, 'item' => 'NPK', 'quantity' => 10, 'unit' => 'sak'];
        $this->from('/nota')->post('/receipts', $purchase)->assertSessionHasNoErrors();

        $usage = ['date' => '2025-10-29', 'type' => 'Persediaan', 'party' => 'Gudang', 'description' => 'Pemakaian', 'item' => 'NPK', 'quantity' => 4, 'unit' => 'sak', 'movement' => 'out'];
        $this->from('/nota')->post('/receipts', $usage)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('receipts', 2);

        $usage['quantity'] = 20;
        $this->from('/nota')->post('/receipts', $usage)->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('receipts', 2);
    }

    public function test_receipt_can_be_updated_and_deleted(): void
    {
        $receipt = Receipt::factory()->create();
        $data = ['date' => '2025-10-28', 'type' => 'Kasbon', 'party' => 'Budi', 'description' => 'Kasbon panen', 'amount' => 250000, 'paid' => false];

        $this->from('/nota')->put('/receipts/'.$receipt->id, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'type' => 'Kasbon', 'paid' => false]);
        $this->from('/nota')->delete('/receipts/'.$receipt->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('receipts', ['id' => $receipt->id]);
    }

    public function test_harvest_requires_block_and_quantity(): void
    {
        $this->from('/nota')->post('/receipts', ['date' => '2025-10-28', 'type' => 'Panen', 'party' => 'Tim A', 'description' => 'Panen'])
            ->assertSessionHasErrors(['block', 'quantity', 'unit']);
        $this->assertDatabaseCount('receipts', 0);
    }

    public function test_purchase_cannot_be_removed_when_stock_has_been_used(): void
    {
        $purchase = Receipt::factory()->create(['type' => 'Pembelian', 'item' => 'NPK', 'quantity' => 10, 'unit' => 'sak']);
        Receipt::factory()->create(['type' => 'Persediaan', 'item' => 'NPK', 'quantity' => 4, 'unit' => 'sak', 'movement' => 'out']);

        $this->from('/nota')->delete('/receipts/'.$purchase->id)->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('receipts', ['id' => $purchase->id]);
    }
}

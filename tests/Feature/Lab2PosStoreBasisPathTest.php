<?php

// Lab Exam 2 - White-box (basis path) tests for PosController::store().
// V(G) = 10 (upper bound); basis paths P1 to P5 are tested, P6 is infeasible, plus loop test L1.

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;

beforeEach(fn () => $this->withoutVite());

function lab2Cake(int $stock = 5, float $price = 490, string $name = 'Ube Cake'): Product
{
    return Product::create(['product_name' => $name, 'price' => $price, 'stock_quantity' => $stock, 'status' => 'active']);
}

test('P1: invalid input (no items) is rejected and no sale is saved', function () {
    $this->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [], 'payments' => [['method' => 'cash', 'amount' => 100]],
    ])->assertSessionHasErrors('items');
    expect(Sale::count())->toBe(0);
});

test('P2: a GCash payment without a reference number is rejected', function () {
    $cake = lab2Cake();
    $this->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [['product_id' => $cake->id, 'quantity' => 1]],
        'payments' => [['method' => 'gcash', 'amount' => 490, 'reference' => '']],
    ])->assertSessionHas('error', 'A reference number is required for GCASH payments.');
    expect(Sale::count())->toBe(0);
});

test('P3: selling more than the finished stock is rejected', function () {
    $cake = lab2Cake(stock: 1);
    $this->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [['product_id' => $cake->id, 'quantity' => 2]],
        'payments' => [['method' => 'cash', 'amount' => 2000]],
    ])->assertSessionHas('error', 'Not enough stock for Ube Cake (have 1, need 2).');
    expect(Sale::count())->toBe(0)->and($cake->fresh()->stock_quantity)->toBe(1);
});

test('P4: a payment less than the total is rejected', function () {
    $cake = lab2Cake();
    $this->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [['product_id' => $cake->id, 'quantity' => 2]],
        'payments' => [['method' => 'cash', 'amount' => 900]],
    ])->assertSessionHas('error', 'Payments (900.00) are less than the total (980.00).');
    expect(Sale::count())->toBe(0)->and($cake->fresh()->stock_quantity)->toBe(5);
});

test('P5: a valid cash sale is saved and deducts the stock', function () {
    $cake = lab2Cake();
    $this->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [['product_id' => $cake->id, 'quantity' => 2]],
        'payments' => [['method' => 'cash', 'amount' => 1000]],
    ])->assertRedirect('/pos')->assertSessionHas('completedSale');
    $sale = Sale::first();
    expect((float) $sale->total)->toBe(980.0)
        ->and($cake->fresh()->stock_quantity)->toBe(3)
        ->and($sale->payments()->count())->toBe(1)
        ->and($sale->payments()->first()->reference)->toBeNull();
});

test('L1: loop test (2 passes) - two items paid by GCash and cash are saved as one sale', function () {
    $ube = lab2Cake();
    $choco = lab2Cake(stock: 4, price: 450, name: 'Choco Cake');
    $this->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [['product_id' => $ube->id, 'quantity' => 1], ['product_id' => $choco->id, 'quantity' => 1]],
        'payments' => [['method' => 'gcash', 'amount' => 500, 'reference' => '4031228917'], ['method' => 'cash', 'amount' => 440]],
    ])->assertRedirect('/pos');
    $sale = Sale::first();
    expect((float) $sale->total)->toBe(940.0)
        ->and($sale->items()->count())->toBe(2)
        ->and($sale->payments()->count())->toBe(2)
        ->and($ube->fresh()->stock_quantity)->toBe(4)
        ->and($choco->fresh()->stock_quantity)->toBe(3);
});

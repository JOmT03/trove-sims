<?php

// Lab Exam 2 - Black-box tests (equivalence partitioning and boundary value
// analysis) for the Point of Sale payment form. One test per BB case.

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;

beforeEach(fn () => $this->withoutVite());

function lab2Sell(array $item, array $payment)
{
    $cake = Product::firstOrCreate(['product_name' => 'Ube Cake'], ['price' => 490, 'stock_quantity' => 5, 'status' => 'active']);
    return test()->actingAs(User::factory()->create())->post('/pos/sales', [
        'items' => [array_merge(['product_id' => $cake->id], $item)],
        'payments' => [array_merge(['method' => 'cash', 'reference' => ''], $payment)],
    ]);
}

test('BB-01: quantity 0 is rejected (BVA, just below range)', function () {
    lab2Sell(['quantity' => 0], ['amount' => 490])->assertSessionHasErrors('items.0.quantity');
    expect(Sale::count())->toBe(0);
});

test('BB-02: quantity 1 is accepted (BVA, lower bound)', function () {
    lab2Sell(['quantity' => 1], ['amount' => 490])->assertRedirect('/pos');
    expect(Sale::count())->toBe(1);
});

test('BB-03: quantity equal to the stock is accepted (BVA, upper bound)', function () {
    lab2Sell(['quantity' => 5], ['amount' => 2450])->assertRedirect('/pos');
    expect(Product::first()->stock_quantity)->toBe(0);
});

test('BB-04: quantity one more than the stock is rejected (BVA, just above range)', function () {
    lab2Sell(['quantity' => 6], ['amount' => 3000])->assertSessionHas('error', 'Not enough stock for Ube Cake (have 5, need 6).');
    expect(Sale::count())->toBe(0);
});

test('BB-05: amount 0.00 is rejected (BVA, below minimum)', function () {
    lab2Sell(['quantity' => 1], ['amount' => 0])->assertSessionHasErrors('payments.0.amount');
    expect(Sale::count())->toBe(0);
});

test('BB-06: amount one centavo below the total is rejected (BVA, just below total)', function () {
    lab2Sell(['quantity' => 1], ['amount' => 489.99])->assertSessionHas('error', 'Payments (489.99) are less than the total (490.00).');
    expect(Sale::count())->toBe(0);
});

test('BB-07: amount equal to the total is accepted (BVA, at total)', function () {
    lab2Sell(['quantity' => 1], ['amount' => 490])->assertRedirect('/pos');
    expect(Sale::count())->toBe(1);
});

test('BB-08: a payment method outside the set is rejected (EP, invalid set member)', function () {
    lab2Sell(['quantity' => 1], ['method' => 'card', 'amount' => 490])->assertSessionHasErrors('payments.0.method');
    expect(Sale::count())->toBe(0);
});

test('BB-09: a GCash reference of 100 characters is accepted (BVA, upper bound)', function () {
    lab2Sell(['quantity' => 1], ['method' => 'gcash', 'amount' => 490, 'reference' => str_repeat('9', 100)])->assertRedirect('/pos');
    expect(Sale::count())->toBe(1);
});

test('BB-10: a GCash reference of 101 characters is rejected (BVA, just above maximum)', function () {
    lab2Sell(['quantity' => 1], ['method' => 'gcash', 'amount' => 490, 'reference' => str_repeat('9', 101)])->assertSessionHasErrors('payments.0.reference');
    expect(Sale::count())->toBe(0);
});

test('BB-11: a Maya payment with a blank reference is rejected (EP, invalid class)', function () {
    lab2Sell(['quantity' => 1], ['method' => 'maya', 'amount' => 490, 'reference' => ''])->assertSessionHas('error', 'A reference number is required for MAYA payments.');
    expect(Sale::count())->toBe(0);
});

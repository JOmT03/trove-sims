<?php

// Lab Exam 2 - White-box (basis path) tests for InventoryFifoService::cogs().
// V(G) = 5; feasible basis paths P1 to P4, plus loop test L1 (P5 = zero passes is infeasible).

use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Services\InventoryFifoService;

function lab2Item(): Inventory
{
    return Inventory::create(['item_name' => 'Flour', 'category' => 'Ingredients', 'unit' => 'kg',
        'quantity_on_hand' => 0, 'quantity_damaged' => 0, 'minimum_stock' => 0]);
}

function lab2Used(Inventory $item, float $qty, string $date): void
{
    $log = InventoryLog::create(['inventory_id' => $item->id, 'type' => 'used', 'quantity' => $qty]);
    $log->created_at = $date . ' 10:00:00';
    $log->save();
}

test('P1: an item with no lots has no cost of goods used', function () {
    $flour = lab2Item();
    expect(InventoryFifoService::cogs($flour->id, '2026-12-01', '2026-12-10'))->toBe(0.0);
});

test('P2: a lot used up before the period is skipped and the loop ends', function () {
    $flour = lab2Item();
    InventoryFifoService::receive($flour->id, 10, 5, '2026-11-15');
    lab2Used($flour, 10, '2026-11-20');
    expect(InventoryFifoService::cogs($flour->id, '2026-12-01', '2026-12-10'))->toBe(0.0);
});

test('P3: usage within one lot is costed and the loop breaks', function () {
    $flour = lab2Item();
    InventoryFifoService::receive($flour->id, 10, 5, '2026-11-15');
    lab2Used($flour, 4, '2026-12-05');
    expect(InventoryFifoService::cogs($flour->id, '2026-12-01', '2026-12-10'))->toBe(20.0);
});

test('P4: usage larger than all lots costs only the lot quantity', function () {
    $flour = lab2Item();
    InventoryFifoService::receive($flour->id, 10, 5, '2026-11-15');
    lab2Used($flour, 12, '2026-12-05');
    expect(InventoryFifoService::cogs($flour->id, '2026-12-01', '2026-12-10'))->toBe(50.0);
});

test('L1: loop test (2 passes) - the oldest lot is skipped first and the next lot is costed (FIFO)', function () {
    $flour = lab2Item();
    InventoryFifoService::receive($flour->id, 10, 5, '2026-11-15');
    InventoryFifoService::receive($flour->id, 10, 6, '2026-11-25');
    lab2Used($flour, 10, '2026-11-20');
    lab2Used($flour, 4, '2026-12-05');
    expect(InventoryFifoService::cogs($flour->id, '2026-12-01', '2026-12-10'))->toBe(24.0);
});

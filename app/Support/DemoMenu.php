<?php

namespace App\Support;

/**
 * Fixed menu for the checkout demo. Prices are whole KES.
 */
final class DemoMenu
{
    public const ITEMS = [
        'chai' => ['name' => 'Masala chai', 'note' => 'Strong, milky, ginger and cardamom', 'price' => 80, 'tint' => '#f3e3cf'],
        'mandazi' => ['name' => 'Mandazi', 'note' => 'Coconut, fried this morning', 'price' => 30, 'tint' => '#f6e7c1'],
        'samosa' => ['name' => 'Beef samosa', 'note' => 'Pair, with lemon and chilli', 'price' => 120, 'tint' => '#f2dcc8'],
        'coffee' => ['name' => 'Nyeri filter coffee', 'note' => 'AA grade, brewed to order', 'price' => 220, 'tint' => '#e7ddd3'],
    ];

    /**
     * @param  array<string, int|string|null>  $quantities
     * @return array{lines: array<int, array{name:string, qty:int, price:int, subtotal:int}>, total: int}
     */
    public static function price(array $quantities): array
    {
        $lines = [];
        $total = 0;

        foreach (self::ITEMS as $key => $item) {
            $qty = max(0, min(10, (int) ($quantities[$key] ?? 0)));

            if ($qty === 0) {
                continue;
            }

            $subtotal = $qty * $item['price'];
            $total += $subtotal;
            $lines[] = ['name' => $item['name'], 'qty' => $qty, 'price' => $item['price'], 'subtotal' => $subtotal];
        }

        return ['lines' => $lines, 'total' => $total];
    }
}

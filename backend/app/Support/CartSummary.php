<?php

namespace App\Support;

use App\Models\CartItem;

/**
 * A cart priced against the current catalogue.
 */
readonly class CartSummary
{
    /**
     * @param  array<int, array{item: CartItem, available: bool, max_quantity: int, line_total: int}>  $lines
     * @param  array<int, array{product_id: int, code: string, message: string, available: int}>  $issues
     */
    public function __construct(
        public array $lines = [],
        public array $issues = [],
        public int $subtotal = 0,
        public int $itemCount = 0,
    ) {}
}

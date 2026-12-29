<?php

namespace App\Console\Commands;

use App\Services\CartService;
use Illuminate\Console\Command;

class PruneStaleCarts extends Command
{
    protected $signature = 'carts:prune-stale';

    protected $description = 'Delete guest carts that have been inactive for too long';

    public function handle(CartService $cartService): int
    {
        $this->info("Deleted {$cartService->pruneStaleGuestCarts()} stale guest carts.");

        return self::SUCCESS;
    }
}

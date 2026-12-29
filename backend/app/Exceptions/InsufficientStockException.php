<?php

namespace App\Exceptions;

class InsufficientStockException extends BusinessException
{
    /**
     * @param  int  $available  Highest quantity the cart line may hold.
     */
    public function __construct(string $message, int $available)
    {
        parent::__construct('STOCK_INSUFFICIENT', $message, 409, ['available' => $available]);
    }
}

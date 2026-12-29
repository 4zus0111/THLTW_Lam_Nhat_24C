<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Sale = 'sale';
    case OrderCancel = 'order_cancel';
    case Import = 'import';
    case Export = 'export';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Xuất bán',
            self::OrderCancel => 'Hoàn kho hủy đơn',
            self::Import => 'Nhập kho',
            self::Export => 'Xuất kho',
        };
    }
}

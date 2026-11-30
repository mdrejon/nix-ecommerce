<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum StockMovementType: string
{
    use HasOptions;

    case Purchase = 'purchase';
    case Sale = 'sale';
    case SaleReturn = 'sale_return';
    case Adjustment = 'adjustment';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case CancelRestock = 'cancel_restock';
    case PosSale = 'pos_sale';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => __('Purchase'),
            self::Sale => __('Sale'),
            self::SaleReturn => __('Sale Return'),
            self::Adjustment => __('Adjustment'),
            self::TransferIn => __('Transfer In'),
            self::TransferOut => __('Transfer Out'),
            self::CancelRestock => __('Cancel Restock'),
            self::PosSale => __('POS Sale'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Purchase, self::TransferIn, self::SaleReturn, self::CancelRestock => 'success',
            self::Sale, self::PosSale, self::TransferOut => 'warning',
            self::Adjustment => 'info',
        };
    }
}

<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TransactionType: string
{
    use HasOptions;

    case OrderPayment = 'order_payment';
    case VendorEarning = 'vendor_earning';
    case EarningRelease = 'earning_release';
    case Commission = 'commission';
    case Withdrawal = 'withdrawal';
    case WithdrawalReversal = 'withdrawal_reversal';
    case Refund = 'refund';
    case RefundDebit = 'refund_debit';
    case Adjustment = 'adjustment';
    case DeliveryCommission = 'delivery_commission';
    case AffiliateCommission = 'affiliate_commission';
    case Subscription = 'subscription';

    public function label(): string
    {
        return match ($this) {
            self::OrderPayment => __('Order Payment'),
            self::VendorEarning => __('Vendor Earning'),
            self::EarningRelease => __('Earning Release'),
            self::Commission => __('Commission'),
            self::Withdrawal => __('Withdrawal'),
            self::WithdrawalReversal => __('Withdrawal Reversal'),
            self::Refund => __('Refund'),
            self::RefundDebit => __('Refund Debit'),
            self::Adjustment => __('Adjustment'),
            self::DeliveryCommission => __('Delivery Commission'),
            self::AffiliateCommission => __('Affiliate Commission'),
            self::Subscription => __('Subscription'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::OrderPayment, self::VendorEarning, self::EarningRelease => 'success',
            self::Commission, self::DeliveryCommission, self::AffiliateCommission, self::Subscription => 'info',
            self::Withdrawal, self::Refund, self::RefundDebit => 'warning',
            self::WithdrawalReversal, self::Adjustment => 'secondary',
        };
    }
}

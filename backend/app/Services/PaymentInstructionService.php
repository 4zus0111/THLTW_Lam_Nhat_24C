<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;

class PaymentInstructionService
{
    public function __construct(private SettingService $settingService) {}

    /**
     * @return array{
     *   method: string,
     *   bank_code: string,
     *   bank_account_number: string,
     *   bank_account_name: string,
     *   amount: int,
     *   transfer_content: string,
     *   qr_url: string|null
     * }|null
     */
    public function forOrder(Order $order): ?array
    {
        if (
            $order->payment_method !== PaymentMethod::BankTransfer
            || $order->payment_status === PaymentStatus::Paid
            || $order->order_status === OrderStatus::Cancelled
        ) {
            return null;
        }

        $bankCode = (string) ($this->settingService->get('bank_code', '') ?? '');
        $accountNumber = (string) ($this->settingService->get('bank_account_number', '') ?? '');
        $accountName = (string) ($this->settingService->get('bank_account_name', '') ?? '');
        $transferContent = $order->code;

        $qrUrl = null;
        if ($bankCode !== '' && $accountNumber !== '') {
            $query = http_build_query([
                'amount' => $order->grand_total,
                'addInfo' => $transferContent,
                'accountName' => $accountName,
            ]);

            $qrUrl = sprintf(
                'https://img.vietqr.io/image/%s-%s-compact2.png?%s',
                rawurlencode($bankCode),
                rawurlencode($accountNumber),
                $query,
            );
        }

        return [
            'method' => PaymentMethod::BankTransfer->value,
            'bank_code' => $bankCode,
            'bank_account_number' => $accountNumber,
            'bank_account_name' => $accountName,
            'amount' => $order->grand_total,
            'transfer_content' => $transferContent,
            'qr_url' => $qrUrl,
        ];
    }
}

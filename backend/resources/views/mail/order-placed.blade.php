<x-mail::message>
# Cảm ơn bạn đã đặt hàng!

Đơn hàng **{{ $order->code }}** của bạn đã được tiếp nhận và đang chờ xác nhận.

## Thông tin người nhận
- **Khách hàng:** {{ $order->customer_name }}
- **Số điện thoại:** {{ $order->customer_phone }}
- **Địa chỉ:** {{ $order->shipping_address_line }}, {{ $order->ward_name }}, {{ $order->province_name }}
- **Phương thức thanh toán:** {{ $order->payment_method->label() }}

## Chi tiết đơn hàng
@foreach ($order->items as $item)
- {{ $item->product_name }} ({{ $item->product_sku }}) × {{ $item->quantity }} — {{ number_format($item->line_total, 0, ',', '.') }} ₫
@endforeach

- **Tạm tính:** {{ number_format($order->subtotal, 0, ',', '.') }} ₫
@if ($order->discount_total > 0)
- **Giảm giá ({{ $order->promotion_code }}):** -{{ number_format($order->discount_total, 0, ',', '.') }} ₫
@endif
- **Phí vận chuyển:** {{ $order->shipping_fee === 0 ? 'Miễn phí' : number_format($order->shipping_fee, 0, ',', '.').' ₫' }}
- **Tổng thanh toán:** **{{ number_format($order->grand_total, 0, ',', '.') }} ₫**

@if ($paymentInstructions !== null)
## Hướng dẫn chuyển khoản
- **Ngân hàng:** {{ $paymentInstructions['bank_code'] ?: 'Đang cập nhật' }}
- **Số tài khoản:** {{ $paymentInstructions['bank_account_number'] ?: 'Đang cập nhật' }}
- **Chủ tài khoản:** {{ $paymentInstructions['bank_account_name'] ?: 'Đang cập nhật' }}
- **Số tiền:** {{ number_format($paymentInstructions['amount'], 0, ',', '.') }} ₫
- **Nội dung chuyển khoản:** `{{ $paymentInstructions['transfer_content'] }}`
@if (! empty($paymentInstructions['qr_url']))

[Mở mã QR thanh toán VietQR]({{ $paymentInstructions['qr_url'] }})
@endif
@endif

{{ config('app.name') }}
</x-mail::message>

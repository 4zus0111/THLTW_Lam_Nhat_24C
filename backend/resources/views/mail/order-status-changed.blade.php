<x-mail::message>
# Cập nhật trạng thái đơn hàng

Đơn hàng **{{ $order->code }}** đã được chuyển từ trạng thái **{{ $fromStatus->label() }}** sang **{{ $toStatus->label() }}**.

@if ($note)
**Ghi chú:** {{ $note }}
@endif

- **Tổng thanh toán:** {{ number_format($order->grand_total, 0, ',', '.') }} ₫

{{ config('app.name') }}
</x-mail::message>

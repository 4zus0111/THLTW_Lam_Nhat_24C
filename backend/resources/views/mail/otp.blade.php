<x-mail::message>
# {{ $purpose === \App\Enums\OtpPurpose::ChangePassword ? 'Xác nhận đổi mật khẩu' : 'Xác minh email' }}

Mã xác minh của bạn là:

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

Mã có hiệu lực trong {{ $ttlMinutes }} phút và chỉ dùng được một lần.

Nếu bạn không yêu cầu mã này, hãy bỏ qua email.

{{ config('app.name') }}
</x-mail::message>

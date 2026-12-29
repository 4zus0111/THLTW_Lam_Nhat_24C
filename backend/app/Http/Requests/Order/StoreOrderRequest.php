<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('customer_email'))) {
            $this->merge(['customer_email' => mb_strtolower(trim($this->input('customer_email')))]);
        }

        if (is_string($this->input('customer_phone'))) {
            $this->merge(['customer_phone' => Phone::normalize($this->input('customer_phone'))]);
        }

        if (is_string($this->input('promotion_code'))) {
            $this->merge(['promotion_code' => mb_strtoupper(trim($this->input('promotion_code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:'.Phone::PATTERN],
            'province_code' => ['required', 'string', 'max:50'],
            'province_name' => ['required', 'string', 'max:255'],
            'ward_code' => ['required', 'string', 'max:50'],
            'ward_name' => ['required', 'string', 'max:255'],
            'shipping_address_line' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'promotion_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'customer_name.max' => 'Họ tên không được vượt quá :max ký tự.',
            'customer_email.required' => 'Vui lòng nhập email.',
            'customer_email.email' => 'Email không đúng định dạng.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại.',
            'customer_phone.regex' => 'Số điện thoại không đúng định dạng.',
            'province_code.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'province_name.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'ward_code.required' => 'Vui lòng chọn phường/xã.',
            'ward_name.required' => 'Vui lòng chọn phường/xã.',
            'shipping_address_line.required' => 'Vui lòng nhập địa chỉ nhận hàng.',
            'shipping_address_line.max' => 'Địa chỉ nhận hàng không được vượt quá :max ký tự.',
            'note.max' => 'Ghi chú không được vượt quá :max ký tự.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.enum' => 'Phương thức thanh toán không hợp lệ.',
        ];
    }
}

<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation runs before the code is consumed, so a typo here does not burn the OTP.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->numbers()],
            'otp' => ['required', 'string', 'digits:'.config('otp.length')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.max' => 'Mật khẩu không được vượt quá :max ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'password.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
            'password.letters' => 'Mật khẩu phải chứa chữ cái.',
            'password.numbers' => 'Mật khẩu phải chứa chữ số.',
            'otp.required' => 'Vui lòng nhập mã xác minh.',
            'otp.string' => 'Mã xác minh phải được gửi dưới dạng chuỗi.',
            'otp.digits' => 'Mã xác minh gồm :digits chữ số.',
        ];
    }
}

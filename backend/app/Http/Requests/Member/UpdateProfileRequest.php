<?php

namespace App\Http\Requests\Member;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    private const AREA_FIELDS = ['province_code', 'province_name', 'ward_code', 'ward_name'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'regex:'.Phone::PATTERN,
                Rule::unique('users', 'phone')->ignore($this->user()->id),
            ],
            'address_line' => ['nullable', 'string', 'max:255'],
        ];

        // Province and ward are one value: send all four (or all null), or none.
        foreach (self::AREA_FIELDS as $field) {
            $others = implode(',', array_diff(self::AREA_FIELDS, [$field]));
            $rules[$field] = ["present_with:{$others}", "required_with:{$others}", 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.max' => 'Họ tên không được vượt quá :max ký tự.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.unique' => 'Số điện thoại đã được sử dụng.',
            'address_line.max' => 'Địa chỉ không được vượt quá :max ký tự.',
            'present_with' => 'Vui lòng chọn đầy đủ tỉnh/thành và phường/xã.',
            'required_with' => 'Vui lòng chọn đầy đủ tỉnh/thành và phường/xã.',
        ];
    }
}

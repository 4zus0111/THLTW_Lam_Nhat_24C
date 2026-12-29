<?php

namespace App\Http\Requests\Admin\Promotion;

use App\Enums\PromotionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isPercent = $this->input('type') === PromotionType::Percent->value;

        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promotions', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', Rule::enum(PromotionType::class)],
            'value' => array_values(array_filter(['required', 'integer', 'min:1', $isPercent ? 'max:100' : null])),
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'max_discount_amount' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => array_values(array_filter([
                'nullable',
                'date',
                filled($this->input('starts_at')) ? 'after_or_equal:starts_at' : null,
            ])),
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.max' => 'Mã giảm giá không được vượt quá :max ký tự.',
            'code.regex' => 'Mã giảm giá chỉ gồm chữ cái in hoa, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'code.unique' => 'Mã giảm giá đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên chương trình khuyến mãi.',
            'name.max' => 'Tên khuyến mãi không được vượt quá :max ký tự.',
            'type.required' => 'Vui lòng chọn loại giảm giá.',
            'type.enum' => 'Loại giảm giá không hợp lệ.',
            'value.required' => 'Vui lòng nhập giá trị giảm.',
            'value.integer' => 'Giá trị giảm phải là số nguyên.',
            'value.min' => 'Giá trị giảm phải lớn hơn 0.',
            'value.max' => 'Phần trăm giảm không được vượt quá 100%.',
            'min_order_amount.integer' => 'Giá trị đơn tối thiểu phải là số nguyên.',
            'min_order_amount.min' => 'Giá trị đơn tối thiểu không được âm.',
            'max_discount_amount.integer' => 'Giảm tối đa phải là số nguyên.',
            'max_discount_amount.min' => 'Giảm tối đa phải lớn hơn 0.',
            'starts_at.date' => 'Thời gian bắt đầu không hợp lệ.',
            'ends_at.date' => 'Thời gian kết thúc không hợp lệ.',
            'ends_at.after_or_equal' => 'Thời gian kết thúc phải sau hoặc bằng thời gian bắt đầu.',
            'usage_limit.integer' => 'Giới hạn lượt sử dụng phải là số nguyên.',
            'usage_limit.min' => 'Giới hạn lượt sử dụng phải lớn hơn 0.',
            'usage_limit_per_user.integer' => 'Giới hạn mỗi khách phải là số nguyên.',
            'usage_limit_per_user.min' => 'Giới hạn mỗi khách phải lớn hơn 0.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        if ($key === null && is_array($data)) {
            $data['min_order_amount'] ??= 0;
        }

        return $data;
    }
}

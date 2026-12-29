<?php

namespace App\Http\Requests\Admin\Promotion;

use App\Enums\PromotionType;
use App\Models\Promotion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromotionRequest extends FormRequest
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
        /** @var Promotion $promotion */
        $promotion = $this->route('promotion');
        $effectiveType = $this->input('type') ?? $promotion->type->value;
        $isPercent = $effectiveType === PromotionType::Percent->value;

        return [
            'code' => ['sometimes', 'required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promotions', 'code')->ignore($promotion->getKey())],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['sometimes', 'required', Rule::enum(PromotionType::class)],
            'value' => array_values(array_filter(['sometimes', 'required', 'integer', 'min:1', $isPercent ? 'max:100' : null])),
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'max_discount_amount' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => [
                'nullable',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) use ($promotion): void {
                    if ($value === null) {
                        return;
                    }

                    $startsAt = $this->exists('starts_at') ? $this->input('starts_at') : $promotion->starts_at;
                    if ($startsAt !== null && strtotime((string) $value) < strtotime((string) $startsAt)) {
                        $fail('Thời gian kết thúc phải sau hoặc bằng thời gian bắt đầu.');
                    }
                },
            ],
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
        return (new StorePromotionRequest)->messages();
    }
}

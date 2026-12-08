<?php

namespace App\Http\Requests\Admin\Brand;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $brandId = $this->resolveBrandId();

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('brands', 'slug')->ignore($brandId),
            ],
            'logo' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'tên thương hiệu',
            'slug' => 'đường dẫn tĩnh',
            'logo' => 'logo',
            'description' => 'mô tả',
            'is_active' => 'trạng thái hiển thị',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên thương hiệu.',
            'name.max' => 'Tên thương hiệu không được vượt quá :max ký tự.',
            'slug.regex' => 'Đường dẫn tĩnh chỉ được chứa chữ thường, số và dấu gạch ngang.',
            'slug.unique' => 'Đường dẫn tĩnh này đã tồn tại.',
        ];
    }

    private function resolveBrandId(): int|string|null
    {
        $brand = $this->route('brand') ?? $this->route('id');

        return $brand instanceof Brand ? $brand->getKey() : $brand;
    }
}

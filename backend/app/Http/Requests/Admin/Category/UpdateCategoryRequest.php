<?php

namespace App\Http\Requests\Admin\Category;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends FormRequest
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
        $categoryId = $this->resolveCategoryId();

        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::notIn(array_filter([$categoryId])),
                Rule::exists('categories', 'id')
                    ->whereNull('deleted_at')
                    ->whereNull('parent_id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($categoryId),
            ],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('parent_id') || ! $this->filled('parent_id')) {
                return;
            }

            $categoryId = $this->resolveCategoryId();
            if ($categoryId === null) {
                return;
            }

            $hasChildren = Category::query()
                ->where('parent_id', $categoryId)
                ->exists();

            if ($hasChildren) {
                $validator->errors()->add(
                    'parent_id',
                    'Không thể chọn danh mục cha vì danh mục này đang có danh mục con.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'parent_id' => 'danh mục cha',
            'name' => 'tên danh mục',
            'slug' => 'đường dẫn tĩnh',
            'description' => 'mô tả',
            'image' => 'hình ảnh',
            'sort_order' => 'thứ tự hiển thị',
            'is_featured' => 'nổi bật',
            'is_active' => 'trạng thái hiển thị',
            'meta_title' => 'tiêu đề SEO',
            'meta_description' => 'mô tả SEO',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.not_in' => 'Danh mục không thể là danh mục cha của chính nó.',
            'parent_id.exists' => 'Danh mục cha không tồn tại hoặc không phải danh mục cấp 1.',
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.max' => 'Tên danh mục không được vượt quá :max ký tự.',
            'slug.regex' => 'Đường dẫn tĩnh chỉ được chứa chữ thường, số và dấu gạch ngang.',
            'slug.unique' => 'Đường dẫn tĩnh này đã tồn tại.',
            'sort_order.integer' => 'Thứ tự hiển thị phải là số nguyên.',
            'sort_order.min' => 'Thứ tự hiển thị phải lớn hơn hoặc bằng :min.',
        ];
    }

    private function resolveCategoryId(): int|string|null
    {
        $category = $this->route('category') ?? $this->route('id');

        return $category instanceof Category ? $category->getKey() : $category;
    }
}

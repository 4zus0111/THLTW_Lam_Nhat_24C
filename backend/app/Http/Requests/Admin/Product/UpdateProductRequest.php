<?php

namespace App\Http\Requests\Admin\Product;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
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
        $productId = $this->resolveProductId();

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'brand_id' => [
                'nullable',
                'integer',
                Rule::exists('brands', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($productId),
            ],
            'sku' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($productId),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'lt:price'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'specifications' => ['nullable', 'array'],
            'specifications.*.label' => ['required', 'string', 'max:255'],
            'specifications.*.value' => ['required', 'string', 'max:500'],
            'images' => ['nullable', 'array'],
            'images.*.path' => ['required', 'string', 'max:255'],
            'images.*.alt' => ['nullable', 'string', 'max:255'],
            'images.*.is_primary' => ['sometimes', 'boolean'],
            'images.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $images = $this->input('images');
            if (! is_array($images) || $images === []) {
                return;
            }

            $primaryCount = collect($images)
                ->filter(fn (mixed $image): bool => is_array($image) && filter_var($image['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN))
                ->count();

            if ($primaryCount > 1) {
                $validator->errors()->add('images', 'Chỉ được chọn duy nhất 1 ảnh đại diện chính cho sản phẩm.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'danh mục',
            'brand_id' => 'thương hiệu',
            'name' => 'tên sản phẩm',
            'slug' => 'đường dẫn tĩnh',
            'sku' => 'mã SKU',
            'short_description' => 'mô tả ngắn',
            'description' => 'mô tả chi tiết',
            'price' => 'giá bán',
            'sale_price' => 'giá khuyến mãi',
            'stock' => 'tồn kho',
            'low_stock_threshold' => 'ngưỡng cảnh báo tồn kho',
            'warranty_months' => 'thời gian bảo hành',
            'specifications' => 'thông số kỹ thuật',
            'specifications.*.label' => 'tên thông số',
            'specifications.*.value' => 'giá trị thông số',
            'images' => 'hình ảnh sản phẩm',
            'images.*.path' => 'đường dẫn hình ảnh',
            'images.*.alt' => 'mô tả hình ảnh',
            'images.*.is_primary' => 'ảnh chính',
            'images.*.sort_order' => 'thứ tự ảnh',
            'is_featured' => 'sản phẩm nổi bật',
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
            'category_id.required' => 'Vui lòng chọn danh mục sản phẩm.',
            'category_id.exists' => 'Danh mục đã chọn không tồn tại.',
            'brand_id.exists' => 'Thương hiệu đã chọn không tồn tại.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'slug.regex' => 'Đường dẫn tĩnh chỉ được chứa chữ thường, số và dấu gạch ngang.',
            'slug.unique' => 'Đường dẫn tĩnh này đã tồn tại.',
            'sku.required' => 'Vui lòng nhập mã SKU.',
            'sku.unique' => 'Mã SKU này đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá bán.',
            'price.integer' => 'Giá bán phải là số nguyên.',
            'price.min' => 'Giá bán phải lớn hơn hoặc bằng :min.',
            'sale_price.integer' => 'Giá khuyến mãi phải là số nguyên.',
            'sale_price.min' => 'Giá khuyến mãi phải lớn hơn hoặc bằng :min.',
            'sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá bán.',
            'specifications.*.label.required' => 'Vui lòng nhập tên thông số kỹ thuật.',
            'specifications.*.value.required' => 'Vui lòng nhập giá trị thông số kỹ thuật.',
            'images.*.path.required' => 'Vui lòng cung cấp đường dẫn hình ảnh.',
        ];
    }

    private function resolveProductId(): int|string|null
    {
        $product = $this->route('product') ?? $this->route('id');

        return $product instanceof Product ? $product->getKey() : $product;
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidImageMime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('products.update');
    }

    public function rules(): array
    {
        $id = $this->route('product')->id;

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('productos', 'codigo')->ignore($id)],
            'name' => 'required|string|max:200',
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('productos', 'slug')->ignore($id)],
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:10000',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'cost' => 'nullable|numeric|min:0',
            // El stock no se edita desde acá: se mueve con compras, ventas y
            // ajustes, y cada movimiento queda en el kardex.
            'min_stock' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:20',
            'category_id' => 'nullable|exists:categorias,id',
            'brand_id' => 'nullable|exists:marcas,id',
            'is_featured' => 'boolean',
            'requires_serial' => 'boolean',
            'warranty_months' => 'nullable|integer|min:0|max:120',
            'is_active' => 'boolean',
            'attributes' => 'array',
            'attributes.*.key' => 'nullable|string|max:100',
            'attributes.*.value' => 'nullable|string|max:255',
            'images' => 'nullable|array|max:8',
            'images.*' => ['image', 'max:4096', new ValidImageMime],
            'remove_image_ids' => 'nullable|array',
            'remove_image_ids.*' => 'integer|exists:producto_imagenes,id',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'requires_serial' => $this->boolean('requires_serial'),
            'warranty_months' => (int) $this->input('warranty_months', 0),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}

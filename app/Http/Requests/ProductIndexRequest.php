<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductIndexRequest extends FormRequest
{
    public const SORTABLE_COLUMNS = ['id', 'name', 'price', 'stock', 'created_at'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', 'max:100'],
            'filter' => ['sometimes', 'array:name,category_id,min_price,max_price,min_stock,max_stock'],
            'filter.name' => ['sometimes', 'string', 'max:255'],
            'filter.category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'filter.min_price' => ['sometimes', 'numeric', 'min:0'],
            'filter.max_price' => ['sometimes', 'numeric', 'min:0'],
            'filter.min_stock' => ['sometimes', 'integer', 'min:0'],
            'filter.max_stock' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * Validate the requested sort columns against the allowed list.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sort = $this->input('sort');

                if (! is_string($sort)) {
                    return;
                }

                foreach (explode(',', $sort) as $column) {
                    $column = str_starts_with($column, '-') ? substr($column, 1) : $column;

                    if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
                        $validator->errors()->add('sort', 'The sort field contains an unsupported column.');

                        return;
                    }
                }
            },
        ];
    }
}

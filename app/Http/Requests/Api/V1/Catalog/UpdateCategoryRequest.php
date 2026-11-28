<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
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
        /** @var Category $category */
        $category = $this->route('category');

        $isActive = $this->has('is_active')
            ? $this->boolean('is_active')
            : (bool)$category->is_active;

        $parentRule = Rule::exists('categories', 'id')
            ->whereNull('deleted_at');

        if ($isActive) {
            $parentRule->where('is_active', true);
        }

        return [
            'parent_id'   => [
                'sometimes',
                'nullable',
                'integer',
                $parentRule,
                function (string $attribute, mixed $value, \Closure $fail) use ($category): void {
                    if ($value === null) {
                        return;
                    }

                    $parents = Category::query()->pluck('parent_id', 'id');

                    $parentId = (int)$value;

                    while ($parentId !== 0) {
                        if ($parentId === $category->id) {
                            $fail('A category cannot be moved into its own descendant.');

                            return;
                        }

                        $parentId = (int)($parents->get($parentId) ?? 0);
                    }
                },
            ],
            'name'        => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active'   => [
                'sometimes',
                'boolean',
                function (string $attribute, mixed $value, \Closure $fail) use ($category): void {
                    if (!filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        return;
                    }

                    $parentId = $this->input('parent_id', $category->parent_id);

                    if (
                        $parentId !== null
                        && !Category::query()
                            ->whereKey($parentId)
                            ->where('is_active', true)
                            ->exists()
                    ) {
                        $fail('An active category must have an active parent.');
                    }
                },
            ],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateProjectCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && Gate::allows('manageConfiguration', $project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'categories' => ['nullable', 'array'],
            'categories.*.id' => ['nullable', 'integer'],
            'categories.*.name' => ['required_with:categories', 'string', 'max:100'],
            'categories.*.sort_order' => ['nullable', 'integer'],
            'categories.*.is_active' => ['nullable', 'boolean'],
            'aspects' => ['nullable', 'array'],
            'aspects.*.id' => ['nullable', 'integer'],
            'aspects.*.name' => ['required_with:aspects', 'string', 'max:100'],
            'aspects.*.sort_order' => ['nullable', 'integer'],
            'aspects.*.is_active' => ['nullable', 'boolean'],
        ];
    }
}

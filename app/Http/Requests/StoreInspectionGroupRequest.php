<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreInspectionGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && Gate::allows('manageConfiguration', $project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('inspection_groups', 'name')
                    ->where(fn ($query) => $query->where('project_id', $project instanceof Project ? $project->id : null)),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kelompok wajib diisi.',
            'name.unique' => 'Nama kelompok sudah digunakan di proyek ini.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ];
    }
}

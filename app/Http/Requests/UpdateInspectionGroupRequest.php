<?php

namespace App\Http\Requests;

use App\Models\InspectionGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateInspectionGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group instanceof InspectionGroup && Gate::allows('manageConfiguration', $group->project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $group = $this->route('group');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('inspection_groups', 'name')
                    ->where(fn ($query) => $query->where('project_id', $group instanceof InspectionGroup ? $group->project_id : null))
                    ->ignore($group instanceof InspectionGroup ? $group->getKey() : null),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $group = $this->route('group');

            if (! $group instanceof InspectionGroup || ! $group->is_default) {
                return;
            }

            if ($this->has('name') && trim((string) $this->input('name')) !== 'Umum') {
                $validator->errors()->add('name', 'Kelompok default tidak dapat diubah namanya.');
            }

            if ($this->has('is_active') && ! $this->boolean('is_active')) {
                $validator->errors()->add('is_active', 'Kelompok default tidak dapat dinonaktifkan.');
            }
        });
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

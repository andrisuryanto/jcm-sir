<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateProjectWorkMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && Gate::allows('manageConfiguration', $project);
    }

    public function rules(): array
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return [
            'action' => [
                'nullable',
                'string',
                'in:updated,package_created,package_updated,package_activated,package_deactivated,area_created,area_updated,area_activated,area_deactivated,areas_imported',
            ],
            'work_packages' => ['nullable', 'array'],
            'work_packages.*.id' => ['nullable', 'integer'],
            'work_packages.*.name' => [
                'required_with:work_packages',
                'string',
                'max:150',
                'distinct',
                function (string $attribute, mixed $value, callable $fail) use ($project): void {
                    $index = explode('.', $attribute)[1] ?? null;
                    $id = $this->input("work_packages.{$index}.id");
                    $exists = WorkPackage::query()
                        ->where('project_id', $project?->id)
                        ->where('name', $value)
                        ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
                        ->exists();

                    if ($exists) {
                        $fail('Nama pekerjaan sudah ada.');
                    }
                },
            ],
            'work_packages.*.contractor' => ['nullable', 'string', 'max:150'],
            'work_packages.*.attention_to' => ['nullable', 'string', 'max:150'],
            'work_packages.*.sort_order' => ['nullable', 'integer'],
            'work_packages.*.is_active' => ['nullable', 'boolean'],
            'work_areas' => ['nullable', 'array'],
            'work_areas.*.id' => ['nullable', 'integer'],
            'work_areas.*.name' => [
                'required_with:work_areas',
                'string',
                'max:150',
                'distinct',
                function (string $attribute, mixed $value, callable $fail) use ($project): void {
                    $index = explode('.', $attribute)[1] ?? null;
                    $id = $this->input("work_areas.{$index}.id");
                    $exists = WorkArea::query()
                        ->where('project_id', $project?->id)
                        ->where('name', $value)
                        ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
                        ->exists();

                    if ($exists) {
                        $fail('Area pekerjaan sudah ada.');
                    }
                },
            ],
            'work_areas.*.sort_order' => ['nullable', 'integer'],
            'work_areas.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.in' => 'Aksi master pekerjaan tidak valid.',
            'work_packages.*.name.required_with' => 'Nama pekerjaan wajib diisi.',
            'work_packages.*.name.max' => 'Nama pekerjaan maksimal 150 karakter.',
            'work_packages.*.name.distinct' => 'Nama pekerjaan tidak boleh duplikat.',
            'work_packages.*.contractor.max' => 'Kontraktor maksimal 150 karakter.',
            'work_packages.*.attention_to.max' => 'Perhatian maksimal 150 karakter.',
            'work_areas.*.name.required_with' => 'Area pekerjaan wajib diisi.',
            'work_areas.*.name.max' => 'Area pekerjaan maksimal 150 karakter.',
            'work_areas.*.name.distinct' => 'Area pekerjaan tidak boleh duplikat.',
        ];
    }
}

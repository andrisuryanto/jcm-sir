<?php

namespace App\Http\Requests;

use App\Models\Inspection;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreWorkAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Inspection::class)
            && app(ActiveProjectService::class)->current() !== null;
    }

    public function rules(): array
    {
        $project = app(ActiveProjectService::class)->current();

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('work_areas', 'name')
                    ->where(fn ($query) => $query->where('project_id', $project?->id)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Area pekerjaan wajib diisi.',
            'name.max' => 'Area pekerjaan maksimal 150 karakter.',
            'name.unique' => 'Area pekerjaan dengan nama tersebut sudah ada.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Memo;
use App\Services\ActiveProjectService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreMemoAspectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Memo::class);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $project = app(ActiveProjectService::class)->current();

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('memo_aspects', 'name')
                    ->where(fn ($query) => $query->where('project_id', $project?->id)),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama aspek wajib diisi.',
            'name.unique' => 'Aspek dengan nama tersebut sudah ada.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Services\DocumentNumberService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Project::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('projects', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'number_format' => ['required', 'string', 'max:100'],
            'memo_number_format' => ['required', 'string', 'max:100'],
            'settings.report_title' => ['nullable', 'string', 'max:150'],
            'settings.logo' => ['nullable', 'file', 'image', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $service = app(DocumentNumberService::class);

            foreach (['number_format', 'memo_number_format'] as $field) {
                $pattern = (string) $this->input($field);
                if ($pattern === '') {
                    continue;
                }

                try {
                    $service->assertValidPattern($pattern);
                } catch (InvalidArgumentException $exception) {
                    $validator->errors()->add($field, $exception->getMessage());
                }
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode proyek wajib diisi.',
            'code.unique' => 'Kode proyek sudah digunakan.',
            'name.required' => 'Nama proyek wajib diisi.',
            'number_format.required' => 'Format nomor SIR wajib diisi.',
            'memo_number_format.required' => 'Format nomor memo wajib diisi.',
        ];
    }
}

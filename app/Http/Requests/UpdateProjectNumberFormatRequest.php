<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Services\DocumentNumberService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class UpdateProjectNumberFormatRequest extends FormRequest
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
                try {
                    $service->assertValidPattern((string) $this->input($field));
                } catch (InvalidArgumentException $exception) {
                    $validator->errors()->add($field, $exception->getMessage());
                }
            }
        });
    }
}

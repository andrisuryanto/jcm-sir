<?php

namespace App\Http\Requests;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Services\ProjectSetupService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateApprovalSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && Gate::allows('manageConfiguration', $project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'is_required' => ['required', 'boolean'],
            'approver_role' => ['required', 'string', Rule::in([ProjectRole::ProjectHead->value])],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $project = $this->route('project');

            if (! $project instanceof Project || ! $this->boolean('is_required')) {
                return;
            }

            if (! app(ProjectSetupService::class)->approvalReady($project)) {
                $validator->errors()->add(
                    'is_required',
                    'Tunjuk minimal satu project_head yang memenuhi syarat sebelum mengaktifkan persetujuan.',
                );
            }
        });
    }
}

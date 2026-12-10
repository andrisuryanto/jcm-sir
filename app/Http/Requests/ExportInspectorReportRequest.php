<?php

namespace App\Http\Requests;

use App\Enums\ProjectRole;
use App\Services\ActiveProjectService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportInspectorReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $project = app(ActiveProjectService::class)->current($user);

        return $project !== null && $user->projectRoleFor($project) === ProjectRole::Inspector;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'period' => ['sometimes', 'string', Rule::in(['all', '7d', '30d', 'month'])],
            'group_scope' => ['sometimes', 'string', Rule::in(['mine', 'all'])],
            'group_id' => ['sometimes', 'nullable', 'integer'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'aging' => ['sometimes', 'string', Rule::in(['all', 'lt7', '7to13', 'gte14'])],
        ];
    }
}

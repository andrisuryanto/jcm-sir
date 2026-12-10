<?php

namespace App\Http\Requests;

use App\Models\Inspection;
use App\Models\InspectionGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class MoveInspectionGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inspection = $this->route('inspection');

        return $inspection instanceof Inspection && Gate::allows('moveGroup', $inspection);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', 'exists:inspection_groups,id'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $inspection = $this->route('inspection');
            $groupId = $this->input('group_id');

            if (! $inspection instanceof Inspection || blank($groupId)) {
                return;
            }

            $group = InspectionGroup::query()->find($groupId);

            if ($group === null) {
                return;
            }

            if ($group->project_id !== $inspection->project_id) {
                $validator->errors()->add('group_id', 'Kelompok harus berada di proyek yang sama dengan SIR.');
            } elseif (! $group->is_active) {
                $validator->errors()->add('group_id', 'Kelompok nonaktif tidak dapat menerima SIR.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'group_id.required' => 'Kelompok tujuan wajib dipilih.',
            'group_id.exists' => 'Kelompok tujuan tidak ditemukan.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateMemoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $memo = $this->route('memo');

        return $memo instanceof Memo && Gate::allows('update', $memo);
    }

    protected function prepareForValidation(): void
    {
        $aspectIds = array_values(array_unique(array_map(
            'intval',
            (array) $this->input('aspect_ids', []),
        )));

        if ($aspectIds === [] && $this->filled('aspect_id')) {
            $aspectIds = [(int) $this->input('aspect_id')];
        }

        if ($aspectIds !== []) {
            $this->merge([
                'aspect_id' => $aspectIds[0],
                'aspect_ids' => $aspectIds,
            ]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'intent' => ['sometimes', 'string', Rule::in(['draft', 'submit'])],
            'aspect_id' => ['required', 'integer', 'exists:memo_aspects,id'],
            'aspect_ids' => ['required', 'array', 'min:1'],
            'aspect_ids.*' => ['integer', 'distinct', 'exists:memo_aspects,id'],
            'addressee' => ['required', 'string', 'max:150'],
            'attention_to' => ['nullable', 'string', 'max:150'],
            'work_package_id' => ['nullable', 'integer'],
            'work_name' => ['nullable', 'string', 'max:150'],
            'work_name_needs_review' => ['nullable', 'boolean'],
            'work_area' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'instruction' => ['required', 'string', 'max:5000'],
            'cc' => ['nullable', 'array'],
            'cc.*' => ['string', 'max:50'],
            'deadline_days' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $memo = $this->route('memo');
            $aspectIds = array_map('intval', (array) $this->input('aspect_ids', []));

            if (! $memo instanceof Memo || $aspectIds === []) {
                return;
            }

            $validAspects = $memo->project->aspects()
                ->whereIn('id', $aspectIds)
                ->where('is_active', true)
                ->count();

            if ($validAspects !== count($aspectIds)) {
                $validator->errors()->add('aspect_ids', 'Aspek tidak valid untuk proyek ini.');
            }

            $workPackageId = $this->input('work_package_id');
            if (blank($workPackageId)) {
                if (blank($this->input('work_name'))) {
                    $validator->errors()->add('work_name', 'Nama pekerjaan wajib diisi.');
                }
            } elseif (! $memo->project->workPackages()->whereKey($workPackageId)->exists()) {
                $validator->errors()->add('work_package_id', 'Paket pekerjaan tidak valid untuk proyek ini.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'aspect_id.required' => 'Aspek memo wajib dipilih.',
            'aspect_ids.required' => 'Aspek memo wajib dipilih.',
            'aspect_ids.min' => 'Pilih minimal satu aspek memo.',
            'addressee.required' => 'Kepada Yth wajib diisi.',
            'work_name.required' => 'Nama pekerjaan wajib diisi.',
            'work_package_id.integer' => 'Paket pekerjaan tidak valid.',
            'work_area.required' => 'Area pekerjaan wajib diisi.',
            'body.required' => 'Uraian temuan wajib diisi.',
            'instruction.required' => 'Instruksi untuk kontraktor wajib diisi.',
            'deadline_days.required' => 'Batas tindak lanjut wajib diisi.',
        ];
    }
}

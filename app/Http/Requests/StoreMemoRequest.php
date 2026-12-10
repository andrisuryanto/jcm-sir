<?php

namespace App\Http\Requests;

use App\Enums\InspectionStatus;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\Memo;
use App\Services\ActiveProjectService;
use App\Services\InspectionGroupService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreMemoRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'intent' => ['sometimes', 'string', Rule::in(['draft', 'submit'])],
            'inspection_id' => ['required', 'integer', 'exists:inspections,id'],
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
            'issued_at' => ['nullable', 'date'],
            'source_photo_ids' => ['nullable', 'array'],
            'source_photo_ids.*' => ['integer', 'exists:inspection_photos,id'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function authorize(): bool
    {
        return Gate::allows('create', Memo::class);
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

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $project = app(ActiveProjectService::class)->current($this->user());
            $inspectionId = $this->input('inspection_id');

            if ($project === null || blank($inspectionId)) {
                return;
            }

            $inspection = Inspection::query()->find($inspectionId);
            if ($inspection === null) {
                return;
            }

            if ($inspection->project_id !== $project->id) {
                $validator->errors()->add('inspection_id', 'SIR tidak valid untuk proyek aktif.');
            } elseif ($inspection->status !== InspectionStatus::Open) {
                $validator->errors()->add('inspection_id', 'Memo hanya dapat dibuat dari SIR berstatus Open.');
            } elseif (! app(InspectionGroupService::class)->canManage($this->user(), $inspection)) {
                $validator->errors()->add('inspection_id', 'Anda tidak mengelola kelompok SIR ini.');
            }

            $aspectIds = array_map('intval', (array) $this->input('aspect_ids', []));
            if ($aspectIds !== []) {
                $validAspects = $project->aspects()
                    ->whereIn('id', $aspectIds)
                    ->where('is_active', true)
                    ->count();

                if ($validAspects !== count($aspectIds)) {
                    $validator->errors()->add('aspect_ids', 'Aspek tidak valid untuk proyek aktif.');
                }
            }

            $workPackageId = $this->input('work_package_id');
            if (blank($workPackageId)) {
                if (blank($this->input('work_name'))) {
                    $validator->errors()->add('work_name', 'Nama pekerjaan wajib diisi.');
                }
            } elseif (! $project->workPackages()->whereKey($workPackageId)->exists()) {
                $validator->errors()->add('work_package_id', 'Paket pekerjaan tidak valid untuk proyek aktif.');
            }

            $sourceIds = array_values(array_unique(array_map('intval', (array) $this->input('source_photo_ids', []))));
            if ($sourceIds !== []) {
                $matched = InspectionPhoto::query()
                    ->where('inspection_id', $inspection->id)
                    ->whereIn('id', $sourceIds)
                    ->count();

                if ($matched !== count($sourceIds)) {
                    $validator->errors()->add('source_photo_ids', 'Foto sumber harus berasal dari SIR yang dipilih.');
                }
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'inspection_id.required' => 'SIR sumber wajib dipilih.',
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
            'deadline_days.min' => 'Batas tindak lanjut minimal 1 hari.',
            'photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran foto maksimal 10 MB.',
        ];
    }
}

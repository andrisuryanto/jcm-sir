<?php

namespace App\Http\Requests;

use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Services\ActiveProjectService;
use App\Services\InspectionGroupService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // BP-10 + peran per proyek: pakai proyek aktif dari sesi, bukan proyek pertama.
        if (! Gate::allows('create', Inspection::class)) {
            return false;
        }

        $needsProjectCheck = $this->filled('category_id')
            || $this->filled('work_package_id')
            || $this->filled('work_area_id')
            || $this->filled('group_id');

        if (! $needsProjectCheck) {
            return true;
        }

        $project = app(ActiveProjectService::class)->current($user);

        if ($project === null) {
            return false;
        }

        if ($this->filled('category_id')
            && ! $project->categories()->whereKey($this->input('category_id'))->where('is_active', true)->exists()) {
            return false;
        }

        if ($this->filled('work_package_id')
            && ! $project->workPackages()->whereKey($this->input('work_package_id'))->where('is_active', true)->exists()) {
            return false;
        }

        if ($this->filled('work_area_id')
            && ! $project->workAreas()->whereKey($this->input('work_area_id'))->where('is_active', true)->exists()) {
            return false;
        }

        if ($this->filled('group_id')
            && ! app(InspectionGroupService::class)->groupsFor($user, $project)->contains('id', (int) $this->input('group_id'))) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $project = app(ActiveProjectService::class)->current($this->user());
        $groupCount = $project !== null
            ? app(InspectionGroupService::class)->groupsFor($this->user(), $project)->count()
            : 0;

        return [
            'group_id' => [$groupCount > 1 ? 'required' : 'nullable', 'integer', 'exists:inspection_groups,id'],
            'category_id' => ['required', 'integer', 'exists:inspection_categories,id'],
            'inspector_name' => ['required', 'string', 'max:100'],
            'inspector_position' => ['nullable', 'string', 'max:100'],
            'inspected_at' => ['required', 'date', 'before_or_equal:'.now()->addMinutes(5)->toDateTimeString()],
            'work_package_id' => ['required', 'integer', 'exists:work_packages,id'],
            'work_area_id' => ['required', 'integer', 'exists:work_areas,id'],
            'description' => ['required', 'string', 'max:5000'],
            'follow_up' => ['nullable', 'string', 'max:5000'],
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $project = app(ActiveProjectService::class)->current($this->user());
            $groupId = $this->input('group_id');

            if ($project === null || blank($groupId)) {
                return;
            }

            $group = InspectionGroup::query()->find($groupId);
            $allowed = app(InspectionGroupService::class)
                ->groupsFor($this->user(), $project)
                ->contains('id', (int) $groupId);

            if ($group === null || $group->project_id !== $project->id || ! $group->is_active || ! $allowed) {
                $validator->errors()->add('group_id', 'Kelompok SIR tidak valid untuk proyek aktif.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'group_id.required' => 'Kelompok SIR wajib dipilih.',
            'group_id.exists' => 'Kelompok SIR tidak ditemukan.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak valid.',
            'inspector_name.required' => 'Nama inspector wajib diisi.',
            'inspector_name.max' => 'Nama inspector maksimal 100 karakter.',
            'inspected_at.required' => 'Tanggal inspeksi wajib diisi.',
            'inspected_at.date' => 'Format tanggal tidak valid.',
            'inspected_at.before_or_equal' => 'Tanggal inspeksi tidak boleh di masa depan.',
            'work_package_id.required' => 'Nama pekerjaan wajib dipilih.',
            'work_package_id.exists' => 'Nama pekerjaan tidak valid.',
            'work_area_id.required' => 'Area pekerjaan wajib dipilih.',
            'work_area_id.exists' => 'Area pekerjaan tidak valid.',
            'description.required' => 'Uraian temuan wajib diisi.',
            'description.max' => 'Uraian temuan maksimal 5000 karakter.',
            'photos.required' => 'Minimal 1 foto wajib diunggah.',
            'photos.min' => 'Minimal 1 foto wajib diunggah.',
            'photos.max' => 'Maksimal 5 foto per temuan.',
            'photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran foto maksimal 10 MB.',
            'captions.*.max' => 'Keterangan foto maksimal 200 karakter.',
        ];
    }
}

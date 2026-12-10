<?php

namespace App\Http\Requests;

use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && Gate::allows('manageMembers', $project);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nrp')) {
            $this->merge(['nrp' => User::normalizeNrp((string) $this->input('nrp'))]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'nrp' => [
                'required',
                'string',
                'max:30',
                Rule::unique('users', 'nrp')->ignore($target->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($target->id),
            ],
            'job_title_level' => [
                'nullable',
                'integer',
                'min:'.User::MIN_PROJECT_JOB_LEVEL,
                'max:'.User::MAX_PROJECT_JOB_LEVEL,
            ],
            'leadership_role' => ['nullable', 'string', Rule::in(LeadershipRole::values())],
            'role' => ['required', 'string', Rule::in(ProjectRole::values())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! $this->filled('job_title_level')) {
                if ($this->filled('leadership_role')) {
                    $validator->errors()->add('leadership_role', 'Peran kepemimpinan hanya untuk jabatan level 3.');
                }

                return;
            }

            $level = (int) $this->input('job_title_level');

            if ($this->filled('leadership_role') && $level !== User::MIN_PROJECT_JOB_LEVEL) {
                $validator->errors()->add('leadership_role', 'Peran kepemimpinan hanya untuk jabatan level 3.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nrp.required' => 'NRP wajib diisi.',
            'nrp.unique' => 'NRP sudah dipakai akun lain.',
            'name.required' => 'Nama wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'job_title_level.min' => 'Jabatan level 1–2 tidak boleh menjadi personel proyek.',
            'job_title_level.max' => 'Level jabatan maksimal 4 (karyawan biasa).',
            'role.required' => 'Peran proyek wajib dipilih.',
            'role.in' => 'Peran proyek tidak dikenal.',
        ];
    }
}

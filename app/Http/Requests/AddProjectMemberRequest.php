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

class AddProjectMemberRequest extends FormRequest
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
        $existingUser = $this->existingUserByNrp();
        $emailRule = Rule::unique('users', 'email');

        if ($existingUser !== null) {
            $emailRule->ignore($existingUser->id);
        }

        return [
            'nrp' => ['required', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in(ProjectRole::values())],
            'leadership_role' => ['nullable', 'string', Rule::in(LeadershipRole::values())],
            'position_title' => ['nullable', 'string', 'max:100'],
            'job_title_level' => [
                'nullable',
                'integer',
                'min:'.User::MIN_PROJECT_JOB_LEVEL,
                'max:'.User::MAX_PROJECT_JOB_LEVEL,
            ],
            'email' => ['nullable', 'email', 'max:150', $emailRule],
            'confirm_existing' => ['nullable', 'boolean'],
            'confirm_other_project' => ['nullable', 'boolean'],
        ];
    }

    private function existingUserByNrp(): ?User
    {
        $nrp = $this->input('nrp');

        if (! is_string($nrp) || $nrp === '') {
            return null;
        }

        return User::query()->where('nrp', User::normalizeNrp($nrp))->first();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $nrp = User::normalizeNrp((string) $this->input('nrp'));
            $existingUser = User::query()->where('nrp', $nrp)->first();

            if ($existingUser === null && blank($this->input('name'))) {
                $validator->errors()->add('name', 'Nama wajib diisi untuk akun baru.');
            }

            if ($existingUser !== null && ! $existingUser->canBeProjectMember()) {
                $validator->errors()->add('nrp', 'Jabatan level 1–2 tidak boleh menjadi personel proyek.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nrp.required' => 'NRP wajib diisi.',
            'job_title_level.min' => 'Jabatan level 1–2 tidak boleh menjadi personel proyek.',
            'job_title_level.max' => 'Level jabatan maksimal 4 (karyawan biasa).',
        ];
    }
}

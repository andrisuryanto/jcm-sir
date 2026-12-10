<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignProjectAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Project::class);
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
        return [
            'nrp' => ['required', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'position_title' => ['nullable', 'string', 'max:100'],
            'job_title_level' => [
                'nullable',
                'integer',
                'min:'.User::MIN_PROJECT_JOB_LEVEL,
                'max:'.User::MAX_PROJECT_JOB_LEVEL,
            ],
        ];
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
                $validator->errors()->add('nrp', 'Jabatan level 1–2 tidak boleh menjadi Admin Proyek.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'job_title_level.min' => 'Jabatan level 1–2 tidak boleh menjadi Admin Proyek.',
            'job_title_level.max' => 'Level jabatan maksimal 4 (karyawan biasa).',
        ];
    }
}

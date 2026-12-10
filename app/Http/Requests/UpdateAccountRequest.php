<?php

namespace App\Http\Requests;

use App\Enums\LeadershipRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($target->id),
            ],
            'job_title_level' => ['nullable', 'integer', 'min:1', 'max:'.User::MAX_PROJECT_JOB_LEVEL],
            'leadership_role' => ['nullable', 'string', Rule::in(LeadershipRole::values())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'job_title_level.max' => 'Level jabatan maksimal 4 (karyawan biasa).',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('job_title_level')) {
                return;
            }

            /** @var User $target */
            $target = $this->route('user');
            $level = (int) $this->input('job_title_level');

            if (! User::jobLevelAllowsProjectMembership($level) && $target->projects()->exists()) {
                $validator->errors()->add('job_title_level', 'Personel proyek tidak boleh diberi jabatan level 1–2.');
            }

            if ($this->filled('leadership_role') && $level !== User::MIN_PROJECT_JOB_LEVEL) {
                $validator->errors()->add('leadership_role', 'Peran kepemimpinan hanya untuk jabatan level 3.');
            }
        });
    }
}

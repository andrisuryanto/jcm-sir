<?php

namespace App\Http\Requests;

use App\Models\InspectionGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SyncInspectionGroupMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group instanceof InspectionGroup && Gate::allows('manageConfiguration', $group->project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $group = $this->route('group');
            $userIds = array_values(array_unique(array_map('intval', (array) $this->input('user_ids', []))));

            if (! $group instanceof InspectionGroup || $userIds === []) {
                return;
            }

            $memberCount = $group->project->users()->whereKey($userIds)->count();

            if ($memberCount !== count($userIds)) {
                $validator->errors()->add('user_ids', 'Semua anggota kelompok harus menjadi personel proyek yang sama.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'user_ids.required' => 'Daftar anggota wajib dikirim.',
            'user_ids.*.exists' => 'Anggota tidak ditemukan.',
        ];
    }
}

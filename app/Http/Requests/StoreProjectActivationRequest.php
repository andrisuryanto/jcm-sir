<?php

namespace App\Http\Requests;

use App\Enums\ProjectActivationRequestStatus;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $projectCode = $this->input('project_code');
        $requesterNrp = $this->input('requester_nrp');
        $requesterName = $this->input('requester_name');

        $this->merge([
            'project_code' => is_string($projectCode) ? trim($projectCode) : $projectCode,
            'requester_nrp' => is_string($requesterNrp)
                ? User::normalizeNrp($requesterNrp)
                : $requesterNrp,
            'requester_name' => is_string($requesterName) ? trim($requesterName) : $requesterName,
        ]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'project_code' => [
                'required',
                'string',
                'size:3',
                'regex:/^\d{3}$/',
                Rule::unique('projects', 'code'),
                Rule::unique('project_activation_requests', 'project_code')
                    ->where('status', ProjectActivationRequestStatus::Pending->value),
            ],
            'requester_nrp' => ['required', 'string', 'max:30'],
            'requester_name' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'project_code.required' => 'Kode proyek (PKP) wajib diisi.',
            'project_code.size' => 'Kode proyek (PKP) harus tepat 3 digit angka.',
            'project_code.regex' => 'Kode proyek (PKP) harus tepat 3 digit angka.',
            'project_code.unique' => 'Kode proyek ini sudah terdaftar atau sudah memiliki pengajuan yang belum diproses.',
            'requester_nrp.required' => 'NRP pengaju wajib diisi.',
            'requester_name.required' => 'Nama pengaju wajib diisi.',
        ];
    }
}

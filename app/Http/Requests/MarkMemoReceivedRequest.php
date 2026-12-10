<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class MarkMemoReceivedRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'received_at' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
        ];
    }

    public function authorize(): bool
    {
        return Gate::allows('markReceived', $this->route('memo'));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'received_at.required' => 'Tanggal diterima wajib diisi.',
            'received_at.date' => 'Format tanggal tidak valid.',
            'received_at.before_or_equal' => 'Tanggal diterima tidak boleh di masa depan.',
        ];
    }
}

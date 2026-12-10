<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RejectMemoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $memo = $this->route('memo');

        return $memo instanceof Memo && Gate::allows('reject', $memo);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'decision_note' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'decision_note.required' => 'Catatan penolakan wajib diisi.',
            'decision_note.max' => 'Catatan penolakan maksimal 1000 karakter.',
        ];
    }
}

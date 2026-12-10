<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CloseMemoRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'closing_note' => ['nullable', 'string', 'max:2000'],
            'close_inspection' => ['nullable', 'boolean'],
            'evidence' => ['required', 'array', 'min:1', 'max:5'],
            'evidence.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function authorize(): bool
    {
        $memo = $this->route('memo');

        if (! $memo instanceof Memo || ! Gate::allows('close', $memo)) {
            return false;
        }

        return ! $this->boolean('close_inspection')
            || ($memo->inspection !== null && Gate::allows('close', $memo->inspection));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'evidence.required' => 'Minimal 1 foto bukti wajib diunggah.',
            'evidence.min' => 'Minimal 1 foto bukti wajib diunggah.',
            'evidence.max' => 'Maksimal 5 foto bukti.',
            'evidence.*.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WebP.',
            'evidence.*.max' => 'Ukuran foto bukti maksimal 10 MB.',
        ];
    }
}

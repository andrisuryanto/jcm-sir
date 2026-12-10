<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SubmitMemoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $memo = $this->route('memo');

        return $memo instanceof Memo && Gate::allows('submit', $memo);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}

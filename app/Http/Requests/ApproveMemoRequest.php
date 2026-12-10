<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ApproveMemoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $memo = $this->route('memo');

        return $memo instanceof Memo && Gate::allows('approve', $memo);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

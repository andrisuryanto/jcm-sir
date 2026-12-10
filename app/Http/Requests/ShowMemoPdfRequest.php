<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ShowMemoPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        $memo = $this->route('memo');

        return $memo instanceof Memo && Gate::allows('view', $memo);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'mode' => ['sometimes', 'string', Rule::in(['draft', 'final'])],
            'preview' => ['sometimes', 'boolean'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $memo = $this->route('memo');

            if ($memo instanceof Memo && $this->input('mode') === 'final' && ! $memo->isPublished()) {
                $validator->errors()->add('mode', 'PDF final hanya tersedia untuk memo yang sudah terbit.');
            }
        });
    }
}

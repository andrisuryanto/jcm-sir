<?php

namespace App\Http\Requests;

use App\Models\Memo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CancelMemoSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $memo = $this->route('memo');

        return $memo instanceof Memo && Gate::allows('cancelSubmission', $memo);
    }
}

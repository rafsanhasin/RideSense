<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteGroupMemberRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id' => ['required_without:phone', 'integer', Rule::exists('users', 'id')],
            'phone'   => ['required_without:user_id', 'string'],
        ];
    }
}

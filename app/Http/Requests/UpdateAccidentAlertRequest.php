<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccidentAlertRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['confirmed', 'false_alarm', 'auto_resolved'])],
            'contacted_emergency_contact_id' => [
                'nullable',
                Rule::exists('emergency_contacts', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }
}

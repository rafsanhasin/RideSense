<?php


namespace App\Http\Requests;


use Illuminate\Foundation\Http\FormRequest;

class UpdateEmergencyContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => ['sometimes', 'required', 'string', 'max:100'],
            'phone'        => ['sometimes', 'required', 'digits:11', 'regex:/^\d{2}[13456789]\d{8}$/'],
            'relationship' => ['nullable', 'string', 'max:50'],
            'is_primary'   => ['sometimes', 'boolean'],
        ];
    }

    public function messages()
    {
        return [
            'phone.regex' => 'The phone number must be exactly 11 digits and contain a valid operator code.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EndTripRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'dest_lat'     => ['nullable', 'numeric', 'between:-90,90'],
            'dest_lng'     => ['nullable', 'numeric', 'between:-180,180'],
            'dest_address' => ['nullable', 'string', 'max:255'],
        ];
    }
}

<?php

namespace App\Http\Requests\Signature;

use Illuminate\Foundation\Http\FormRequest;

class CreateSignatureRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'drawing' => ['nullable', 'json', 'max:1000000'],
            'capture_date' => ['nullable', 'date'],
            'image' => ['required', 'image', 'mimes:jpeg,png', 'max:20480'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png', 'max:20480'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => 'Signature name must not exceed 255 characters.',
            'description.max' => 'Description must not exceed 1000 characters.',
            'image.required' => 'Signature image is required.',
            'image.image' => 'File must be an image.',
            'image.mimes' => 'Image must be a file of type: jpeg, png.',
            'image.max' => 'Image must not be larger than 20MB.',
        ];
    }
}

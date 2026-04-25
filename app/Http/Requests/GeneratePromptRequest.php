<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GeneratePromptRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => [
            'required',
            'file', // Дозволяємо будь-який файл
            'max:10240', // 10MB (те, що ми налаштували в Herd)
        ]
        ];
    }
    public function messages(): array
    {
        return [
            'image.required' => 'Image is required',
            'image.file' => 'Image must be a file',
            'image.image' => 'Image must be an image',
            'image.mimes' => 'Image must be a valid image format',
            'image.max' => 'Image must be less than 10MB',
            'image.min' => 'Image must be at least 100x100 pixels',
            'image.dimensions' => 'Image must be between 100x100 and 10000x10000 pixels',
        ];
    }
}

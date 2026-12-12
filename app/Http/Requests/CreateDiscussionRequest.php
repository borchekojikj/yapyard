<?php

namespace App\Http\Requests;

use App\Support\Photos;
use Illuminate\Foundation\Http\FormRequest;

class CreateDiscussionRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'photo' => $this->photoRules(),
            'desc' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function photoRules(): array
    {
        return ['required', ...Photos::rules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Choose a photo.',
            'category_id.required' => 'Pick a category.',
        ] + Photos::messages('photo');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['desc' => 'description', 'category_id' => 'category'];
    }
}

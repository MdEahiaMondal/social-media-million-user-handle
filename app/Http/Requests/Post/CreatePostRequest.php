<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class CreatePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content_text' => ['nullable', 'string', 'max:5000'],
            'content_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:5120'], // 5MB
            'visibility' => ['nullable', 'in:public,private'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'content_image.image' => 'File must be an image',
            'content_image.mimes' => 'Image must be jpg, jpeg, png, or gif',
            'content_image.max' => 'Image must not exceed 5MB',
            'visibility.in' => 'Visibility must be either public or private',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!$this->content_text && !$this->hasFile('content_image')) {
                $validator->errors()->add('content', 'Post must have either text or image content');
            }
        });
    }
}

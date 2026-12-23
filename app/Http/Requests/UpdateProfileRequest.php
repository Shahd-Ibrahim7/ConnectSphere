<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null; // always edits the signed-in user's own profile
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'bio' => ['nullable', 'string', 'max:280'],
            'location' => ['nullable', 'string', 'max:100'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }
}

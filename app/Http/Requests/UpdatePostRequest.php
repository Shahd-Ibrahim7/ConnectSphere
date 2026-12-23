<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePostRequest extends FormRequest
{
    /** Ownership is checked by the PostPolicy in the controller. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:'.StorePostRequest::MAX_BODY],
            'visibility' => ['required', Rule::in(['public', 'friends'])],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $post = $this->route('post');
            $keepsImage = $post && $post->images()->exists() && ! $this->boolean('remove_image');
            if (trim((string) $this->input('body')) === '' && ! $this->hasFile('image') && ! $keepsImage) {
                $v->errors()->add('body', 'A post needs some text or a photo.');
            }
        }];
    }
}

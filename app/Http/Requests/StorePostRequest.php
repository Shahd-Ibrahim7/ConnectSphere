<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePostRequest extends FormRequest
{
    public const MAX_BODY = 2000;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Post::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:'.self::MAX_BODY],
            'visibility' => ['required', Rule::in(['public', 'friends'])],
            // SVG is excluded on purpose: it can carry scripts
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if (trim((string) $this->input('body')) === '' && ! $this->hasFile('image')) {
                $v->errors()->add('body', 'Write something or attach a photo.');
            }
        }];
    }
}

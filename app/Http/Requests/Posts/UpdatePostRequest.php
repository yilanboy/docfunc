<?php

declare(strict_types=1);

namespace App\Http\Requests\Posts;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePostRequest extends FormRequest
{
    public const int BODY_MAX_CHARACTER = 20_000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'min:4', 'max:50'],
            'category_id'     => ['required', 'numeric', 'exists:categories,id'],
            'cover_image_url' => ['nullable', 'string'],
            'is_private'      => ['boolean'],
            'tags'            => ['nullable', 'string'],
            'body'            => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required'       => '請填寫標題',
            'title.min'            => '標題至少 4 個字元',
            'title.max'            => '標題至多 50 個字元',
            'category_id.required' => '請選擇文章分類',
            'category_id.numeric'  => '分類資料錯誤',
            'category_id.exists'   => '分類不存在',
            'body.required'        => '請填寫文章內容',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('body')) {
                    return;
                }

                $plain = preg_replace('/[\r\n]/u', '', strip_tags($this->string('body')->value())) ?? '';

                if ($plain === '') {
                    $validator->errors()->add('body', '請填寫文章內容');
                } elseif (mb_strlen($plain) < 500) {
                    $validator->errors()->add('body', '文章內容至少 500 個字元');
                } elseif (mb_strlen($plain) > self::BODY_MAX_CHARACTER) {
                    $validator->errors()->add('body', '文章內容字數已超過 '.self::BODY_MAX_CHARACTER.' 個字元');
                }
            },
        ];
    }
}

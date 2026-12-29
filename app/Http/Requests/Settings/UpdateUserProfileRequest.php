<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User && ($this->user()?->can('update', $user) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9\-\_]+$/u',
                'between:3,25',
                Rule::unique('users', 'name')->ignore($user->id),
            ],
            'introduction' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'    => '請填寫會員名稱',
            'name.string'      => '會員名稱必須為字串',
            'name.regex'       => '會員名稱只支持英文、數字、橫槓和底線',
            'name.between'     => '會員名稱必須介於 3 - 25 個字元之間。',
            'name.unique'      => '會員名稱已被使用，請重新填寫',
            'introduction.max' => '個人簡介至多 120 個字元',
        ];
    }
}

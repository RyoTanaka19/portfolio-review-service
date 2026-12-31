<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    // メールアドレスは、大文字で入力されても小文字にそろえる
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower($this->email)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // プロフィール画像（任意、画像ファイル、2MBまで）
            'profile_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            // 今の画像を外すとき
            'delete_profile_image' => ['sometimes', 'boolean'],
            'git_url' => ['nullable', 'url', 'max:255']
        ];
    }

    public function messages(): array
    {
        return [
            'git_url.url' => 'GitHub URL は、https:// から始まる正しいURLを入力してください。',
            'git_url.max' => 'GitHub URL は 255 文字以下で入力してください。',
            'profile_image.max' => '2MBまでの画像を選んでください',
            'profile_image.*' => 'JPEG・PNGの画像（2MBまで）を選んでください',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    /**
     * だれでも送れる（ログインできなくて困っている人も使うため）
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // メールの宛名に使うため、改行は入れられないようにする
            'name' => ['required', 'string', 'max:50', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'お名前',
            'email' => 'メールアドレス',
            'message' => 'お問い合わせ内容',
        ];
    }
}

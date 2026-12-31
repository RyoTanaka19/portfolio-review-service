<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class PortfolioRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 新規作成はログインユーザーならOK
        if ($this->isMethod('post')) {
            return auth()->check();
        }

        // 更新の場合は対象ポートフォリオの所有者であること
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $portfolio = $this->route('portfolio'); // route パラメータ名に注意
            return $portfolio && $portfolio->user_id === auth()->id();
        }

        return false;
    }

    /**
     * 作品用として登録されているタグだけを受け付ける
     */
    private function onlyPortfolioTags(string $attribute, mixed $value, Closure $fail): void
    {
        $names = array_unique(array_filter((array) $value, 'is_string'));

        if (Tag::where('type', 'portfolio')->whereIn('name', $names)->count() !== count($names)) {
            $fail('選んだタグは使えません。一覧から選び直してください。');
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
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'service_url' => 'required|url|max:255',
            'service_closed' => 'sometimes|boolean',
            'repository_url' => 'nullable|url|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'remove_image' => 'sometimes|boolean',
            'tags' => ['required', 'array', $this->onlyPortfolioTags(...)],
            'tags.*' => 'string',
        ];
    }

    // エラーの文に出す、欄の名前
    public function attributes(): array
    {
        return [
            'title' => '作品タイトル',
            'description' => '作品説明',
            'service_url' => 'サービスURL',
            'repository_url' => 'リポジトリURL',
            'tags' => 'タグ',
        ];
    }

    public function messages(): array
    {
        return [
            'url' => ':attribute は、https:// から始まる正しいURLを入力してください。',
            'image.max' => '2MBまでの画像を選んでください',
            'image.*' => 'JPEG・PNGの画像（2MBまで）を選んでください',
        ];
    }
}

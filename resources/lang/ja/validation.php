<?php

return [
    'accepted' => ':attribute への同意が必要です。',
    'required' => ':attribute は必須です。',
    'string' => ':attribute は文字列で入力してください。',
    'max' => [
        'string' => ':attribute は :max 文字以下で入力してください。',
    ],
    'min' => [
        'string' => ':attribute は :min 文字以上で入力してください。',
    ],
    'integer' => ':attribute は整数で入力してください。',
    'between' => [
        'numeric' => ':attribute は :min から :max の間で入力してください。',
    ],
    'confirmed' => ':attribute が確認用と一致しません。',
    'email' => ':attribute の形式が正しくありません。',
    'not_regex' => ':attribute に使えない文字が含まれています。',
    'unique' => ':attribute は既に登録されています。',

    // フィールド名 → 表示名（平坦な配列）
    'attributes' => [
        // ユーザー登録フォーム
        'name' => '名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'password_confirmation' => 'パスワード（確認用）',

        // サービス作成フォーム
        'service_name' => 'サービス名',
        'description' => 'サービス概要',
        'target_users' => 'ターゲットユーザー',
        'service_issues' => '悩み・相談したいこと',

        // レビューフォーム
        'comment' => 'コメント',
        'technical' => '技術力',
        'usability' => '使いやすさ',
        'design' => 'デザイン性',
        'user_focus' => 'ユーザー目線',
    ],
];

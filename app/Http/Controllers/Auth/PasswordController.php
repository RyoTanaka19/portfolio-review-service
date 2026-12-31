<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password via AJAX/JSON.
     */
    public function update(Request $request)
    {
        try {
            // 入力値のバリデーション（日本語メッセージ指定）
            $validated = $request->validate([
                'current_password' => ['required', 'current_password'], // 現在のパスワード確認
                'password' => [
                    'required',
                    Password::min(6), // ←6文字以上に設定
                    'confirmed'
                ],
            ], [
                'current_password.current_password' => '現在のパスワードが正しくありません。',
                'current_password.required' => '現在のパスワードを入力してください。',
                'password.required' => '新しいパスワードを入力してください。',
                'password.confirmed' => '新しいパスワードと確認用パスワードが一致しません。',
            ]);

            // パスワードをハッシュ化して更新
            $user = $request->user();
            $remember = $request->hasCookie(Auth::guard('web')->getRecallerName());

            DB::transaction(function () use ($user, $validated) {
                $user->update(['password' => Hash::make($validated['password'])]);
                $user->logoutEverywhere();
            });

            // 今使っている端末だけ、ログインし直した状態にする
            Auth::guard('web')->login($user, $remember);

            // 成功レスポンスを返す
            return response()->json([
                'success' => true,
                'message' => 'パスワードを更新しました',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // バリデーション失敗時
            return response()->json([
                'success' => false,
                'message' => '入力内容にエラーがあります',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            report($e); // 詳しい内容は記録にだけ残す

            // その他のエラー
            return response()->json([
                'success' => false,
                'message' => 'パスワード更新中にエラーが発生しました',
            ], 500);
        }
    }
}

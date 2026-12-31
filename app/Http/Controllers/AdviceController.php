<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\Advice;
use Inertia\Inertia;
use App\Services\AdviceDailyLimit;
use App\Services\AIAdviceException;
use App\Services\AIAdviceService;
use Illuminate\Validation\ValidationException;

class AdviceController extends Controller
{
    // 新しいアドバイス作成フォームを表示
    public function create(AdviceDailyLimit $dailyLimit)
    {
        return Inertia::render('Advices/Create', [
            'remaining' => $dailyLimit->remaining(Auth::id()), // 今日あと何回使えるか
        ]);
    }

    // 新しいアドバイスを保存
    public function store(Request $request, AIAdviceService $aiService, AdviceDailyLimit $dailyLimit)
    {
        try {
            // 文字数の上限は、画面（Advices/Create.jsx）の LIMITS と合わせる
            $validated = $request->validate([
                'service_name' => 'required|string|max:100',
                'description' => 'required|string|max:1000',
                'target_users' => 'required|string|max:200',
                'service_issues' => 'required|string|max:1000',
            ]);
        } catch (ValidationException $e) {
            // バリデーションエラーが発生した場合
            return response()->json([
                'errors' => $e->errors(), // エラーの詳細を返す
            ], 422);
        }

        // 今日の1回分を確保する（上限なら AI を呼ばない）
        $reserved = $dailyLimit->reserve(Auth::id());
        if ($reserved === null) {
            return response()->json([
                'error' => '今日の回数の上限になりました。明日またお試しください。',
                'remaining' => 0,
            ], 429);
        }

        try {
            // サービスクラスを使ってAIからアドバイスを生成
            $adviceText = $aiService->generateAdvice($validated);

            // 新しいアドバイスをデータベースに保存
            Advice::create([
                'user_id' => Auth::id(), // 現在のユーザーID
                'service_name' => $validated['service_name'],
                'service_description' => $validated['description'],
                'target_users' => $validated['target_users'],
                'service_issues' => $validated['service_issues'],
                'ai_advice' => $adviceText, // 生成されたAIアドバイス
            ]);
        } catch (\Throwable $e) {
            // 失敗したときは履歴に残さず、回数にも数えない
            $dailyLimit->release($reserved);

            // AI の失敗は AIAdviceService が記録済み
            if (! $e instanceof AIAdviceException) {
                Log::error('AI相談の保存に失敗しました', ['exception' => $e::class]);
            }

            return response()->json([
                'error' => 'うまく答えられませんでした。時間をおいて、もう一度お試しください。',
                'remaining' => $dailyLimit->remaining(Auth::id()),
            ], 503);
        }

        // 成功レスポンス
        return response()->json([
            'advice' => $adviceText, // 生成されたアドバイス
            'flashMessage' => 'AIからのアドバイスをもらいました', // 成功メッセージ
            'remaining' => $dailyLimit->remaining(Auth::id()),
        ]);
    }

    // ユーザーが作成したアドバイスを一覧表示
    public function index()
    {
        // ログインしているユーザーのアドバイスを最新順に取得
        $advices = Advice::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc') // 作成日時の降順
            ->get();

        // Inertia.jsを使ってデータをフロントエンドに渡す
        return Inertia::render('Advices/Index', [
            'advices' => $advices, // ユーザーのアドバイス一覧
        ]);
    }

    // 特定のアドバイスを削除
    public function destroy($id)
    {
        // 削除するアドバイスをユーザーIDで検索
        $advice = Advice::where('user_id', Auth::id())->find($id);

        // アドバイスが見つからなかった場合
        if (!$advice) {
            return response()->json([
                'error' => 'アドバイスが見つかりませんでした' // エラーメッセージ
            ], 404);
        }

        try {
            // アドバイスの削除処理
            $advice->delete();
            return response()->json(['message' => 'アドバイスを削除しました']); // 成功メッセージ
        } catch (\Exception $e) {
            // 削除中にエラーが発生した場合
            return response()->json([
                'error' => '削除中にエラーが発生しました', // エラーメッセージ
                'exception_message' => $e->getMessage() // 例外の詳細
            ], 500);
        }
    }
}

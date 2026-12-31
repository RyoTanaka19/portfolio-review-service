<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ContactController extends Controller
{
    /** 同じ人が、1分に送れる回数 */
    private const MAX_PER_MINUTE = 3;

    /** 全員の合計で、1日に送れる回数（パスワード再設定のメールの分まで使い切らないようにする） */
    private const MAX_PER_DAY = 50;

    private const TOTAL_KEY = 'contact-total';

    public function create(Request $request): Response
    {
        // ログイン中の人は、名前とメールアドレスをはじめから入れておく
        return Inertia::render('StaticPages/ContactForm', [
            'name' => $request->user()?->name ?? '',
            'email' => $request->user()?->email ?? '',
        ]);
    }

    /**
     * お問い合わせを、運営者にメールで送る（データベースには保存しない）
     */
    public function store(ContactRequest $request): RedirectResponse
    {
        // 入力の間違いは数えず、メールを送る分だけを数える
        // 公開先（Render）では Cloudflare が間に入るため、本人の接続元は CF-Connecting-IP で受け取る
        $key = 'contact:'.($request->user()?->id ?? ($request->header('CF-Connecting-IP') ?: $request->ip()));
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_MINUTE)) {
            $this->fail("送信の回数が多すぎます。\n1分ほど待ってから、もう一度お試しください。");
        }
        if (RateLimiter::tooManyAttempts(self::TOTAL_KEY, self::MAX_PER_DAY)) {
            $this->fail("1日に受け付けられるお問い合わせの数が、上限に達しました。\n明日以降に、もう一度お試しください。");
        }
        RateLimiter::hit($key);
        RateLimiter::hit(self::TOTAL_KEY, 24 * 60 * 60);

        try {
            $to = config('contact.to') ?: throw new RuntimeException('CONTACT_TO_ADDRESS が設定されていません。');

            Mail::to($to)->send(new ContactReceived(
                senderName: $request->validated('name'),
                senderEmail: $request->validated('email'),
                body: $request->validated('message'),
            ));
        } catch (Throwable $e) {
            // どこにも保存していないため、送れなかったことを必ず画面に伝える
            report($e);
            $this->fail("お問い合わせを送信できませんでした。\n時間をおいて、もう一度お試しください。");
        }

        return to_route('contact');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['form' => $message]);
    }
}

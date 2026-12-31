<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\RequestOptions;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;

/**
 * Claude API（公式の PHP SDK）で、サービスへのアドバイスをもらう
 */
class AIAdviceService
{
    /**
     * 安全のための仕組みで AI が答えなかったときに、別のモデルで答え直してもらう設定
     */
    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * 返事の長さの上限（AI が考える分も含む）。1回の料金の上限にもなる
     */
    private const MAX_TOKENS = 3000;

    private const SYSTEM_PROMPT = <<<'PROMPT'
        あなたは、個人開発のポートフォリオ（Webサービス）を見て助言する、経験豊富なエンジニアです。
        相談者は、転職や就職のためにサービスを作っている人です。

        答え方：
        - 最初に、結論を1〜2文で書く
        - 次に、改善点を大切な順に3つまで書く。それぞれ「何を」「なぜ」「まず何をするか」がわかるようにする
        - 最後に「まとめ」として、最初に取り組むことを1つ書く
        - 全体で600文字ほどにする
        - 専門用語はできるだけ使わず、やさしい日本語で書く
        - 書かれていないことは決めつけず、「〜の場合は」のように書く
        - 画面には文字がそのまま表示されるため、「#」や「**」などの記号は使わず、箇条書きは「・」で始める
        PROMPT;

    /**
     * @param  ClientInterface|null  $transporter  通信に使う部品（テストでは偽の通信に差し替える）
     */
    public function __construct(private readonly ?ClientInterface $transporter = null)
    {
    }

    /**
     * AIにアドバイスを生成させる
     *
     * @param  array  $data  ['service_name', 'description', 'target_users', 'service_issues']
     *
     * @throws AIAdviceException AI からアドバイスをもらえなかったとき
     */
    public function generateAdvice(array $data): string
    {
        if (blank(config('services.anthropic.key'))) {
            $this->fail('ANTHROPIC_API_KEY が設定されていません');
        }

        $content = "サービス名：{$data['service_name']}\n\n"
            ."サービス概要：\n{$data['description']}\n\n"
            ."ターゲットユーザー：{$data['target_users']}\n\n"
            ."悩み・相談したいこと：\n{$data['service_issues']}";

        try {
            $message = $this->client()->beta->messages->create(
                maxTokens: self::MAX_TOKENS,
                messages: [['role' => 'user', 'content' => $content]],
                model: config('services.anthropic.model'),
                system: self::SYSTEM_PROMPT,
                outputConfig: ['effort' => 'medium'],
                fallbacks: 'default',
                betas: [self::FALLBACK_BETA],
            );
        } catch (APIException $e) {
            // 混雑・時間切れ・キーの間違いなど
            $this->fail('通信に失敗しました', $e);
        }

        if ($message->stopReason === 'refusal') {
            $this->fail('AI が回答を控えました');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        if (trim($text) === '') {
            $this->fail('AI の返事が空でした');
        }

        if ($message->stopReason === 'max_tokens') {
            Log::warning('Claude API: 返事が長さの上限で切れました');
        }

        return trim($text);
    }

    private function client(): Client
    {
        return new Client(
            apiKey: config('services.anthropic.key'),
            requestOptions: RequestOptions::with(
                // 待ち時間が伸びすぎないよう、自動ではやり直さない
                maxRetries: 0,
                transporter: $this->transporter ?? new HttpClient([
                    'timeout' => config('services.anthropic.timeout'),
                    'connect_timeout' => 10,
                ]),
            ),
        );
    }

    /**
     * 原因だけを記録して、エラーにする（利用者が書いた内容は記録しない）
     */
    private function fail(string $reason, ?\Throwable $e = null): never
    {
        Log::error("AI相談に失敗しました：{$reason}", array_filter([
            'exception' => $e ? $e::class : null,
            'status' => $e instanceof APIStatusException ? $e->status : null,
        ]));

        throw new AIAdviceException($reason, previous: $e);
    }
}

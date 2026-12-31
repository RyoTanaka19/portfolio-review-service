<?php

namespace Tests\Feature;

use App\Mail\ContactReceived;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['name' => '見本の人', 'email' => 'visitor@example.com', 'message' => "質問です。\n<b>A & B</b>"];

    protected function setUp(): void
    {
        parent::setUp();
        config(['contact.to' => 'owner@example.com']);
        Mail::fake();
    }

    public function test_guests_can_send_a_message_to_the_owner(): void
    {
        $this->post('/contact', self::INPUT)->assertSessionHasNoErrors()->assertRedirect(route('contact'));

        Mail::assertSent(ContactReceived::class, function (ContactReceived $mail) {
            $mail->assertSeeInText("質問です。\n<b>A & B</b>"); // 記号が変わらず、文字のまま届く

            return $mail->hasTo('owner@example.com') && $mail->hasReplyTo('visitor@example.com', '見本の人');
        });
        Mail::assertSentCount(1);
    }

    public function test_name_and_email_are_filled_in_for_logged_in_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/contact')
            ->assertInertia(fn (Assert $page) => $page->where('name', $user->name)->where('email', $user->email));
    }

    public function test_invalid_input_is_rejected_in_japanese(): void
    {
        $this->post('/contact', ['name' => "改行\nBcc: x@example.com", 'email' => 'まちがい', 'message' => str_repeat('あ', 1001)])
            ->assertSessionHasErrors([
                'name' => 'お名前 に使えない文字が含まれています。',
                'email' => 'メールアドレス の形式が正しくありません。',
                'message' => 'お問い合わせ内容 は 1000 文字以下で入力してください。',
            ]);

        Mail::assertNothingSent();
    }

    public function test_the_same_person_can_send_three_times_a_minute(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->send('203.0.113.1')->assertSessionHasNoErrors();
        }
        $this->send('203.0.113.1')->assertSessionHasErrors('form');
        $this->send('203.0.113.2')->assertSessionHasNoErrors(); // ほかの人は送れる

        $this->travel(61)->seconds();
        $this->send('203.0.113.1')->assertSessionHasNoErrors();
        Mail::assertSentCount(5);
    }

    public function test_fifty_messages_are_accepted_a_day_in_total(): void
    {
        RateLimiter::increment('contact-total', 24 * 60 * 60, 49); // 49通が届いたあとにする
        $this->send('203.0.113.50')->assertSessionHasNoErrors();
        $this->send('203.0.113.51')->assertSessionHasErrors('form');

        $this->travel(25)->hours();
        $this->send('203.0.113.51')->assertSessionHasNoErrors();
    }

    public function test_the_visitor_is_told_when_the_message_could_not_be_sent(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('メールのサーバーにつながらない'));

        $this->post('/contact', self::INPUT)->assertSessionHasErrors('form');
    }

    private function send(string $address)
    {
        return $this->flushSession()->withHeader('CF-Connecting-IP', $address)->post('/contact', self::INPUT);
    }
}

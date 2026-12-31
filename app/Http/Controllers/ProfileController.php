<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Portfolio;
use App\Models\Tag;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    // プロフィール編集画面表示
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $user->load('tags'); // タグをロード
        $user->makeVisible('email'); // 本人の編集画面なので、メールアドレスを出す
        $allTags = Tag::where('type', 'user')->get();
        $profileImageUrl = $user->profile_image ? Storage::disk('s3')->url($user->profile_image) : null;

        return Inertia::render('Profiles/Edit', [
            'user' => $user,
            'allTags' => $allTags,
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'usesGoogle' => $user->usesGoogle(),
            'userProfileImageUrl' => $profileImageUrl,
        ]);
    }

    // 特定ユーザーのプロフィール表示
    public function show(User $user): Response
    {
        $authUserId = auth()->id();
        $user->load('tags');

        // メールアドレスは、本人が見ているときだけ出す
        if ($user->id === $authUserId) {
            $user->makeVisible('email');
        }

        $portfolios = $user->portfolios()->with('reviews', 'tags')->latest()->latest('id')->get();

        $profileImageUrl = $user->profile_image ? Storage::disk('s3')->url($user->profile_image) : null;

        return Inertia::render('Profiles/Show', [
            'user' => $user,
            'authUserId' => $authUserId,
            'portfolios' => $portfolios,
            'profileImageUrl' => $profileImageUrl,
        ]);
    }

    // プロフィール更新
    public function update(ProfileUpdateRequest $request)
    {
        $user = $request->user();
        $oldImage = $user->profile_image;
        $newImage = null;

        try {
            $data = $request->validated();
            unset($data['tags'], $data['delete_profile_image']); // タグと画像は別処理

            // 画像アップロード（失敗したときに前の画像まで失わないよう、先に新しい画像を保存する）
            if ($request->hasFile('profile_image')) {
                $newImage = $request->file('profile_image')->store('profile_images', 's3') ?: null;

                if ($newImage === null) {
                    return response()->json([
                        'success' => false,
                        'message' => '画像を保存できませんでした。時間をおいて、もう一度お試しください',
                    ], 503);
                }

                $data['profile_image'] = $newImage;
            } elseif ($request->boolean('delete_profile_image')) {
                $data['profile_image'] = null;
            } else {
                unset($data['profile_image']); // 画像を選んでいないときは、今の画像を残す
            }

            $user->fill($data);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            DB::transaction(function () use ($user, $request) {
                $user->tags()->sync($request->input('tags', []));
                $user->save();
            });

            // 新しい画像に替えるか、画像を外したあとで、古い画像を消す
            if ($oldImage && $user->profile_image !== $oldImage) {
                Storage::disk('s3')->delete($oldImage);
            }

            $user->load('tags');
            $user->makeVisible('email'); // 保存後も編集画面にメールアドレスを出すため

            // 画像URLは null でも安全に返す
            $profileImageUrl = $user->profile_image ? Storage::disk('s3')->url($user->profile_image) : null;

            return response()->json([
                'success' => true,
                'user' => $user,
                'profileImageUrl' => $profileImageUrl,
                'message' => 'プロフィール情報を更新しました',
            ]);
        } catch (\Throwable $e) {
            report($e); // 詳しい内容は記録にだけ残す

            // 更新できなかったときは、使われない新しい画像を残さない
            if ($newImage && $user->fresh()?->profile_image !== $newImage) {
                Storage::disk('s3')->delete($newImage);
            }

            return response()->json([
                'success' => false,
                'message' => 'プロフィールの更新中にエラーが発生しました',
            ], 500);
        }
    }

    // アカウント削除
    public function destroy(Request $request): RedirectResponse
    {
        // Googleの利用者はパスワードを知らないことがあるため、文字の入力で確かめる
        $request->validate($request->user()->usesGoogle()
            ? ['confirmation' => ['required', 'in:退会する']]
            : ['password' => ['required', 'current_password']],
            ['confirmation.*' => '「退会する」と入力してください。']);

        $user = $request->user();
        Auth::logout();

        // 保存先にある画像（プロフィールと、投稿した作品）
        $images = $user->portfolios()->pluck('image_path')->push($user->profile_image)->filter()->values()->all();

        // お知らせは利用者と一緒には消えないため、先に消す
        $user->notifications()->delete();
        $user->delete();
        Storage::disk('s3')->delete($images);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('home')->with('flash', 'アカウントと関連データがすべて削除されました');
    }
}

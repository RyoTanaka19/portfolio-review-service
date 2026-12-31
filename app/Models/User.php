<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\CustomResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'social_id',
        'git_url',
        'profile_image'
    ];

    // 画面に渡すデータに含めないもの（ほかの人のページの裏側からも読めてしまうため）
    // 本人にメールアドレスを見せる画面では、makeVisible('email') で個別に出す
    protected $hidden = [
        'password',
        'remember_token',
        'email',
        'social_id',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

   public function tags()
{
    return $this->belongsToMany(Tag::class, 'tag_user', 'user_id', 'tag_id');
}

    /**
     * ユーザーが作成したポートフォリオ
     */
    public function portfolios()
    {
        return $this->hasMany(Portfolio::class);
    }

    /**
     * ユーザーが作成したレビュー
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * ユーザーのお気に入り（ブックマーク）リレーション
     */
    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * ユーザーがブックマークしたポートフォリオ
     */
    public function bookmarkedPortfolios()
    {
        return $this->belongsToMany(Portfolio::class, 'bookmarks');
    }

    /**
     * Googleで登録した、またはGoogleとつないだ利用者か（本人がパスワードを知らないことがある）
     */
    public function usesGoogle(): bool
    {
        return $this->social_id !== null;
    }

    /**
     * すべての端末のログインを終わらせる（「ログインしたままにする」も使えなくする）
     */
    public function logoutEverywhere(): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->save();
        DB::table(config('session.table'))->where('user_id', $this->id)->delete();
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPassword($token));
    }
}

<?php

namespace App\Http\Controllers;

use App\Helpers\PortfolioHelper;
use App\Models\Portfolio;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /** それぞれの欄に並べる作品の数 */
    private const CARDS = 3;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Home', $user ? $this->forUser($user) : []);
    }

    // ログインした人に見せる、自分の様子と、ほかの人の作品
    private function forUser(User $user): array
    {
        // まだ誰にもレビューされていない作品（自分では書けないもの・使えないものは除く）
        $waiting = $this->cards(Portfolio::whereDoesntHave('reviews')
            ->where('user_id', '!=', $user->id)
            ->where('service_closed', false), $user);

        return [
            'stats' => [
                'portfolios' => $user->portfolios()->count(),
                // 自分で書いたものは「届いた」に数えない
                'reviews' => Review::whereIn('portfolio_id', $user->portfolios()->select('id'))
                    ->where('user_id', '!=', $user->id)->count(),
                'unread' => $user->unreadNotifications()->count(),
            ],
            'waiting' => $waiting,
            // 同じ作品を2回並べない
            'latest' => $this->cards(Portfolio::whereKeyNot(array_column($waiting, 'id')), $user),
        ];
    }

    private function cards(Builder $query, User $user): array
    {
        return $query->with(['tags', 'reviews', 'user', 'bookmarks'])
            ->latest()->latest('id')->limit(self::CARDS)->get()
            ->map(fn ($p) => PortfolioHelper::mapPortfolio($p, $user->id))->all();
    }
}

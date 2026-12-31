<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Access;
use App\Services\SiteChecker;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AccessController extends Controller
{
    /**
     * 作品のサイトへ移る（開けないときは、お詫びの画面を出す）
     */
    public function track(SiteChecker $site, $portfolioId)
    {
        $portfolio = Portfolio::findOrFail($portfolioId);

        if ($portfolio->service_closed || $site->isGone($portfolio->service_url)) {
            return Inertia::render('Portfolios/ServiceUnavailable', [
                'portfolio' => $portfolio->only(['id', 'title', 'service_closed']),
                'isOwner' => $portfolio->user_id === Auth::id(),
            ]);
        }

        // サイトへ移るときだけ、1人につき1日1回まで記録する（日本時間）
        Access::firstOrCreate([
            'portfolio_id' => $portfolio->id,
            'user_id' => Auth::id(),
            'accessed_at' => now('Asia/Tokyo')->toDateString(),
        ]);

        return redirect()->away($portfolio->service_url);
    }

    /**
     * ポートフォリオのアクセス統計を取得して画面表示
     */
    public function index(Portfolio $portfolio)
    {
        // 見られるのは、作品の投稿者だけ
        abort_if($portfolio->user_id !== Auth::id(), 403);

        // 見に来た人の数を知るための画面なので、投稿者本人の分は数えない（記録は残す）
        $visits = fn () => $portfolio->accesses()->where('accesses.user_id', '!=', $portfolio->user_id);

        // 日ごとの人数（折れ線グラフ用）
        $counts = $visits()
            ->selectRaw('accessed_at, COUNT(DISTINCT user_id) as count')
            ->groupBy('accessed_at')
            ->orderBy('accessed_at')
            ->pluck('count', 'accessed_at');

        // だれも開かなかった日も、0人として並べる（最初の日から、日本時間の今日まで）
        $accessData = $counts->isEmpty() ? [] : collect(CarbonPeriod::create($counts->keys()->first(), now('Asia/Tokyo')->toDateString()))
            ->map(fn ($day) => ['accessed_at' => $day->toDateString(), 'count' => $counts[$day->toDateString()] ?? 0])
            ->all();

        // 使っている技術のタグごとの人数（棒グラフ用）
        $tagAccessData = $visits()
            ->join('users', 'accesses.user_id', '=', 'users.id')
            ->join('tag_user', 'users.id', '=', 'tag_user.user_id')
            ->join('tags', 'tag_user.tag_id', '=', 'tags.id')
            ->selectRaw('tags.name as tag_name, COUNT(DISTINCT accesses.user_id) as user_count')
            ->groupBy('tags.name')
            ->orderByDesc('user_count')
            ->get();

        // Inertiaでフロント側にデータを渡す
        return Inertia::render('Access/Index', [
            'portfolio' => [
                'id'    => $portfolio->id,
                'title' => $portfolio->title,
            ],
            'accessData'    => $accessData,
            'totalUsers'    => $visits()->distinct()->count('user_id'), // 同じ人は1人と数える
            'tagAccessData' => $tagAccessData,
        ]);
    }
}

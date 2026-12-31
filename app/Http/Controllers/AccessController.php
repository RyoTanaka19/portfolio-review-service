<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Access;
use App\Services\SiteChecker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AccessController extends Controller
{
    /**
     * 作品のサイトへ移る（開けないときは、お詫びの画面を出す）
     */
    public function track(Request $request, SiteChecker $site, $portfolioId)
    {
        $portfolio = Portfolio::findOrFail($portfolioId);

        // 「それでもサイトを開く」を押したときは、確かめずに移る
        if ($portfolio->service_closed || (! $request->boolean('open') && $site->isGone($portfolio->service_url))) {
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

        // 関連するアクセス履歴をまとめて取得
        $portfolio->load('accesses');

        // 日別ユニークユーザー数（折れ線グラフ用）
        $accessData = $portfolio->accesses()
            ->selectRaw('accessed_at, COUNT(DISTINCT user_id) as count')
            ->groupBy('accessed_at')
            ->orderBy('accessed_at')
            ->get();

        // タグ別アクセス傾向（散布図用）
        $tagAccessData = $portfolio->accesses()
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
            'tagAccessData' => $tagAccessData,
        ]);
    }
}

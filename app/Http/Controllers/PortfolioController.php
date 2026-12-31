<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Helpers\PortfolioHelper;
use App\Http\Requests\PortfolioRequest;
use App\Helpers\ReviewHelper;
use App\Services\OgImageFetcher;

class PortfolioController extends Controller
{
    // 投稿一覧表示（検索対応）
    public function index()
    {
        $userId = auth()->id();

        $portfolios = Portfolio::with(['tags', 'reviews.user', 'user', 'bookmarks'])
            ->paginate(10)
            ->through(fn($p) => PortfolioHelper::mapPortfolio($p, $userId));

        $allTags = Tag::where('type', 'portfolio')->pluck('name');

        return Inertia::render('Portfolios/Index', [
            'portfolios' => $portfolios,
            'filters' => [],
            'auth' => $userId ? ['user' => ['id' => $userId, 'name' => auth()->user()->name]] : null,
            'allTags' => $allTags,
            'flash' => session('flash') ?? [],
            'errors' => session('errors') ? session('errors')->getBag('default')->toArray() : [],
        ]);
    }

    public function search(Request $request)
    {
        $userId = auth()->id();

        $query = Portfolio::with(['tags', 'reviews.user', 'user', 'bookmarks']);

        // ユーザー名で絞り込み（部分一致のまま）
        if ($request->filled('user_name')) {
            $query->whereHas('user', fn($q) =>
                $q->where('name', 'like', "%{$request->user_name}%")
            );
        }

        // タグで絞り込み（完全一致）
        if ($request->filled('tag')) {
            $query->whereHas('tags', fn($q) =>
                $q->where('name', $request->tag)
            );
        }

        $portfolios = $query->paginate(10)
            ->through(fn($p) => PortfolioHelper::mapPortfolio($p, $userId));

        $allTags = Tag::where('type', 'portfolio')->pluck('name');

        return Inertia::render('Portfolios/Index', [
            'portfolios' => $portfolios,
            'filters' => $request->only(['user_name', 'tag']),
            'auth' => $userId ? ['user' => ['id' => $userId, 'name' => auth()->user()->name]] : null,
            'allTags' => $allTags,
        ]);
    }

    // 新規投稿フォームの表示
    public function create()
    {
        return Inertia::render('Portfolios/Create');
    }

    // 投稿保存
    public function store(PortfolioRequest $request, OgImageFetcher $ogImage)
    {
        $validated = $request->validated();

        $portfolio = Portfolio::create([
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'service_url' => $validated['service_url'],
            'repository_url' => $validated['repository_url'] ?? null,
            'image_url' => $ogImage->fetch($validated['service_url']),
        ]);

        if (!empty($validated['tags'])) {
            $tagIds = [];
            foreach ($validated['tags'] as $tagName) {
                $tag = Tag::firstOrCreate([
                    'name' => trim($tagName),
                    'type' => 'portfolio',
                ]);
                $tagIds[] = $tag->id;
            }
            $portfolio->tags()->sync($tagIds);
        }

        return redirect()->route('portfolios.index')
            ->with('flash', ['success' => 'ポートフォリオを作成しました']);
    }

    // 投稿詳細の表示
    public function show(Portfolio $portfolio)
    {
        $portfolio->load(['reviews.user', 'tags', 'user']);

        return Inertia::render('Portfolios/Show', [
            'portfolio' => PortfolioHelper::mapPortfolio($portfolio, auth()->id()),
        ]);
    }

    // 投稿編集フォームの表示
    public function edit(Portfolio $portfolio)
    {
        if ($portfolio->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $portfolio->load('tags');

        return Inertia::render('Portfolios/Edit', [
            'portfolio' => [
                'id' => $portfolio->id,
                'title' => $portfolio->title,
                'description' => $portfolio->description,
                'service_url' => $portfolio->service_url,
                'repository_url' => $portfolio->repository_url,
                'image_url' => $portfolio->image_url,
                'tags' => $portfolio->tags->pluck('name')->toArray(),
            ],
        ]);
    }

    // 投稿更新
    public function update(PortfolioRequest $request, Portfolio $portfolio, OgImageFetcher $ogImage)
    {
        if ($portfolio->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validated();

        // 取得できなかったとき、サービスURLが同じなら今の画像を残す
        $currentImage = $portfolio->service_url === $validated['service_url'] ? $portfolio->image_url : null;

        $portfolio->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'service_url' => $validated['service_url'],
            'repository_url' => $validated['repository_url'] ?? null,
            'image_url' => $ogImage->fetch($validated['service_url']) ?? $currentImage,
        ]);
        ReviewHelper::clearRankingCache();

        $tagIds = [];
        if (!empty($validated['tags'])) {
            foreach ($validated['tags'] as $tagName) {
                $tag = Tag::firstOrCreate([
                    'name' => trim($tagName),
                    'type' => 'portfolio',
                ]);
                $tagIds[] = $tag->id;
            }
        }
        $portfolio->tags()->sync($tagIds);

        return redirect()->route('portfolios.index')
            ->with('flash', ['success' => 'ポートフォリオを更新しました']);
    }

    // 投稿削除
    public function destroy(Portfolio $portfolio)
    {
        if ($portfolio->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'error' => '権限がありません',
            ], 403);
        }

        try {
            $portfolio->delete();
            ReviewHelper::clearRankingCache();

            return response()->json([
                'success' => true,
                'message' => 'ポートフォリオを削除しました',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => '削除中にエラーが発生しました: ' . $e->getMessage(),
            ], 500);
        }
    }
}

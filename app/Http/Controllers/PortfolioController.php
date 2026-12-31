<?php

namespace App\Http\Controllers;

use App\Helpers\PortfolioHelper;
use App\Helpers\ReviewHelper;
use App\Http\Requests\PortfolioRequest;
use App\Models\Portfolio;
use App\Models\Tag;
use App\Services\OgImageFetcher;
use App\Services\ReviewSummaryDailyLimit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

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
        $newImage = $this->saveImage($request);

        $portfolio = $this->keepingImage($newImage, fn () => Portfolio::create([
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'service_url' => $validated['service_url'],
            'repository_url' => $validated['repository_url'] ?? null,
            'image_url' => $ogImage->fetch($validated['service_url']),
            'image_path' => $newImage,
        ]));

        $portfolio->tags()->sync($this->tagIds($validated['tags']));

        return redirect()->route('portfolios.index')
            ->with('flash', ['success' => 'ポートフォリオを作成しました']);
    }

    // 投稿詳細の表示
    public function show(Portfolio $portfolio, ReviewSummaryDailyLimit $dailyLimit)
    {
        // ログインしていない人にも見せるため、書いた人の情報は名前だけにする
        $portfolio->load(['reviews.user:id,name', 'tags', 'user']);
        $isOwner = auth()->check() && auth()->id() === $portfolio->user_id;

        return Inertia::render('Portfolios/Show', [
            'portfolio' => PortfolioHelper::mapPortfolio($portfolio, auth()->id()),
            // AI のまとめは、投稿者だけが見られる
            'reviewSummary' => $isOwner ? $portfolio->reviewSummaryForOwner($dailyLimit->message(auth()->id(), $portfolio->id)) : null,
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
                'service_closed' => $portfolio->service_closed,
                'repository_url' => $portfolio->repository_url,
                'uploaded_image_url' => $portfolio->uploadedImageUrl(),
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
        $currentImage = $portfolio->service_url === $validated['service_url'] ? $portfolio->getRawOriginal('image_url') : null;
        $closed = (bool) ($validated['service_closed'] ?? $portfolio->service_closed);

        // 失敗したときに前の画像まで失わないよう、先に新しい画像を保存し、古い画像は最後に消す
        $oldImage = $portfolio->image_path;
        $newImage = $this->saveImage($request);
        $image = $newImage ?? ($request->boolean('remove_image') ? null : $oldImage);

        $this->keepingImage($newImage, fn () => $portfolio->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'service_url' => $validated['service_url'],
            'repository_url' => $validated['repository_url'] ?? null,
            'service_closed' => $closed,
            // 公開を終了したサイトには、画像を探しに行かない
            'image_url' => ($closed ? null : $ogImage->fetch($validated['service_url'])) ?? $currentImage,
            'image_path' => $image,
        ]));
        ReviewHelper::clearRankingCache();

        if ($oldImage && $oldImage !== $image) {
            Storage::disk('s3')->delete($oldImage);
        }

        $portfolio->tags()->sync($this->tagIds($validated['tags']));

        return redirect()->route('portfolios.index')
            ->with('flash', ['success' => 'ポートフォリオを更新しました']);
    }

    // 選ばれた画像を保存し、保存場所を返す（選ばれていなければ null）
    private function saveImage(PortfolioRequest $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('portfolio_images', 's3')
            ?: throw ValidationException::withMessages(['image' => '画像を保存できませんでした。時間をおいて、もう一度お試しください']);
    }

    // 作品を保存する。できなかったときは、使われない新しい画像を残さない
    private function keepingImage(?string $newImage, Closure $save): mixed
    {
        try {
            return $save();
        } catch (Throwable $e) {
            if ($newImage) {
                Storage::disk('s3')->delete($newImage);
            }

            throw $e;
        }
    }

    // タグの名前から、作品用のタグのIDを調べる
    private function tagIds(array $names)
    {
        return Tag::where('type', 'portfolio')->whereIn('name', $names)->pluck('id');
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
            if ($portfolio->image_path) {
                Storage::disk('s3')->delete($portfolio->image_path);
            }
            ReviewHelper::clearRankingCache();

            return response()->json([
                'success' => true,
                'message' => 'ポートフォリオを削除しました',
            ], 200);
        } catch (\Exception $e) {
            report($e); // 詳しい内容は記録にだけ残す

            return response()->json([
                'success' => false,
                'error' => '削除中にエラーが発生しました',
            ], 500);
        }
    }
}

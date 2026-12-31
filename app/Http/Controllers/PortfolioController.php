<?php

namespace App\Http\Controllers;

use App\Helpers\PortfolioHelper;
use App\Helpers\ReviewHelper;
use App\Helpers\SearchText;
use App\Http\Requests\PortfolioRequest;
use App\Models\Portfolio;
use App\Models\Tag;
use App\Services\OgImageFetcher;
use App\Services\ReviewSummaryDailyLimit;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class PortfolioController extends Controller
{
    // 投稿一覧表示
    public function index()
    {
        return $this->list(Portfolio::query(), 'portfolios.index', [
            'flash' => session('flash') ?? [],
            'errors' => session('errors') ? session('errors')->getBag('default')->toArray() : [],
        ]);
    }

    // 投稿の検索
    public function search(Request $request)
    {
        // 文字として読めない条件は使わない
        $filters = array_filter($request->only(['user_name', 'tag']), SearchText::isValid(...));

        $query = Portfolio::query()
            // ユーザー名で絞り込み（一部だけでも、大文字と小文字が違っても見つける）
            ->when($filters['user_name'] ?? null, fn ($q, $name) => $q->whereHas('user',
                fn ($q) => $q->whereLike('name', SearchText::contains($name))))
            // タグで絞り込み（完全一致）
            ->when($filters['tag'] ?? null, fn ($q, $tag) => $q->whereHas('tags', fn ($q) => $q->where('name', $tag)));

        return $this->list($query, 'portfolios.search', filters: $filters);
    }

    // 作品を新しい順に並べて、一覧の画面に出す
    private function list(Builder $query, string $route, array $props = [], array $filters = [])
    {
        $user = auth()->user();
        $portfolios = $query->with(['tags', 'reviews', 'user', 'bookmarks'])->latest()->latest('id')->paginate(10);

        // ないページのときは、最後のページを出す
        if ($portfolios->currentPage() > $portfolios->lastPage()) {
            return to_route($route, [...$filters, 'page' => $portfolios->lastPage()]);
        }

        return Inertia::render('Portfolios/Index', [
            'portfolios' => $portfolios->through(fn ($p) => PortfolioHelper::mapPortfolio($p, $user?->id)),
            'filters' => $filters,
            'auth' => $user ? ['user' => $user->only(['id', 'name'])] : null,
            'allTags' => Tag::where('type', 'portfolio')->pluck('name'),
            ...$props,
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

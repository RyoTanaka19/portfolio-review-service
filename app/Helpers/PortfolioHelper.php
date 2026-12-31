<?php
namespace App\Helpers;

class PortfolioHelper
{
    public static function mapPortfolio($portfolio, $authUserId = null)
    {
        return [
            'id' => $portfolio->id,
            'title' => $portfolio->title,
            'description' => $portfolio->description,
            'service_url' => $portfolio->service_url,
            'service_closed' => $portfolio->service_closed,
            'repository_url' => $portfolio->repository_url,
            'image_url' => $portfolio->image_url,
            'tags' => $portfolio->tags->pluck('name')->toArray(),
            'reviews' => $portfolio->reviews,
            'user_id' => $portfolio->user ? $portfolio->user->id : null,
            'user_name' => $portfolio->user ? $portfolio->user->name : null,
            'is_bookmarked' => $portfolio->bookmarks->contains('user_id', $authUserId),
        ];
    }
}

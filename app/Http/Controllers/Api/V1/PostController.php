<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'locale' => 'sometimes|in:ga,en',
        ]);

        $posts = Post::query()
            ->published()
            ->with('translations')
            ->whereHas('translations')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20);

        return PostResource::collection($posts);
    }

    public function show(Request $request, string $identifier)
    {
        $request->validate([
            'locale' => 'sometimes|in:ga,en',
        ]);

        $locale = $request->query('locale', 'ga');

        $query = Post::query()
            ->published()
            ->with('translations')
            ->whereHas('translations');

        if (ctype_digit($identifier)) {
            $query->whereKey((int) $identifier);
        } else {
            $query->whereHas(
                'translations',
                fn ($translation) => $translation
                    ->where('locale', $locale)
                    ->where('slug', $identifier)
            );
        }

        return new PostResource($query->firstOrFail());
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PresenterResource;
use App\Models\Presenter;
use Illuminate\Http\Request;

class PresenterController extends Controller
{
    public function index(Request $request)
    {
        $presenters = Presenter::query()
            ->where('status', 'published')
            ->with([
                'programmes' => fn ($query) => $query
                    ->where('programmes.status', 'published')
                    ->with('translations'),
            ])
            ->when(
                $request->boolean('featured'),
                fn ($query) => $query->where('is_featured', true)
            )
            ->orderBy('sort_order')
            ->get();

        return PresenterResource::collection($presenters);
    }

    public function show(string $slug)
    {
        $presenter = Presenter::query()
            ->where('status', 'published')
            ->where('slug', $slug)
            ->with([
                'programmes' => fn ($query) => $query
                    ->where('programmes.status', 'published')
                    ->with('translations'),
            ])
            ->firstOrFail();

        return new PresenterResource($presenter);
    }
}

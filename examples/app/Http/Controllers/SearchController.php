<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Laravel\Scout\Builder;
use LocalVector\SearchQuery;
use LocalVector\Laravel\Facades\LocalVector;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim($request->get('q', ''));
        $mode = $request->get('mode', 'hybrid');
        $category = $request->get('category');
        $tag = $request->get('tag');
        $perPage = (int) ($request->get('per_page', 10));
        $page = (int) ($request->get('page', 1));

        $categories = Category::orderBy('name')->get();

        if ($q === '') {
            $paginator = Post::published()
                ->with(['categories', 'tags'])
                ->latest('published_at')
                ->paginate($perPage);

            return view('posts.index', [
                'posts' => $paginator,
                'q' => '',
                'mode' => $mode,
                'category' => null,
                'tag' => null,
                'categories' => $categories,
                'facets' => [],
            ]);
        }

        $query = SearchQuery::create()
            ->query($q)
            ->mode($mode)
            ->page($page)
            ->pageSize($perPage)
            ->facets(['category']);

        if ($mode === 'hybrid') {
            $weight = (float) $request->get('semantic_weight', 0.5);
            $query->semanticWeight($weight);
        }

        if ($category) {
            $query->filter('category', $category);
        }

        if ($tag) {
            $query->filter('tags', $tag);
        }

        $result = LocalVector::index('posts')->search($query);

        $ids = collect($result->hits)->pluck('id')->all();

        $posts = Post::published()
            ->with(['categories', 'tags'])
            ->whereIn('id', $ids)
            ->orderByRaw('array_position(:ids, id::text)', ['ids' => $ids])
            ->paginate($perPage);

        return view('posts.index', [
            'posts' => $posts,
            'q' => $q,
            'mode' => $mode,
            'category' => $category,
            'tag' => $tag,
            'categories' => $categories,
            'facets' => $result->facets ?? [],
            'total' => $result->total ?? 0,
            'queryTime' => $result->queryTimeMs ?? null,
        ]);
    }
}

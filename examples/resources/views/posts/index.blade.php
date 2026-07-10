<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Search — LocalVector Example</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.6; }
        .container { max-width: 900px; margin: 0 auto; padding: 2rem 1rem; }
        h1 { font-size: 1.875rem; margin-bottom: 0.25rem; }
        .subtitle { color: #64748b; margin-bottom: 2rem; }

        /* Search bar */
        .search-bar { background: #fff; border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .search-bar input[type="text"] { width: 100%; padding: 0.75rem 1rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; margin-bottom: 1rem; }
        .search-bar input[type="text"]:focus { outline: none; border-color: #6366f1; }
        .filters { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; }
        .filters label { font-size: 0.875rem; font-weight: 600; color: #475569; }
        .filters select, .filters input[type="range"] { padding: 0.4rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.875rem; }
        .mode-buttons { display: flex; gap: 0.5rem; }
        .mode-buttons button { padding: 0.4rem 0.9rem; border: 2px solid #e2e8f0; background: #fff; border-radius: 6px; cursor: pointer; font-size: 0.875rem; font-weight: 600; transition: all 0.15s; }
        .mode-buttons button.active { background: #6366f1; color: #fff; border-color: #6366f1; }

        /* Layout */
        .layout { display: grid; grid-template-columns: 200px 1fr; gap: 2rem; }
        .sidebar h3 { font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 0.5rem; }
        .sidebar a { display: block; padding: 0.3rem 0; color: #475569; text-decoration: none; font-size: 0.9rem; }
        .sidebar a:hover { color: #6366f1; }
        .sidebar a.active { font-weight: 700; color: #6366f1; }

        /* Results */
        .meta-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; font-size: 0.85rem; color: #94a3b8; }
        .post-card { background: #fff; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.06); transition: box-shadow 0.15s; }
        .post-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .post-card h2 { font-size: 1.25rem; margin-bottom: 0.5rem; }
        .post-card h2 a { color: #1e293b; text-decoration: none; }
        .post-card h2 a:hover { color: #6366f1; }
        .post-card .excerpt { color: #64748b; margin-bottom: 0.75rem; }
        .post-card .tags { display: flex; gap: 0.4rem; flex-wrap: wrap; }
        .tag { background: #e0e7ff; color: #4338ca; padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .category-badge { background: #f0fdf4; color: #166534; padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .empty { text-align: center; padding: 3rem; color: #94a3b8; }

        /* Pagination */
        .pagination { display: flex; gap: 0.5rem; justify-content: center; margin-top: 2rem; }
        .pagination a, .pagination span { padding: 0.5rem 0.8rem; border: 1px solid #e2e8f0; border-radius: 6px; text-decoration: none; color: #475569; font-size: 0.875rem; }
        .pagination .active { background: #6366f1; color: #fff; border-color: #6366f1; }

        @media (max-width: 640px) {
            .layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Blog Search</h1>
    <p class="subtitle">Powered by LocalVector hybrid search engine</p>

    <div class="search-bar">
        <form method="GET" action="{{ route('posts.search') }}">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search articles..." autofocus>

            <div class="filters">
                <div>
                    <label>Mode</label>
                    <div class="mode-buttons">
                        @foreach(['hybrid', 'semantic', 'keyword'] as $m)
                            <button type="button" class="mode-toggle {{ $mode === $m ? 'active' : '' }}" data-mode="{{ $m }}">{{ ucfirst($m) }}</button>
                        @endforeach
                    </div>
                    <input type="hidden" name="mode" id="mode-input" value="{{ $mode }}">
                </div>

                @if($mode === 'hybrid')
                <div>
                    <label>Semantic Weight: <span id="weight-val">{{ request()->get('semantic_weight', '0.5') }}</span></label>
                    <input type="range" name="semantic_weight" min="0" max="1" step="0.1" value="{{ request()->get('semantic_weight', '0.5') }}" id="weight-slider">
                </div>
                @endif

                <div>
                    <label>Category</label>
                    <select name="category" onchange="this.form.submit()">
                        <option value="">All</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ $category === $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" style="padding: 0.5rem 1.5rem; background: #6366f1; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">Search</button>
            </div>
        </form>
    </div>

    <div class="layout">
        <aside class="sidebar">
            <h3>Categories</h3>
            <a href="{{ route('posts.search', array_filter(['q' => $q, 'mode' => $mode])) }}" class="{{ !$category ? 'active' : '' }}">All</a>
            @foreach($categories as $cat)
                <a href="{{ route('posts.search', array_filter(['q' => $q, 'mode' => $mode, 'category' => $cat->slug])) }}" class="{{ $category === $cat->slug ? 'active' : '' }}">{{ $cat->name }}</a>
            @endforeach

            @if(!empty($facets) && isset($facets['category']))
                <h3 style="margin-top: 1.5rem;">Facets</h3>
                @foreach($facets['category'] as $slug => $count)
                    <a href="{{ route('posts.search', array_filter(['q' => $q, 'mode' => $mode, 'category' => $slug])) }}">{{ ucfirst($slug) }} ({{ $count }})</a>
                @endforeach
            @endif
        </aside>

        <div>
            @if($q)
                <div class="meta-bar">
                    <span>@isset($total) {{ $total }} results @endisset for "<strong>{{ $q }}</strong>"</span>
                    @isset($queryTime)<span>{{ $queryTime }}ms</span>@endisset
                </div>
            @endif

            @forelse($posts as $post)
                <div class="post-card">
                    <h2><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h2>
                    <p class="excerpt">{{ $post->excerpt }}</p>
                    <div class="tags">
                        @foreach($post->categories as $cat)
                            <span class="category-badge">{{ $cat->name }}</span>
                        @endforeach
                        @foreach($post->tags as $tag)
                            <span class="tag">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="empty">
                    @if($q)
                        <p>No results found. Try a different query or mode.</p>
                    @else
                        <p>Start by typing a search query above.</p>
                    @endif
                </div>
            @endforelse

            {{ $posts->withQueryString()->links() }}
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.mode-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.mode-toggle').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('mode-input').value = this.dataset.mode;
        });
    });

    const slider = document.getElementById('weight-slider');
    if (slider) {
        slider.addEventListener('input', function() {
            document.getElementById('weight-val').textContent = this.value;
        });
    }
</script>
</body>
</html>

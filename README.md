# LocalVector for Laravel

First-class Laravel integration for [LocalVector](https://github.com/imhcode/localvector) —
the self-hosted semantic search engine.

## Install

```bash
composer require imhcode/laravel
```

The package auto-discovers its service provider. Then set your Scout driver:

```env
SCOUT_DRIVER=localvector
LOCALVECTOR_URL=http://localhost:8787
LOCALVECTOR_API_KEY=lv_live_xxx
```

## Features

- **Scout engine driver** — drop-in replacement for Algolia/Meilisearch
- **Auto-indexing** — Eloquent `Searchable` trait syncs models to LocalVector
- **Artisan commands** — `install`, `create-index`, `reindex`, `status`, `flush`
- **Facade** — `LocalVector::index('posts')->search(...)`
- **Pagination adapter** — Laravel `LengthAwarePaginator` compatible
- **Hybrid search** — semantic + keyword via RRF fusion, tunable weight

## Quick Start

### 1. Make a model searchable

```php
use Laravel\Scout\Searchable;

class Post extends Model
{
    use Searchable;

    public function toSearchableArray(): array
    {
        return [$this->title, $this->excerpt, $this->body];
    }

    public function localvectorMetadata(): array
    {
        return [
            'status' => $this->status,
            'category' => $this->category?->slug,
        ];
    }
}
```

### 2. Search via Scout

```php
$posts = Post::search('laravel tips')->paginate(10);
```

### 3. Advanced search with SearchQuery builder

```php
use LocalVector\SearchQuery;
use LocalVector\Laravel\Facades\LocalVector;

$result = LocalVector::index('posts')->search(
    SearchQuery::create()
        ->query('laravel tips')
        ->mode('hybrid')
        ->semanticWeight(0.7)
        ->filter('category', 'laravel')
        ->facets(['category'])
        ->pageSize(10)
);
```

## Artisan Commands

```bash
php artisan localvector:install              # Publish config + set up
php artisan localvector:create-index posts   # Create an index
php artisan localvector:reindex "App\Models\Post"  # Reindex all records
php artisan localvector:status               # Show index stats
php artisan localvector:flush "App\Models\Post"    # Clear all records
```

## Configuration

| Env Var | Default | Description |
|---|---|---|
| `LOCALVECTOR_URL` | `http://localhost:8787` | Engine URL |
| `LOCALVECTOR_API_KEY` | — | API key (from admin panel) |
| `LOCALVECTOR_TIMEOUT` | `10` | HTTP timeout (seconds) |
| `LOCALVECTOR_MAX_RETRIES` | `3` | Retry count on 5xx |
| `LOCALVECTOR_DEFAULT_INDEX` | `default` | Fallback index name |
| `LOCALVECTOR_DEFAULT_MODE` | `hybrid` | Search mode (hybrid/semantic/keyword) |
| `LOCALVECTOR_QUEUE` | `false` | Queue indexing operations |

## Example App

See [`examples/laravel-blog-search/`](examples/laravel-blog-search/) for a complete
blog search application with categories, tags, filters, facets, and mode toggle.

## Requirements

- PHP >= 8.2
- Laravel 10.x or 11.x
- Laravel Scout 10.x
- `imhcode/sdk` (installed automatically)

## Testing

```bash
composer install
composer test
```

## License

MIT

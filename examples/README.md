# Laravel Blog Search — LocalVector Example

A complete blog search application demonstrating LocalVector's hybrid search
capabilities with Laravel Scout.

## Features

- **Full-text + semantic search** via LocalVector's hybrid mode
- **Category filtering** with metadata facets
- **Tag-based filtering**
- **Search mode toggle**: hybrid / semantic / keyword
- **Semantic weight slider** for tuning RRF fusion
- **Pagination** with result count and query time
- **Post + Category + Tag** Eloquent models with relationships

## Prerequisites

1. **LocalVector engine running** — see [imhcode/localvector](https://github.com/imhcode/localvector)
2. **PHP 8.2+**
3. **Composer**

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Copy environment
cp .env.example .env

# 3. Generate app key
php artisan key:generate

# 4. Run migrations
php artisan migrate

# 5. Seed the database with sample posts
php artisan db:seed --class=BlogSeeder

# 6. Create the LocalVector index and import posts
php artisan localvector:create-index posts
php artisan scout:import "App\Models\Post"

# 7. Start the dev server
php artisan serve
```

Open `http://localhost:8000` and try searching for:

| Query | What it demonstrates |
|---|---|
| `vector search` | Semantic match — finds "embedding" and "pgvector" articles |
| `how to test laravel` | Hybrid — matches by meaning + keywords |
| `docker` | Keyword-heavy exact match |
| `performance tips` | Multi-word semantic |

## How It Works

### Model Setup

The `Post` model uses Laravel Scout's `Searchable` trait for automatic indexing:

```php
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
            'category' => $this->categories->first()?->slug,
            'tags' => $this->tags->pluck('name')->toArray(),
        ];
    }
}
```

### Advanced Search with SearchQuery Builder

For features beyond Scout's basic `search()` (hybrid modes, facets, filters),
use the SDK directly via the `LocalVector` facade:

```php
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

### Engine Setup

Start the engine before running this app:

```bash
# Using Docker
docker-compose up -d

# Or using Homebrew
brew install imhcode/tap/localvector
brew services start localvector
```

The engine needs to be reachable at the URL in `.env` (default: `http://localhost:8787`).

## Project Structure

```
laravel-blog-search/
├── app/Models/Post.php              # Searchable model with metadata
├── app/Models/Category.php
├── app/Models/Tag.php
├── app/Http/Controllers/SearchController.php  # Search + filter logic
├── database/migrations/             # Schema for posts, categories, tags
├── database/seeders/BlogSeeder.php  # 12 sample posts with relationships
├── resources/views/posts/           # Blade templates (search + detail)
├── routes/web.php
└── .env.example
```

## License

MIT

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $post->title }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.7; }
        .container { max-width: 700px; margin: 0 auto; padding: 2rem 1rem; }
        h1 { font-size: 2rem; margin-bottom: 0.5rem; }
        .excerpt { font-size: 1.1rem; color: #64748b; margin-bottom: 2rem; }
        .body { white-space: pre-wrap; }
        .tags { margin-top: 2rem; display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .tag { background: #e0e7ff; color: #4338ca; padding: 0.2rem 0.7rem; border-radius: 20px; font-size: 0.8rem; }
        .back { display: inline-block; margin-bottom: 1rem; color: #6366f1; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <a href="{{ route('posts.search') }}" class="back">&larr; Back to search</a>
    <h1>{{ $post->title }}</h1>
    <p class="excerpt">{{ $post->excerpt }}</p>
    <div class="body">{{ $post->body }}</div>
    <div class="tags">
        @foreach($post->categories as $cat)
            <span class="tag">{{ $cat->name }}</span>
        @endforeach
        @foreach($post->tags as $tag)
            <span class="tag">{{ $tag->name }}</span>
        @endforeach
    </div>
</div>
</body>
</html>

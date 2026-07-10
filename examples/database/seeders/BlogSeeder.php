<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Laravel', 'slug' => 'laravel'],
            ['name' => 'Rust', 'slug' => 'rust'],
            ['name' => 'DevOps', 'slug' => 'devops'],
            ['name' => 'AI & ML', 'slug' => 'ai-ml'],
        ];

        foreach ($categories as $cat) {
            Category::create($cat);
        }

        $tags = ['tutorial', 'tips', 'performance', 'security', 'database', 'api', 'testing', 'beginner'];
        foreach ($tags as $tag) {
            Tag::create(['name' => $tag, 'slug' => $tag]);
        }

        $posts = [
            [
                'title' => 'Getting Started with Laravel Scout and LocalVector',
                'excerpt' => 'Learn how to add semantic search to your Laravel app in minutes.',
                'body' => 'Laravel Scout makes it trivial to integrate full-text search. With LocalVector, you get hybrid search combining keyword matching and vector similarity. This tutorial walks through installation, model setup, and querying.',
                'category' => 'laravel',
                'tags' => ['tutorial', 'beginner', 'api'],
            ],
            [
                'title' => 'Building a High-Performance API with Rust and Axum',
                'excerpt' => 'A deep dive into async Rust web servers using Axum and Tokio.',
                'body' => 'Rust delivers exceptional performance for web services. Axum provides a ergonomic framework built on Tower and Hyper. We cover routing, extractors, state management, and error handling patterns.',
                'category' => 'rust',
                'tags' => ['tutorial', 'performance', 'api'],
            ],
            [
                'title' => 'Understanding Vector Embeddings for Semantic Search',
                'excerpt' => 'What embeddings are, how they work, and why they power modern search.',
                'body' => 'Vector embeddings transform text into high-dimensional arrays that capture semantic meaning. Similar texts cluster together in vector space. This article explains embeddings from the ground up using practical examples.',
                'category' => 'ai-ml',
                'tags' => ['tutorial', 'tips'],
            ],
            [
                'title' => 'Docker Compose for Local Development: Best Practices',
                'excerpt' => 'Streamline your dev environment with well-structured compose files.',
                'body' => 'Docker Compose can manage multi-service development environments. This guide covers service definitions, healthchecks, named volumes, and hot-reload setups for a productive workflow.',
                'category' => 'devops',
                'tags' => ['tutorial', 'tips', 'performance'],
            ],
            [
                'title' => 'Hybrid Search: Combining Keyword and Semantic Results',
                'excerpt' => 'RRF fusion gives you the best of both worlds.',
                'body' => 'Reciprocal Rank Fusion (RRF) merges BM25 keyword rankings with vector similarity rankings. This hybrid approach outperforms either method alone. We explore the algorithm and tuning strategies.',
                'category' => 'ai-ml',
                'tags' => ['tutorial', 'database', 'performance'],
            ],
            [
                'title' => 'pgvector: Adding Vector Search to PostgreSQL',
                'excerpt' => 'Turn your existing Postgres into a vector database.',
                'body' => 'The pgvector extension adds vector data types and indexing to PostgreSQL. With HNSW indexes, similarity search becomes fast even on millions of documents. Learn installation, indexing, and query patterns.',
                'category' => 'database',
                'tags' => ['database', 'performance', 'tips'],
            ],
            [
                'title' => 'Writing Tests for Laravel Packages with Orchestra Testbench',
                'excerpt' => 'Test your package without booting a full Laravel application.',
                'body' => 'Orchestra Testbench provides a minimal Laravel testing harness. This article covers setup, test cases, mocking services, and CI configuration for your packages.',
                'category' => 'laravel',
                'tags' => ['testing', 'tutorial'],
            ],
            [
                'title' => 'Securing Your API with Bearer Token Authentication',
                'excerpt' => 'A practical guide to API key auth in Rust services.',
                'body' => 'Bearer token authentication is simple and effective for API security. We implement a middleware-based auth system in Axum, covering key generation, storage, and validation.',
                'category' => 'rust',
                'tags' => ['security', 'api', 'tutorial'],
            ],
            [
                'title' => 'Embedding Models Compared: Ollama vs OpenAI vs Cohere',
                'excerpt' => 'Which embedding provider should you choose?',
                'body' => 'We benchmark nomic-embed-text (local via Ollama), text-embedding-3-small (OpenAI), and embed-english-v3 (Cohere) on quality, speed, and cost. The results may surprise you.',
                'category' => 'ai-ml',
                'tags' => ['tips', 'performance'],
            ],
            [
                'title' => 'Zero-Downtime Deployment with Docker and GitHub Actions',
                'excerpt' => 'Automate your release pipeline from build to production.',
                'body' => 'Continuous deployment is within reach for small teams. This walkthrough demonstrates building multi-arch Docker images, pushing to a registry, and deploying with watchtower or compose.',
                'category' => 'devops',
                'tags' => ['tutorial', 'performance'],
            ],
            [
                'title' => 'Eloquent Tips: Optimizing Database Queries in Laravel',
                'excerpt' => 'Avoid the N+1 problem and other common pitfalls.',
                'body' => 'Eager loading, chunking, and selecting only needed columns can dramatically improve performance. This collection of tips covers the most impactful query optimizations in Laravel.',
                'category' => 'laravel',
                'tags' => ['tips', 'performance', 'database'],
            ],
            [
                'title' => 'Getting Started with Rust: A Guide for PHP Developers',
                'excerpt' => 'Transitioning from dynamic to static typing.',
                'body' => 'If you come from PHP, Rust can feel intimidating. This guide maps PHP concepts to Rust: traits are like interfaces, enums are more powerful, and the borrow checker is your friend. Practical examples included.',
                'category' => 'rust',
                'tags' => ['tutorial', 'beginner'],
            ],
        ];

        foreach ($posts as $postData) {
            $catSlug = $postData['category'];
            unset($postData['category']);
            $tagSlugs = $postData['tags'];
            unset($postData['tags']);

            $post = Post::create([
                'title' => $postData['title'],
                'slug' => Str::slug($postData['title']),
                'excerpt' => $postData['excerpt'],
                'body' => $postData['body'],
                'status' => 'published',
                'published_at' => now()->subDays(rand(1, 90)),
            ]);

            $cat = Category::where('slug', $catSlug)->first();
            if ($cat) {
                $post->categories()->attach($cat);
            }

            $tagIds = Tag::whereIn('slug', $tagSlugs)->pluck('id');
            $post->tags()->attach($tagIds);
        }
    }
}

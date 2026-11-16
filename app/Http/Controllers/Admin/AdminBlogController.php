<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminBlogController extends Controller
{
    /**
     * Post list with status filter and search.
     */
    public function index(Request $request)
    {
        $posts = BlogPost::query()
            ->with('user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(fn ($sub) => $sub
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%"));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => BlogPost::count(),
            'published' => BlogPost::where('status', 'published')->count(),
            'draft' => BlogPost::where('status', 'draft')->count(),
        ];

        return view('admin.blog.index', compact('posts', 'counts'));
    }

    public function create()
    {
        return view('admin.blog.create', ['post' => new BlogPost(['status' => 'draft'])]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePost($request);

        $post = BlogPost::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'slug' => $this->uniqueSlug($validated['title']),
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]));

        return redirect()->route('admin.blog.edit', $post)
            ->with('success', "Post \"{$post->title}\" created.");
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.edit', compact('post'));
    }

    public function update(Request $request, BlogPost $post)
    {
        $validated = $this->validatePost($request);

        $post->update(array_merge($validated, [
            'slug' => $post->status === 'published' && $post->published_at === null && $validated['status'] === 'published'
                ? $post->slug
                : $post->slug,
            'published_at' => $validated['status'] === 'published'
                ? ($post->published_at ?? now())
                : null,
        ]));

        return redirect()->route('admin.blog.edit', $post)
            ->with('success', "Post \"{$post->title}\" updated.");
    }

    /**
     * Publish/unpublish toggle.
     */
    public function togglePublish(BlogPost $post)
    {
        if ($post->status === 'published') {
            $post->update(['status' => 'draft']);

            return back()->with('success', "Post \"{$post->title}\" unpublished.");
        }

        $post->update([
            'status' => 'published',
            'published_at' => $post->published_at ?? now(),
        ]);

        return back()->with('success', "Post \"{$post->title}\" published.");
    }

    public function destroy(BlogPost $post)
    {
        $title = $post->title;
        $post->delete();

        return redirect()->route('admin.blog.index')
            ->with('success', "Post \"{$title}\" deleted.");
    }

    /**
     * Comment moderation queue.
     */
    public function comments(Request $request)
    {
        $comments = BlogComment::query()
            ->with(['blogPost', 'user'])
            ->when($request->filled('approved'), fn ($q) => $q->where('is_approved', $request->boolean('approved')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.blog.comments', compact('comments'));
    }

    public function approveComment(BlogComment $comment)
    {
        $comment->update(['is_approved' => ! $comment->is_approved]);

        return back()->with('success', 'Comment '.($comment->is_approved ? 'approved' : 'unapproved').'.');
    }

    public function destroyComment(BlogComment $comment)
    {
        $comment->delete();

        return back()->with('success', 'Comment deleted.');
    }

    protected function validatePost(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);
    }

    protected function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $i = 2;
        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}

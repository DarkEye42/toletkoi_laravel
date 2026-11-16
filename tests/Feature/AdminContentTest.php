<?php

namespace Tests\Feature;

use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 03 admin: blog post CRUD, comment moderation and CMS page management.
 */
class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        return $user;
    }

    // ---------- Blog posts ----------

    public function test_admin_can_list_blog_posts(): void
    {
        $admin = $this->makeAdmin();
        BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Dhaka Rent Guide 2026',
            'slug' => 'dhaka-rent-guide-2026',
            'content' => 'Content of the guide.',
            'status' => 'published',
        ]);

        $response = $this->actingAs($admin)->get('/admin/blog');

        $response->assertStatus(200);
        $response->assertSee('Dhaka Rent Guide 2026');
    }

    public function test_admin_can_create_a_blog_post(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post('/admin/blog', [
            'title' => 'Best Areas in Chattogram',
            'content' => 'Some detailed content.',
            'status' => 'published',
        ]);

        $response->assertRedirect();

        $post = BlogPost::where('title', 'Best Areas in Chattogram')->first();
        $this->assertNotNull($post);
        $this->assertSame('best-areas-in-chattogram', $post->slug);
        $this->assertSame('published', $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertSame($admin->id, $post->user_id);
    }

    public function test_blog_post_slug_is_unique(): void
    {
        $admin = $this->makeAdmin();
        BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Duplicate',
            'slug' => 'duplicate',
            'content' => 'First.',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->post('/admin/blog', [
            'title' => 'Duplicate',
            'content' => 'Second.',
            'status' => 'draft',
        ]);

        $this->assertSame(2, BlogPost::where('slug', 'like', 'duplicate%')->count());
    }

    public function test_admin_can_update_a_blog_post(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Old Title',
            'slug' => 'old-title',
            'content' => 'Old.',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->put("/admin/blog/{$post->id}", [
            'title' => 'New Title',
            'content' => 'New content.',
            'status' => 'published',
        ]);

        $response->assertRedirect();
        $post->refresh();
        $this->assertSame('New Title', $post->title);
        $this->assertSame('published', $post->status);
        $this->assertNotNull($post->published_at);
    }

    public function test_admin_can_toggle_publish(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Toggle',
            'slug' => 'toggle',
            'content' => 'Content.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->post("/admin/blog/{$post->id}/toggle-publish");
        $this->assertSame('draft', $post->fresh()->status);

        $this->actingAs($admin)->post("/admin/blog/{$post->id}/toggle-publish");
        $this->assertSame('published', $post->fresh()->status);
    }

    public function test_admin_can_delete_a_blog_post(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Delete me',
            'slug' => 'delete-me',
            'content' => 'Content.',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->delete("/admin/blog/{$post->id}");

        $response->assertRedirect(route('admin.blog.index'));
        $this->assertDatabaseMissing('blog_posts', ['id' => $post->id, 'deleted_at' => null]);
    }

    // ---------- Comments ----------

    public function test_admin_can_moderate_comments(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Post',
            'slug' => 'post',
            'content' => 'Content.',
            'status' => 'published',
        ]);
        $comment = BlogComment::create([
            'blog_post_id' => $post->id,
            'user_id' => $admin->id,
            'content' => 'Nice article!',
            'is_approved' => false,
        ]);

        $response = $this->actingAs($admin)->get('/admin/blog/comments');
        $response->assertStatus(200);
        $response->assertSee('Nice article!');

        $this->actingAs($admin)->post("/admin/blog/comments/{$comment->id}/approve");
        $this->assertTrue($comment->fresh()->is_approved);

        $this->actingAs($admin)->delete("/admin/blog/comments/{$comment->id}");
        $this->assertDatabaseMissing('blog_comments', ['id' => $comment->id]);
    }

    // ---------- CMS pages ----------

    public function test_admin_can_list_cms_pages(): void
    {
        $admin = $this->makeAdmin();
        CmsPage::create(['title' => 'About Us', 'slug' => 'about-us', 'content' => 'About content.']);

        $response = $this->actingAs($admin)->get('/admin/cms');

        $response->assertStatus(200);
        $response->assertSee('About Us');
    }

    public function test_admin_can_create_a_cms_page(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post('/admin/cms', [
            'title' => 'Privacy Policy',
            'content' => 'Our privacy policy.',
            'is_active' => '1',
        ]);

        $response->assertRedirect();

        $page = CmsPage::where('title', 'Privacy Policy')->first();
        $this->assertNotNull($page);
        $this->assertSame('privacy-policy', $page->slug);
        $this->assertTrue($page->is_active);
    }

    public function test_admin_can_update_a_cms_page(): void
    {
        $admin = $this->makeAdmin();
        $page = CmsPage::create(['title' => 'Terms', 'slug' => 'terms', 'content' => 'Old.']);

        $response = $this->actingAs($admin)->put("/admin/cms/{$page->id}", [
            'title' => 'Terms & Conditions',
            'content' => 'New content.',
        ]);

        $response->assertRedirect();
        $page->refresh();
        $this->assertSame('Terms & Conditions', $page->title);
        $this->assertSame('New content.', $page->content);
    }

    public function test_admin_can_toggle_cms_page_visibility(): void
    {
        $admin = $this->makeAdmin();
        $page = CmsPage::create(['title' => 'FAQ', 'slug' => 'faq', 'content' => 'FAQ content.', 'is_active' => true]);

        $this->actingAs($admin)->post("/admin/cms/{$page->id}/toggle-active");
        $this->assertFalse($page->fresh()->is_active);

        $this->actingAs($admin)->post("/admin/cms/{$page->id}/toggle-active");
        $this->assertTrue($page->fresh()->is_active);
    }

    public function test_admin_can_delete_a_cms_page(): void
    {
        $admin = $this->makeAdmin();
        $page = CmsPage::create(['title' => 'Obsolete', 'slug' => 'obsolete', 'content' => 'Content.']);

        $this->actingAs($admin)->delete("/admin/cms/{$page->id}");

        $this->assertDatabaseMissing('cms_pages', ['id' => $page->id]);
    }

    public function test_non_admin_cannot_access_content_management(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/blog')->assertStatus(403);
        $this->get('/admin/cms')->assertStatus(403);
        $this->get('/admin/blog/comments')->assertStatus(403);
    }
}

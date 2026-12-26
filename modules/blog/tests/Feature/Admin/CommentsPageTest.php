<?php

namespace Modules\Blog\Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Blog\Enums\CommentStatus;
use Modules\Blog\Models\Comment;
use Modules\Blog\Tests\TestCase;

class CommentsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    protected function base(): string
    {
        return '/admin/blog/comments';
    }

    public function test_super_admin_can_view_comments(): void
    {
        $comment = Comment::factory()->create([
            'name' => 'Jane Commenter',
            'content' => 'This is a visible comment body.',
            'status' => CommentStatus::Approved,
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('blog::comments.index')
            ->assertViewHas('comments', fn ($comments) => $comments->total() === 1
                && $comments->items()[0]['id'] === $comment->id)
            ->assertViewHas('abilities', fn (array $abilities) => array_key_exists('update', $abilities)
                && array_key_exists('delete', $abilities))
            ->assertSee(trans_or('blog.comments.title', 'Blog Comments'))
            ->assertSee('Jane Commenter')
            ->assertSee('This is a visible comment body.')
            ->assertSee('Approved')
            ->assertSee(route('admin.blog.comments.update', ['comment' => $comment->id]), false)
            ->assertSee(route('admin.blog.comments.destroy', ['comment' => $comment->id]), false)
            ->assertDontSee('title="Approve"', false);
    }

    public function test_pending_comment_shows_all_moderation_actions(): void
    {
        $comment = Comment::factory()->pending()->create();

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertSee('title="Approve"', false)
            ->assertSee('title="Reject"', false)
            ->assertSee('title="Mark as spam"', false)
            ->assertSee(route('admin.blog.comments.update', ['comment' => $comment->id]), false);
    }

    public function test_index_filters_comments_by_status(): void
    {
        $pending = Comment::factory()->pending()->create(['content' => 'Pending comment body']);
        Comment::factory()->create(['content' => 'Approved comment body', 'status' => CommentStatus::Approved]);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?status=pending')
            ->assertOk()
            ->assertViewIs('blog::comments.index')
            ->assertViewHas('comments', fn ($comments) => $comments->total() === 1
                && $comments->items()[0]['id'] === $pending->id)
            ->assertViewHas('filters', fn (array $filters) => $filters['status'] === 'pending')
            ->assertSee('Pending comment body')
            ->assertDontSee('Approved comment body');
    }

    public function test_index_filters_comments_by_search(): void
    {
        $match = Comment::factory()->create(['name' => 'Unique Searcher', 'content' => 'Unrelated words here']);
        Comment::factory()->create(['name' => 'Someone Else', 'content' => 'Another unrelated body']);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?search=Unique')
            ->assertOk()
            ->assertViewHas('comments', fn ($comments) => $comments->total() === 1
                && $comments->items()[0]['id'] === $match->id)
            ->assertSee('Unrelated words here')
            ->assertDontSee('Another unrelated body');
    }

    public function test_super_admin_can_update_comment_status(): void
    {
        $comment = Comment::factory()->pending()->create();

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$comment->id, ['status' => CommentStatus::Approved->value])
            ->assertRedirect();

        $this->assertSame(CommentStatus::Approved, $comment->fresh()->status);
    }

    public function test_update_validates_status(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$comment->id, ['status' => 'invalid'])
            ->assertSessionHasErrors('status');
    }

    public function test_super_admin_can_delete_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$comment->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }
}

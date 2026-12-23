<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use App\Support\ArticleHtml;
use Database\Seeders\LucknowNoidaArticlesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class LucknowNoidaArticlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_publishes_ten_valid_articles_once(): void
    {
        Storage::fake('local');
        try {
            $this->seed(LucknowNoidaArticlesSeeder::class);
            $this->fail('Import without an administrator must be refused.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('blog_posts', 0);
        }
        User::factory()->create()->forceFill(['role' => 'super_admin', 'is_active' => true])->save();
        $this->seed(LucknowNoidaArticlesSeeder::class);
        $this->seed(LucknowNoidaArticlesSeeder::class);

        $posts = BlogPost::withoutGlobalScope('business')->publiclyVisible()->with(['publicRevision', 'business'])->get();
        $this->assertCount(10, $posts);
        foreach ($posts as $post) {
            $revision = $post->publicRevision;
            $this->assertMatchesRegularExpression('/Lucknow|Noida/', implode(' ', $revision->tags), $post->slug);
            // Each one must still be saveable in the admin editor without edits.
            $this->assertLessThanOrEqual(140, mb_strlen($revision->title), $post->slug);
            $this->assertLessThanOrEqual(400, mb_strlen($revision->excerpt), $post->slug);
            $this->assertLessThanOrEqual(70, mb_strlen($revision->seo_title), $post->slug);
            $this->assertLessThanOrEqual(170, mb_strlen($revision->seo_description), $post->slug);
            $this->assertLessThanOrEqual(5, count($revision->tags), $post->slug);
            $this->assertGreaterThan(900, mb_strlen(ArticleHtml::text($revision->body)), $post->slug);
            $this->get($post->public_url)->assertOk()->assertSee($revision->title)->assertSee('Interior design reference image', false)->assertSee('Frequently asked questions');
            $this->get($revision->cover_url)->assertOk();
        }
        $this->get('/blog')->assertOk();
    }
}

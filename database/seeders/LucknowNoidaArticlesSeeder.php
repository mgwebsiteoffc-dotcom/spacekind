<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\User;
use App\Support\ArticleHtml;
use App\Support\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Explicit import of the Lucknow & Noida editorial guides. Never called by DatabaseSeeder. */
class LucknowNoidaArticlesSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->where('is_active', true)->orderBy('id')->get()->first(fn (User $user) => ! $user->isRetiredAdmin());
        if (! $admin) {
            throw new RuntimeException('Create a private super admin first. No articles were added.');
        }
        // Platform publications can only be created by an administrator.
        Auth::setUser($admin);
        $articles = require __DIR__.'/content/lucknow-noida-articles.php';
        $added = 0;
        foreach ($articles as $article) {
            // Never overwrite an article that exists, including one edited since import.
            if (BlogPost::withoutGlobalScope('business')->where('slug', $article['slug'])->exists()) {
                continue;
            }
            $cover = 'articles/platform/reference-'.$article['slug'].'.webp';
            if (! Storage::disk('local')->put($cover, file_get_contents(public_path('assets/interiors/'.$article['image'].'.webp')))) {
                throw new RuntimeException('Could not write the cover image. Check storage permissions.');
            }
            DB::transaction(function () use ($article, $admin, $cover) {
                $post = new BlogPost(['slug' => $article['slug']]);
                $post->forceFill(['created_by' => $admin->id, 'is_visible' => true, 'visible_from' => now()])->save();
                $post->revisions()->create([
                    'title' => $article['title'], 'excerpt' => $article['excerpt'], 'category' => $article['category'],
                    'body' => ArticleHtml::sanitize($article['body']), 'body_format' => 'html',
                    'faqs' => $article['faqs'], 'tags' => $article['tags'],
                    'seo_title' => $article['seo_title'], 'seo_description' => $article['seo_description'],
                    'cover_path' => $cover, 'cover_alt' => 'Interior design reference image, not a completed project',
                    'byline_mode' => 'business', 'author_name' => 'Spacekind editorial', 'status' => 'approved',
                    'publish_at' => now(), 'created_by' => $admin->id, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                ]);
                Audit::record('article.imported', $post);
            });
            $added++;
        }
        Auth::forgetGuards();
        $this->command?->info("Added {$added} Lucknow and Noida articles; skipped ".(count($articles) - $added).' already present.');
    }
}

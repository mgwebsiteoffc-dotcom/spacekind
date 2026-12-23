<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Support\ArticleHtml;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformAdminModulesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'super_admin', 'is_active' => true])->save();

        return $user;
    }

    public function test_popup_lead_is_managed_through_a_pipeline_by_the_super_admin_only(): void
    {
        $this->post('/project-brief', ['source' => 'popup', 'submission_key' => (string) Str::uuid(), 'name' => '=Popup visitor', 'phone' => '+919876543210', 'city' => 'Noida', 'floor_area' => 900, 'budget' => config('spacekind.budgets')[0], 'scope' => config('spacekind.services.home'), 'consent' => 1])->assertSessionHas('brief_received');
        $id = DB::table('platform_briefs')->value('id');
        $this->assertDatabaseHas('platform_briefs', ['id' => $id, 'source' => 'popup', 'status' => 'new']);
        $this->get('/admin/leads')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/leads/'.$id)->assertForbidden();

        $this->actingAs($this->admin());
        $this->get('/admin/leads?q=9876&city=Noida&status=new')->assertOk()->assertSee('Popup visitor')->assertSee('Website popup');
        $this->get('/admin/leads?status=won')->assertOk()->assertDontSee('Popup visitor');
        $this->patch('/admin/leads/'.$id, ['status' => 'contacted', 'follow_up_on' => today()->format('Y-m-d')])->assertSessionHasNoErrors();
        $this->post('/admin/leads/'.$id.'/notes', ['body' => 'Asked for a weekend call.'])->assertSessionHasNoErrors();
        $this->get('/admin/leads?due=1')->assertSee('Popup visitor');
        $this->get('/admin/leads/'.$id)->assertOk()->assertSee('Asked for a weekend call.')->assertSee('Status: New → Contacted');
        $this->assertStringContainsString("'=Popup visitor", $this->get('/admin/leads/export')->assertOk()->streamedContent());
        $this->delete('/admin/leads/'.$id)->assertRedirect('/admin/leads');
        $this->assertDatabaseCount('platform_briefs', 0);
        $this->assertDatabaseCount('platform_brief_notes', 0);
    }

    public function test_super_admin_creates_a_studio_whose_owner_can_sign_in_and_manages_its_logins(): void
    {
        $admin = $this->admin();
        $data = ['studio_name' => 'North Light Interiors', 'city' => 'Ghaziabad', 'name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'first-password-1', 'approve' => 1];
        $this->actingAs(User::factory()->create())->post('/admin/studios', $data)->assertForbidden();
        $this->actingAs($admin)->get('/admin/studios/create')->assertOk();
        $this->post('/admin/studios', $data)->assertRedirect('/admin/studios/north-light-interiors/edit');
        $business = Business::where('slug', 'north-light-interiors')->firstOrFail();
        $owner = User::where('email', 'asha@example.com')->firstOrFail();
        $this->assertSame(['owner', 'approved'], [$owner->role, $business->approval_status]);
        $this->assertDatabaseHas('subscriptions', ['business_id' => $business->id, 'status' => 'pilot']);
        $this->get('/admin/studios?q=asha')->assertOk()->assertSee('North Light Interiors');
        $this->get('/admin/studios/'.$business->slug.'/edit')->assertOk()->assertSee('asha@example.com');
        $this->patch('/admin/studios/'.$business->slug, ['studio_name' => 'North Light Studio', 'city' => 'Noida'])->assertSessionHasNoErrors();
        // A failed login form must not leak the person's name into the studio's name field.
        $this->from('/admin/studios/'.$business->slug.'/edit')->followingRedirects()->post('/admin/studios/'.$business->slug.'/logins', ['role' => 'staff', 'name' => 'Leaky Person', 'email' => 'asha@example.com', 'password' => 'another-password-3'])
            ->assertSee('name="studio_name" required minlength="3" maxlength="100" value="North Light Studio"', false);
        $this->patch('/admin/studios/'.$business->slug.'/logins/'.$admin->id, ['action' => 'toggle'])->assertNotFound();
        $this->patch('/admin/studios/'.$business->slug.'/logins/'.$owner->id, ['action' => 'password', 'password' => 'second-password-2'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => 'asha@example.com', 'password' => 'second-password-2'])->assertRedirect('/workspace');
        $this->get('/workspace')->assertOk();
        $this->post('/logout');
        $this->actingAs($admin)->patch('/admin/studios/'.$business->slug.'/logins/'.$owner->id, ['action' => 'toggle']);
        $this->post('/logout');
        $this->post('/login', ['email' => 'asha@example.com', 'password' => 'second-password-2'])->assertSessionHasErrors('email');
    }

    public function test_rich_editor_html_is_allow_listed_and_markdown_articles_still_render(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/blog/new')->assertOk()->assertSee('tinymce.min.js')->assertSee('name="body_format" value="html"', false);
        $article = ['title' => 'Planning a calm kitchen', 'excerpt' => 'A short and honest answer for someone planning a kitchen.', 'body_format' => 'html', 'category' => 'Planning & budgets', 'byline' => 'editorial', 'rights' => 1, 'intent' => 'publish'];
        $this->post('/admin/blog', $article + ['body' => '<p>&nbsp;</p><p><strong></strong></p>'.str_repeat('<p>&nbsp;</p>', 20)])->assertSessionHasErrors('body');
        $body = '<h2 style="text-align:center;color:red">Start with how you cook</h2><p onclick="x()">Measure the appliances and storage you already use before choosing any finish.</p><script>alert(1)</script><p><a href="javascript:alert(1)">bad</a> <a href="https://example.com">good</a><img src=x onerror=alert(1)></p>';
        $this->post('/admin/blog', $article + ['body' => $body])->assertSessionHasNoErrors();
        $this->get('/blog/planning-a-calm-kitchen')->assertOk()->assertSee('<h2 style="text-align: center;">Start with how you cook</h2>', false)->assertSee('href="https://example.com"', false)->assertDontSee('alert(1)', false)->assertDontSee('onclick', false)->assertDontSee('color:red', false);

        $this->post('/admin/blog', ['title' => 'Older markdown note', 'body' => "## A markdown heading\n\n".str_repeat('Plain words about materials. ', 4)] + array_diff_key($article, ['body_format' => 1]))->assertSessionHasNoErrors();
        $this->get('/blog/older-markdown-note')->assertOk()->assertSee('<h2>A markdown heading</h2>', false);
    }

    public function test_sanitizer_rejects_hostile_markup(): void
    {
        $this->assertSame('<p><a rel="nofollow ugc noopener noreferrer">x</a></p>', ArticleHtml::sanitize('<p><a href="//evil.example">x</a></p>'));
        $this->assertSame('', ArticleHtml::sanitize('<svg><script>alert(1)</script></svg><iframe src="https://x"></iframe>'));
        $this->assertStringNotContainsString('<img', ArticleHtml::sanitize('<p>&lt;img src=x&gt;</p><noscript><p title="</noscript><img src=x onerror=1>"></noscript>'));
    }
}

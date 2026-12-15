<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use App\Support\SafeMarkdown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_markdown_in_pages_and_categories_strips_raw_html_and_unsafe_links(): void
    {
        Page::create([
            'slug' => 'xss-check',
            'title' => 'XSS Check',
            'body' => "Safe text.\n\n<script>alert('xss')</script><img src=x onerror=alert(1)>\n\n[Click me](javascript:alert(1))",
            'is_published' => true,
            'is_indexable' => true,
        ]);

        $category = ServiceCategory::create([
            'slug' => 'xss-category',
            'name' => 'XSS Category',
            'summary' => 'Summary',
            'body' => "Guidance <script>alert('cat')</script> [Link](javascript:alert(2))",
            'is_published' => true,
        ]);

        $html = SafeMarkdown::toHtml("Safe text.\n\n<script>alert('xss')</script><img src=x onerror=alert(1)>\n\n[Click me](javascript:alert(1))");
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);

        $this->get(route('page', 'xss-check'))
            ->assertOk()
            ->assertSee('Safe text.')
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertDontSee('onerror=alert', false)
            ->assertDontSee('javascript:alert', false);

        $this->get(route('services.category', $category))
            ->assertOk()
            ->assertSee('Guidance')
            ->assertDontSee("<script>alert('cat')", false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_admin_page_and_article_cta_urls_reject_unsafe_schemes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $page = Page::create([
            'slug' => 'cta-check',
            'title' => 'CTA Check',
            'body' => 'Body text',
            'is_published' => true,
            'is_indexable' => true,
        ]);

        $this->actingAs($admin);

        foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', '//evil.example/phish'] as $badUrl) {
            $this->put(route('admin.pages.update', $page), [
                'title' => 'CTA Check',
                'body' => 'Body text',
                'cta_label' => 'Click',
                'cta_url' => $badUrl,
            ])->assertSessionHasErrors('cta_url');

            $this->post(route('admin.articles.store'), [
                'title' => 'Unsafe Article',
                'body' => 'Body',
                'cta_label' => 'Click',
                'cta_url' => $badUrl,
            ])->assertSessionHasErrors('cta_url');
        }

        $this->put(route('admin.pages.update', $page), [
            'title' => 'CTA Check',
            'body' => 'Body text',
            'cta_label' => 'Request a quote',
            'cta_url' => '/request-a-quotation',
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.articles.store'), [
            'title' => 'Safe Article',
            'body' => 'Body',
            'cta_label' => 'Visit',
            'cta_url' => 'https://itmbusinesssolutions.co.zw/packages',
        ])->assertSessionHasNoErrors();
    }

    public function test_security_headers_and_private_no_store_headers_are_applied(): void
    {
        $public = $this->get(route('home'))->assertOk();
        $public->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $adminResponse = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertTrue($adminResponse->baseResponse->headers->hasCacheControlDirective('no-store'));

        $consultant = User::factory()->consultant()->create();
        $consultantResponse = $this->actingAs($consultant)->get(route('consultant.customers.index'))->assertOk();
        $this->assertTrue($consultantResponse->baseResponse->headers->hasCacheControlDirective('no-store'));

        $settingsResponse = $this->actingAs($admin)->get(route('profile.edit'))->assertOk();
        $this->assertTrue($settingsResponse->baseResponse->headers->hasCacheControlDirective('no-store'));
    }

    public function test_user_role_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'mass-assign@example.com',
            'password' => 'password123',
            'role' => UserRole::Admin->value,
        ]);

        $this->assertSame(UserRole::Client, $user->refresh()->role);

        $user->fill(['role' => UserRole::Admin->value])->save();
        $this->assertSame(UserRole::Client, $user->refresh()->role);
    }

    public function test_image_uploads_reject_svgs_and_strip_polyglot_payloads_on_reencode(): void
    {
        Storage::fake('public_images');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        // SVG containing script is rejected
        $svg = UploadedFile::fake()->createWithContent('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->put(route('admin.images.update', 'tax'), ['image' => $svg])->assertSessionHasErrors('image');

        // PHP disguised as JPEG is rejected
        $fakeJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>');
        $this->put(route('admin.images.update', 'tax'), ['image' => $fakeJpg])->assertSessionHasErrors('image');

        // Valid JPEG with appended PHP polyglot payload is re-encoded cleanly without the payload
        $valid = UploadedFile::fake()->image('clean.jpg', 200, 120);
        $polyglotBytes = file_get_contents($valid->getRealPath())."\n<?php echo 'hacked'; ?>";
        $polyglot = UploadedFile::fake()->createWithContent('polyglot.jpg', $polyglotBytes);

        $this->put(route('admin.images.update', 'tax'), ['image' => $polyglot])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasNoErrors();

        $storedPath = Setting::get('media.tax');
        $this->assertNotNull($storedPath);
        $savedBytes = Storage::disk('public_images')->get(basename($storedPath));
        $this->assertIsString($savedBytes);
        $this->assertStringNotContainsString('<?php', $savedBytes);
        $this->assertStringNotContainsString('hacked', $savedBytes);
    }

    public function test_meta_webhook_uses_plain_text_verify_and_rejects_unconfigured_channels(): void
    {
        config()->set('inbox.meta.app_secret', 'secret-key');
        config()->set('inbox.meta.verify_token', 'verify-me');
        config()->set('inbox.meta.whatsapp_phone_id', '');

        $verify = $this->get(route('inbox.meta.verify', [
            'hub.mode' => 'subscribe',
            'hub.verify_token' => 'verify-me',
            'hub.challenge' => '12345',
        ]))->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $verify->headers->get('Content-Type'));

        $payload = ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['value' => [
            'metadata' => [],
            'messages' => [['id' => 'wamid.unconfigured', 'from' => '263771234567', 'type' => 'text', 'text' => ['body' => 'Should be ignored']]],
        ]]]]]];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $this->call('POST', route('inbox.meta.receive'), [], [], [], [
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'secret-key'),
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $this->assertDatabaseCount('inbox_messages', 0);
    }

    public function test_unpublished_service_id_is_rejected_on_quote_and_workspace_requests(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'draft-cat',
            'name' => 'Draft Category',
            'is_published' => true,
        ]);
        $draftService = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'internal-draft-service',
            'name' => 'Internal Draft Service',
            'is_published' => false,
        ]);

        $this->post(route('quote.store'), [
            'name' => 'Client',
            'email' => 'client@example.com',
            'service_id' => $draftService->id,
            'preferred_channel' => 'email',
            'consent' => '1',
        ])->assertSessionHasErrors('service_id');

        $client = User::factory()->create();
        $this->actingAs($client)->post(route('service-requests.store'), [
            'goal' => 'start-a-company',
            'service_id' => $draftService->id,
            'preferred_channel' => 'email',
            'consent' => '1',
        ])->assertSessionHasErrors('service_id');
    }
}

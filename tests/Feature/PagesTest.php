<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\MarkdownToSpipPage;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Tests\TestCase;

class PagesTest extends TestCase
{
    protected function tearDown(): void
    {
        // Trusted hosts live in a static on the Symfony request class
        Request::setTrustedHosts([]);

        parent::tearDown();
    }

    /**
     * Verifies that the home page loads successfully
     * and displays the main interface elements.
     */
    public function test_home_page_loads_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Markdown to SPIP');
        $response->assertSee('Markdown');
        $response->assertSee('SPIP');
    }

    /**
     * Verifies that the legal notice page loads successfully
     * and displays editor and hosting information.
     */
    public function test_mentions_legales_page_loads_successfully(): void
    {
        config([
            'legal.editor_name' => 'Acme',
            'legal.hosting.name' => 'OVH',
        ]);

        $response = $this->get('/mentions-legales');

        $response->assertStatus(200);
        $response->assertSee('Mentions légales');
        $response->assertSee('Qui publie ce site');
        $response->assertSee('Hébergeur');
        $response->assertSee('Acme');
        $response->assertSee('OVH');
    }

    public function test_mentions_legales_names_the_publication_director_and_the_host(): void
    {
        config([
            'legal.editor_name' => 'Acme',
            'legal.hosting.name' => 'OVH',
        ]);

        $this->get('/mentions-legales')
            ->assertSeeText('Éditeur et directeur de la publication')
            ->assertSeeText('Hébergeur')
            ->assertSeeText('OVH');
    }

    public function test_mentions_legales_describe_what_the_site_actually_keeps(): void
    {
        $this->get('/mentions-legales')
            ->assertSeeText('compteur qui expire au bout d\'une minute')
            ->assertSeeText('sept jours après la dernière modification')
            ->assertSee('href="'.route('stats').'"', false)
            ->assertSeeText(config()->string('session.cookie'))
            ->assertSeeText('CNIL')
            ->assertDontSeeText('Aucune analyse de trafic')
            ->assertDontSeeText(now()->format('d/m/Y'));
    }

    public function test_footer_marks_the_current_page(): void
    {
        $this->get('/mentions-legales')
            ->assertSee('href="/mentions-legales" aria-current="page"', false);
    }

    /**
     * Verifies that the legal notice page contains the noindex meta tag
     * to prevent indexing by search engines.
     */
    public function test_mentions_legales_has_noindex(): void
    {
        $response = $this->get('/mentions-legales');

        $response->assertSee('noindex', false);
    }

    /**
     * Verifies that the main security headers are present
     * (X-Frame-Options, X-Content-Type-Options, Referrer-Policy).
     * Note: HSTS is handled by Apache in production.
     */
    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    /**
     * Verifies that Content-Security-Policy is set
     * with baseline directives (default-src and frame-ancestors).
     */
    public function test_content_security_policy_is_set(): void
    {
        $response = $this->get('/');

        $response->assertHeader('Content-Security-Policy');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    /**
     * Verifies that Permissions-Policy disables sensitive APIs
     * (geolocation, camera, microphone, etc.).
     */
    public function test_permissions_policy_is_set(): void
    {
        $response = $this->get('/');

        $response->assertHeader('Permissions-Policy');
        $policy = $response->headers->get('Permissions-Policy');
        $this->assertNotNull($policy);

        $this->assertStringContainsString('geolocation=()', $policy);
        $this->assertStringContainsString('camera=()', $policy);
    }

    /**
     * Verifies that the /contact route redirects to mailto:
     * with the email configured in .env.
     */
    public function test_contact_redirects_to_mailto(): void
    {
        config(['legal.contact_email' => 'test@example.com']);

        $response = $this->get('/contact');

        $response->assertRedirect('mailto:test@example.com?subject=Contact');
    }

    public function test_contact_is_not_found_without_a_configured_email(): void
    {
        config(['legal.contact_email' => '']);

        $this->get('/contact')->assertNotFound();
    }

    /**
     * Verifies that the /contact route returns anti-cache headers
     * to prevent indexing and caching by browsers and bots.
     */
    public function test_contact_has_anti_cache_headers(): void
    {
        config(['legal.contact_email' => 'test@example.com']);

        $response = $this->get('/contact');

        $response->assertHeader('Cache-Control');
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertNotNull($cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);

        $response->assertHeader('Pragma', 'no-cache');
        $response->assertHeader('Expires', '0');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_sitemap_xml_serves_xml_with_home_url(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee('<urlset', false);
        $response->assertSee(url('/'), false);
        $response->assertSee('<lastmod>', false);
    }

    public function test_robots_txt_lists_disallows_and_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Disallow: /mentions-legales', false);
        $response->assertSee('Disallow: /stats', false);
        $response->assertSee('Disallow: /contact', false);
        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_english_home_loads(): void
    {
        $response = $this->get('/en');

        $response->assertStatus(200);
        $response->assertSee('<html lang="en"', false);
        $response->assertSee('Free, instant online converter');
    }

    public function test_english_legal_loads(): void
    {
        config([
            'legal.editor_name' => 'Acme',
            'legal.hosting.name' => 'OVH',
        ]);

        $response = $this->get('/en/legal');

        $response->assertStatus(200);
        $response->assertSee('Legal notice');
        $response->assertSee('Who publishes this site');
        $response->assertSee('Host');
    }

    public function test_english_stats_loads(): void
    {
        $response = $this->get('/en/stats');

        $response->assertStatus(200);
        $response->assertSee('Usage statistics');
        $response->assertSee('without recording any text or IP address');
    }

    public function test_english_contact_redirects(): void
    {
        config(['legal.contact_email' => 'test@example.com']);

        $response = $this->get('/en/contact');

        $response->assertRedirect('mailto:test@example.com?subject=Contact');
    }

    public function test_home_has_hreflang_alternates(): void
    {
        $response = $this->get('/');

        $response->assertSee('hreflang="fr"', false);
        $response->assertSee('hreflang="en"', false);
        $response->assertSee('hreflang="x-default"', false);
    }

    public function test_sitemap_includes_both_locales(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertSee(url('/').'</loc>', false);
        $response->assertSee(url('/en').'</loc>', false);
        $response->assertSee('hreflang="fr"', false);
        $response->assertSee('hreflang="en"', false);
    }

    /**
     * Verifies that outside local and tests, a Host other than APP_URL's,
     * subdomains included, is refused
     * instead of being echoed into the published absolute URLs.
     */
    public function test_foreign_host_is_refused_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.url' => 'https://md2spip.test']);

        $this->get('https://evil.example.net/sitemap.xml')->assertStatus(400);
        $this->get('https://evil.md2spip.test/sitemap.xml')->assertStatus(400);

        $response = $this->get('https://md2spip.test/sitemap.xml');

        $response->assertStatus(200);
        $response->assertSee('<loc>https://md2spip.test</loc>', false);
    }

    /**
     * Verifies that the JSON-LD block stays valid JSON and cannot be closed early,
     * even when a configured value carries a closing script tag.
     */
    public function test_structured_data_is_valid_json(): void
    {
        config(['legal.social.github' => 'https://example.test/</script><script>alert(1)</script>']);

        $response = $this->get('/');

        $response->assertDontSee('</script><script>alert(1)', false);

        $matched = preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $matches);
        $this->assertSame(1, $matched);

        $graph = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($graph);
        $this->assertArrayHasKey('@graph', $graph);
    }

    /**
     * Verifies that the social website link is only rendered for an http(s) URL.
     */
    public function test_legal_page_drops_a_non_http_website_link(): void
    {
        config(['legal.social.website' => 'javascript:alert(1)']);

        $response = $this->get('/mentions-legales');

        $response->assertStatus(200);
        $response->assertDontSee('javascript:alert(1)', false);
    }

    /**
     * Verifies that a request for a Livewire JS or CSS module, which no component
     * ships, is a 404 and does not write an error to the log.
     */
    public function test_livewire_module_requests_are_not_found_and_not_reported(): void
    {
        $log = storage_path('logs/livewire-modules-test.log');
        @unlink($log);
        config(['logging.default' => 'single', 'logging.channels.single.path' => $log]);

        $prefix = EndpointResolver::prefix();

        $this->get("{$prefix}/js/markdown-to-spip-page.js")->assertNotFound();
        $this->get("{$prefix}/css/does-not-exist.css")->assertNotFound();
        $this->get("{$prefix}/css/markdown-to-spip-page.global.css")->assertNotFound();

        $this->assertFileDoesNotExist($log);
    }

    public function test_guide_page_loads_in_both_locales(): void
    {
        $this->get('/guide')
            ->assertOk()
            ->assertSee('Convertir du Markdown en syntaxe SPIP')
            ->assertSee('Questions fréquentes')
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get('/en/guide')
            ->assertOk()
            ->assertSee('Convert Markdown to SPIP syntax')
            ->assertSee('hreflang="fr" href="'.url('/guide').'"', false);
    }

    /**
     * Verifies that the guide example is converted by the real converter.
     */
    public function test_guide_example_is_converted(): void
    {
        $this->get('/guide')
            ->assertSee('{{{Compte rendu de la réunion}}}')
            ->assertSee('-** lancement en {mars}');
    }

    /**
     * Verifies that the FAQ structured data is on the guide, where the FAQ is
     * visible, and that the deprecated HowTo node is gone.
     */
    public function test_faq_structured_data_is_only_on_the_guide(): void
    {
        $this->assertSame(['WebSite', 'Person', 'FAQPage'], $this->structuredDataTypes('/guide'));
        $this->assertSame(['WebSite', 'Person', 'WebApplication'], $this->structuredDataTypes('/'));
    }

    public function test_structured_data_strings_carry_no_html_entities(): void
    {
        $this->assertDoesNotMatchRegularExpression('/&#?\w+;/', $this->structuredDataBlock('/'));
        $this->assertDoesNotMatchRegularExpression('/&#?\w+;/', $this->structuredDataBlock('/guide'));
    }

    public function test_structured_data_person_carries_no_unshown_facts(): void
    {
        $this->get('/')->assertDontSee('"jobTitle"', false)->assertDontSee('"knowsAbout"', false);
    }

    public function test_guide_faq_states_the_real_limit_and_counters(): void
    {
        $this->get('/guide')
            ->assertSeeText(Number::format(MarkdownToSpipPage::MAX_LENGTH).' caractères par conversion')
            ->assertSeeText('compteurs anonymes par jour')
            ->assertDontSeeText(':max caractères');
    }

    public function test_guide_ends_with_a_way_back_to_the_converter(): void
    {
        $this->get('/guide')
            ->assertSee('href="'.route('home').'?example"', false)
            ->assertSeeText('Convertir un texte');

        $this->get('/')->assertDontSee('>Convertisseur</a>', false);
    }

    public function test_home_links_to_the_guide(): void
    {
        $this->get('/')->assertSee('href="/guide"', false);
        $this->get('/en')->assertSee('href="/en/guide"', false);
    }

    public function test_sitemap_includes_the_guide(): void
    {
        $this->get('/sitemap.xml')
            ->assertSee(url('/guide').'</loc>', false)
            ->assertSee(url('/en/guide').'</loc>', false);
    }

    /**
     * Verifies that the FAQ links are shown on the guide but kept out of the
     * structured data, whose answers stay plain text.
     */
    public function test_faq_links_are_shown_on_the_guide_only(): void
    {
        $this->get('/guide')
            ->assertSee('href="https://www.spip.net/fr_article1578.html"', false)
            ->assertSee('href="https://www.spip.net/fr"', false);

        $this->get('/en/guide')
            ->assertSee('href="https://www.spip.net/en_article4917.html"', false)
            ->assertSee('href="https://www.spip.net/en"', false);

        $this->get('/')->assertDontSee('"link"', false);
    }

    /**
     * Verifies that the secondary pages share the site footer and that the
     * guide has a table of contents pointing at its sections.
     */
    public function test_guide_has_a_table_of_contents_and_the_site_footer(): void
    {
        $guide = $this->get('/guide');

        foreach (['use-cases', 'example', 'syntax', 'limits', 'privacy', 'faq', 'api', 'project'] as $id) {
            $guide->assertSee('href="#'.$id.'"', false)->assertSee('id="'.$id.'"', false);
        }

        $guide->assertSee('href="/mentions-legales"', false);

        $this->get('/stats')->assertSee('href="/guide#api"', false);
        $this->get('/en/legal')->assertSee('href="/en/guide#api"', false);
    }

    /**
     * Verifies that the author name in the guide links to the personal site.
     */
    public function test_guide_links_the_author_name(): void
    {
        $this->get('/guide')->assertSee('développé par <a href="https://www.orsal.fr"', false);
        $this->get('/en/guide')->assertSee('developed by <a href="https://www.orsal.fr"', false);
    }

    private function structuredDataBlock(string $uri): string
    {
        $matched = preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $this->get($uri)->getContent(), $matches);

        $this->assertSame(1, $matched);

        return $matches[1];
    }

    /**
     * @return list<string>
     */
    private function structuredDataTypes(string $uri): array
    {
        /** @var array{'@graph': list<array{'@type': string|list<string>}>} $data */
        $data = json_decode($this->structuredDataBlock($uri), true, flags: JSON_THROW_ON_ERROR);

        return array_map(fn (array $node): string => is_array($node['@type']) ? $node['@type'][0] : $node['@type'], $data['@graph']);
    }
}

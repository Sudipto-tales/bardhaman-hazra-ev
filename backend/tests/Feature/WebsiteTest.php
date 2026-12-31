<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Step 16: public website pages generated from html/website/ (html/website/tools/to-blade.py). */
class WebsiteTest extends TestCase
{
    private function web(string $path = '/'): string
    {
        return 'http://'.config('app.web_domain').$path;
    }

    public function test_every_page_returns_200(): void
    {
        foreach (config('site.pages') as $page => $uri) {
            $this->get(route("site.$page"))->assertOk()->assertSee('<!DOCTYPE html>', false);
        }
        $this->assertCount(21, config('site.pages'));
    }

    public function test_app_download_button_links_the_apk_when_it_is_published(): void
    {
        config(['tracker.apk_url' => null]);
        $this->get('http://tracker.test/app-download-page')->assertOk()
            ->assertSee('href="#" data-soon="apk">', false)->assertSee('the link your office shares');

        config(['tracker.apk_url' => 'https://hazraelectricalbike.com/storage/app/tracker.apk']);
        $this->get('http://tracker.test/app-download-page')->assertOk()
            ->assertSee('href="https://hazraelectricalbike.com/storage/app/tracker.apk" data-soon="apk" data-href="live" download', false)
            ->assertSee('Download it here')->assertDontSee('the link your office shares');
    }

    public function test_pages_only_on_web_domain(): void
    {
        $this->get('http://'.config('app.api_domain').'/models')->assertNotFound();
        $this->get('http://'.config('app.admin_domain').'/models')->assertNotFound();
    }

    public function test_html_file_links_redirect_to_clean_urls(): void
    {
        $this->get($this->web('/models.html?q=matic%20s1'))->assertMovedPermanently()->assertRedirect($this->web('/models?q=matic%20s1'));
        $this->get($this->web('/index.html'))->assertRedirect(route('site.index'));
        $this->get($this->web('/privacy.html'))->assertRedirect($this->web('/privacy-policy'));
        $this->get($this->web('/warranty-free.html?vin=X1'))->assertRedirect($this->web('/warranty-registration?vin=X1'));
        $this->get($this->web('/warranty-paid.html'))->assertRedirect($this->web('/extended-warranty'));
        $this->get($this->web('/dealer-locator.html'))->assertRedirect($this->web('/showroom'));
        $this->get($this->web('/nope.html'))->assertNotFound();
    }

    public function test_app_privacy_notice_and_website_privacy_policy_are_separate(): void
    {
        $this->get($this->web('/privacy'))->assertOk()->assertSee(config('tracker.privacy_version'));
        $this->get($this->web('/privacy-policy'))->assertOk()->assertDontSee(config('tracker.privacy_version'));
    }

    public function test_nav_hides_the_open_page_link(): void
    {
        $hidden = '~<a hidden aria-hidden="true"\s+href="http://[^"/]+/models"~';
        $this->assertMatchesRegularExpression($hidden, $this->get(route('site.models'))->getContent());
        $this->assertDoesNotMatchRegularExpression($hidden, $this->get(route('site.contact'))->getContent());
    }

    public function test_forms_post_to_this_site_except_prototype_pages(): void
    {
        $live = '~<script>window\.HAZRA_API_BASE = \'http:\\\\/\\\\/'.preg_quote(config('app.web_domain'), '~').'(:\d+)?\';</script>~';
        foreach (config('site.pages') as $page => $uri) {
            $html = $this->get(route("site.$page"))->getContent();
            if (in_array($page, config('site.prototype'), true)) {
                $this->assertStringNotContainsString('HAZRA_API_BASE', $html, $page);
            } else {
                $this->assertMatchesRegularExpression($live, $html, $page);
                $this->assertLessThan(strpos($html, 'scripts/chrome.js'), strpos($html, 'HAZRA_API_BASE'), $page);
            }
        }
    }

    public function test_static_files_exist(): void
    {
        foreach (['styles/site.css', 'scripts/chrome.js', 'scripts/data.js', 'assets/hazraev.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }

    /** Footer contact + socials come from config (Settings-overridable), not hardcoded markup. */
    public function test_footer_shows_configured_company_contact(): void
    {
        config([
            'company.phone' => '+91 70 1234 5678',
            'company.email' => 'hello@dynamo.test',
            'company.social.instagram' => 'https://instagram.com/dynamo',
            'company.social.facebook' => null,  // unset → stays a "#" placeholder
        ]);

        $html = $this->get(route('site.index'))->getContent();

        $this->assertStringContainsString('hello@dynamo.test', $html);
        $this->assertStringContainsString('tel:+917012345678', $html);          // call link uses the digits
        $this->assertStringContainsString('https://wa.me/917012345678', $html);  // WhatsApp link too
        $this->assertStringContainsString('href="https://instagram.com/dynamo"', $html);
        $this->assertStringContainsString('class="s-fb" href="#"', $html);        // blank social → placeholder

        // the contact page's own call/email/WhatsApp blocks use the same config
        $contact = $this->get(route('site.contact'))->getContent();
        $this->assertStringContainsString('hello@dynamo.test', $contact);
        $this->assertStringContainsString('tel:+917012345678', $contact);
        $this->assertStringContainsString('https://wa.me/917012345678', $contact);
    }

    /** Markup unchanged: rendered page == design file once URLs are mapped back to relative file names. */
    public function test_rendered_pages_match_the_design(): void
    {
        $design = base_path('../html/website');
        if (! is_dir($design)) {
            $this->markTestSkipped('html/website not present');
        }
        $pageOf = array_flip(array_map(fn ($uri) => trim($uri, '/'), config('site.pages')));
        $host = 'http://'.preg_quote(config('app.web_domain'), '~').'(?::\d+)?';

        foreach (config('site.pages') as $page => $uri) {
            $html = $this->get(route("site.$page"))->getContent();
            $html = preg_replace('~<script>window\.HAZRA_API_BASE = [^<]*</script>~', '', $html); // partials/api (16b)
            $html = preg_replace('~<script id="models-data"[^>]*>.*?</script>~s', '', $html);       // DB lineup data (models page)
            $html = preg_replace('~<script id="home-data"[^>]*>.*?</script>~s', '', $html);         // DB family/lineup data (homepage, 19.2)
            $html = preg_replace('~<script id="listing-data"[^>]*>.*?</script>~s', '', $html);      // DB blog/news data (19)
            $html = preg_replace('~<script id="career-data"[^>]*>.*?</script>~s', '', $html);       // DB career openings (19.5)
            $html = preg_replace('~<script id="catalog-data"[^>]*>.*?</script>~s', '', $html);      // DB catalogue for data.js (partials/api)
            $html = preg_replace('~\.(css|js)\?v=\d+~', '.$1', $html);                              // asset_v() cache stamp
            $html = preg_replace("~$host/((?:assets|styles|scripts)/)~", '$1', $html);
            $html = preg_replace_callback("~$host(?:/([a-z0-9-]*))?(?=[\"?#])~", fn ($m) => $pageOf[$m[1] ?? ''].'.html', $html);

            $source = file_get_contents("$design/$page.html");
            $source = preg_replace_callback('~href="([a-z0-9-]+)\.html~', fn ($m) => 'href="'.config("site.aliases.$m[1]", $m[1]).'.html', $source);

            $this->assertSame($this->normalize($source), $this->normalize($html), "$page differs from html/website/$page.html");
        }
    }

    private function normalize(string $html): string
    {
        return preg_replace(['~\s+~', '~> <~'], [' ', '><'], trim($html));
    }
}

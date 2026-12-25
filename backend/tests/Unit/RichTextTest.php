<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

/** 18h §5: the editor's HTML is allow-listed to what the website's .prose styles. */
class RichTextTest extends TestCase
{
    public function test_keeps_article_markup_and_adds_heading_ids(): void
    {
        $html = RichText::clean('<h2>Range explained</h2><p>Text <strong>bold</strong> <em>it</em> <a href="/models">link</a></p>'
            .'<ul><li>One</li></ul><blockquote>Quote</blockquote><div class="fact"><b>Good to know</b> Tip</div>'
            .'<figure class="right"><img src="/storage/media/2026/12/a.jpg" alt="Storm"><figcaption>Storm</figcaption></figure><h2>Range explained</h2>');

        $this->assertStringContainsString('<h2 id="range-explained">Range explained</h2>', $html);
        $this->assertStringContainsString('<h2 id="range-explained-2">', $html);
        $this->assertStringContainsString('<a href="/models">link</a>', $html);
        $this->assertStringContainsString('<div class="fact"><b>Good to know</b> Tip</div>', $html);
        $this->assertStringContainsString('<figure class="right"><img src="/storage/media/2026/12/a.jpg" alt="Storm" loading="lazy"><figcaption>Storm</figcaption></figure>', $html);
        $this->assertStringContainsString('<blockquote>Quote</blockquote>', $html);
    }

    public function test_strips_scripts_handlers_styles_and_bad_urls(): void
    {
        $html = RichText::clean('<p style="color:red" onclick="x()">Hi <span class="big">there</span></p><script>alert(1)</script>'
            .'<a href="javascript:alert(1)">bad</a><img src="data:image/png;base64,AA" onerror="x()"><iframe src="https://x"></iframe>'
            .'<div class="evil">pasted</div><h1>Big</h1><a href="https://x.com" target="_blank">ok</a>');

        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('iframe', $html);
        $this->assertStringContainsString('<p>Hi there</p>', $html);
        $this->assertStringContainsString('<p>pasted</p>', $html);
        $this->assertStringContainsString('<h3>Big</h3>', $html);
        $this->assertStringContainsString('<a href="https://x.com" target="_blank" rel="noopener">ok</a>', $html);
    }

    public function test_empty_input_is_null(): void
    {
        $this->assertNull(RichText::clean(''));
        $this->assertNull(RichText::clean('<p></p>'));
        $this->assertNull(RichText::clean(null));
    }
}

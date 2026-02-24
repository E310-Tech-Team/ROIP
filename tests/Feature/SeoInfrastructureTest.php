<?php

namespace Tests\Feature;

use Tests\TestCase;

class SeoInfrastructureTest extends TestCase
{
    public function test_home_page_has_indexable_seo_metadata(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<link rel="canonical" href="'.route('home').'">', false);
        $response->assertSee('<meta property="og:type" content="website">', false);
    }

    public function test_login_page_has_noindex_metadata(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_sitemap_xml_is_available(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false);
        $response->assertSee('<loc>'.route('home').'</loc>', false);
    }

    public function test_robots_txt_is_available_and_references_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('Disallow: /dashboard');
        $response->assertSee('Sitemap: '.route('sitemap'));
    }
}

<?php

namespace Tests\Unit;

use App\Models\RccgRegion;
use App\Support\NominationLink;
use Tests\TestCase;

class NominationLinkTest extends TestCase
{
    private function region(int $id, string $name = 'REGION 7'): RccgRegion
    {
        $region = new RccgRegion(['name' => $name]);
        $region->id = $id;

        return $region;
    }

    public function test_key_is_16_hex_chars_and_stable_per_region(): void
    {
        config(['services.nomination.link_secret' => 'secret-a']);

        $key = NominationLink::key($this->region(7));

        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $key);
        $this->assertSame($key, NominationLink::key($this->region(7)));
        $this->assertNotSame($key, NominationLink::key($this->region(8)));
        $this->assertSame(substr(hash_hmac('sha256', 'nominate:7', 'secret-a'), 0, 16), $key);
    }

    public function test_rotating_the_secret_invalidates_links_and_app_key_is_the_fallback(): void
    {
        $region = $this->region(7);
        config(['services.nomination.link_secret' => 'secret-a']);
        $old = NominationLink::key($region);

        config(['services.nomination.link_secret' => 'secret-b']);
        $this->assertFalse(NominationLink::isValid($region, $old));

        config(['services.nomination.link_secret' => null, 'app.key' => 'base64:fallback']);
        $this->assertSame(substr(hash_hmac('sha256', 'nominate:7', 'base64:fallback'), 0, 16), NominationLink::key($region));
    }

    public function test_is_valid_rejects_non_strings_and_wrong_keys(): void
    {
        $region = $this->region(7);

        $this->assertTrue(NominationLink::isValid($region, NominationLink::key($region)));
        $this->assertFalse(NominationLink::isValid($region, null));
        $this->assertFalse(NominationLink::isValid($region, ['x']));
        $this->assertFalse(NominationLink::isValid($region, 'abc'));
    }

    public function test_url_is_absolute_from_app_url(): void
    {
        config(['app.url' => 'https://hub.example/', 'services.nomination.link_secret' => 'secret-a']);

        $this->assertSame(
            'https://hub.example/nominate?region=region-7&k='.NominationLink::key($this->region(7)),
            NominationLink::url($this->region(7))
        );
    }
}

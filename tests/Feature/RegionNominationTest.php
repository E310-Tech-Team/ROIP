<?php

namespace Tests\Feature;

use App\Exceptions\RegionAlreadyNominatedException;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Notifications\NominationReceipt;
use App\Services\RegionNominationService;
use App\Support\NominationLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegionNominationTest extends TestCase
{
    use RefreshDatabase;

    private const POSITIONS = [
        'chairman', 'vice_chairman', 'secretary',
        'member_1', 'member_2', 'member_3', 'member_4',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function validPayload(RccgRegion $region, array $overrides = []): array
    {
        $nominees = [];
        foreach (self::POSITIONS as $i => $key) {
            $nominees[$key] = [
                'name' => 'Nominee '.($i + 1),
                'phone_country_code' => '+234',
                'phone_national' => '80123456'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'email' => '',
            ];
        }

        return array_replace_recursive([
            'region_id' => $region->id,
            'nominees' => $nominees,
            'submitter' => [
                'name' => 'Pastor Submitter',
                'phone_country_code' => '+234',
                'phone_national' => '8099999999',
                'email' => '',
                'role' => 'Regional secretary',
            ],
            'confirm_agreed' => '1',
            'confirm_consent' => '1',
            'k' => NominationLink::key($region),
            'website' => '',
        ], $overrides);
    }

    private function linkFor(RccgRegion $region): string
    {
        return '/nominate?region='.\Illuminate\Support\Str::slug($region->name).'&k='.NominationLink::key($region);
    }

    public function test_valid_link_fixes_the_region_and_shows_the_form_without_a_dropdown(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 12']);
        RccgRegion::create(['name' => 'REGION 13']);

        $response = $this->get($this->linkFor($region));

        $response->assertOk();
        $response->assertSee('Reach4Christ Regional Team Nomination');
        $response->assertSee('REGION 12');
        $response->assertDontSee('REGION 13');
        $response->assertDontSee('<select id="region_id"', false);
        $response->assertSee('name="region_id" value="'.$region->id.'"', false);
        $response->assertSee('name="k" value="'.NominationLink::key($region).'"', false);
        $response->assertSeeInOrder(['Chairman', 'Vice Chairman', 'Secretary', 'Member 1', 'Member 2', 'Member 3', 'Member 4']);
        $response->assertSee('Regional Coordinator');
        $response->assertSee('info@reach4christ.org');
        $response->assertSee('31 Dec 2027');
        $response->assertSee('the nominees have agreed to their details being shared', false);
    }

    public function test_region_can_be_addressed_by_id_with_a_valid_key(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 12']);

        $this->get('/nominate?region='.$region->id.'&k='.NominationLink::key($region))->assertSee('name="nominees[chairman][name]"', false);
    }

    public function test_missing_or_wrong_key_shows_friendly_message_and_no_form(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 12']);
        $other = RccgRegion::create(['name' => 'REGION 13']);

        foreach (['/nominate', '/nominate?region=region-12', '/nominate?region=region-12&k=0000000000000000',
            '/nominate?region=region-12&k='.NominationLink::key($other), '/nominate?region=nope&k=abc',
            '/nominate?region[]=x&k[]=y'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('Please use the nomination link sent to your region.');
            $response->assertSee('info@reach4christ.org');
            $response->assertDontSee('name="nominees[chairman][name]"', false);
            $response->assertDontSee('<form', false);
        }
    }

    public function test_public_page_never_reveals_which_regions_have_submitted(): void
    {
        $open = RccgRegion::create(['name' => 'REGION 1']);
        $done = RccgRegion::create(['name' => 'REGION 2']);
        $this->post('/nominate', $this->validPayload($done))->assertRedirect();

        $this->get($this->linkFor($open))->assertOk()->assertDontSee('Nomination received')->assertDontSee('REGION 2');
        $this->get('/nominate')->assertDontSee('REGION 2')->assertDontSee('Nomination received');
    }

    public function test_already_submitted_region_with_valid_link_shows_message_with_date_but_no_names(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $this->post('/nominate', $this->validPayload($region))->assertRedirect();

        $response = $this->get($this->linkFor($region));

        $response->assertOk();
        $response->assertSee("Your region's nomination has already been received", false);
        $response->assertSee(now()->format('d M Y'));
        $response->assertSee('info@reach4christ.org');
        $response->assertDontSee('Nominee 1');
        $response->assertDontSee('Pastor Submitter');
        $response->assertDontSee('<form', false);
    }

    public function test_post_with_tampered_key_or_region_is_rejected(): void
    {
        $mine = RccgRegion::create(['name' => 'REGION 5']);
        $other = RccgRegion::create(['name' => 'REGION 6']);

        $wrongKey = $this->validPayload($mine, ['k' => '0000000000000000']);
        $this->post('/nominate', $wrongKey)->assertSessionHasErrors('region_id');

        $noKey = $this->validPayload($mine);
        unset($noKey['k']);
        $this->post('/nominate', $noKey)->assertSessionHasErrors('region_id');

        $swapped = $this->validPayload($mine, ['region_id' => $other->id]);
        $this->post('/nominate', $swapped)->assertSessionHasErrors('region_id');

        $this->post('/nominate', $this->validPayload($mine, ['k' => ['x']]))->assertSessionHasErrors('region_id');
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_consent_checkbox_is_required(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region);
        unset($payload['confirm_consent']);

        $this->post('/nominate', $payload)->assertSessionHasErrors('confirm_consent');
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_received_page_masks_email_and_does_not_keep_the_reference_in_the_session(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $this->post('/nominate', $this->validPayload($region, ['submitter' => ['email' => 'jane.doe@example.com']]))->assertRedirect();

        $this->get(route('nominate.received'))->assertOk()
            ->assertSee('j***@example.com')
            ->assertDontSee('jane.doe@example.com');
        $this->get(route('nominate.received'))->assertRedirect(route('nominate.create'));
    }

    public function test_receipt_greeting_cannot_inject_markdown_or_html(): void
    {
        $notification = new NominationReceipt('NOM-ABCD', 'REGION 5', '[click](http://evil.example) <b>x</b>');

        $html = (string) $notification->toMail((object) [])->render();

        $this->assertStringNotContainsString('<a href="http://evil.example"', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }

    public function test_valid_submission_stores_seven_nominees_and_submitter_and_shows_reference(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);

        $response = $this->post('/nominate', $this->validPayload($region));

        $response->assertRedirect(route('nominate.received'));
        $nomination = RegionNomination::with('nominees')->firstOrFail();
        $this->assertSame($region->id, $nomination->rccg_region_id);
        $this->assertMatchesRegularExpression('/^NOM-[A-Z0-9]{4}$/', $nomination->reference);
        $this->assertSame('Pastor Submitter', $nomination->submitter_name);
        $this->assertSame('+2348099999999', $nomination->submitter_phone);
        $this->assertCount(7, $nomination->nominees);
        $this->assertSame(self::POSITIONS, $nomination->nominees->sortBy('position_order')->pluck('position')->values()->all());
        $this->assertSame('+2348012345600', $nomination->nominees->firstWhere('position', 'chairman')->phone);

        $this->get(route('nominate.received'))
            ->assertOk()
            ->assertSee($nomination->reference)
            ->assertSee('REGION 5');
    }

    public function test_leading_zero_in_national_number_is_dropped(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region, ['nominees' => ['chairman' => ['phone_national' => '08012345678']]]);

        $this->post('/nominate', $payload)->assertRedirect(route('nominate.received'));

        $this->assertSame('+2348012345678', RegionNomination::firstOrFail()->nominees->firstWhere('position', 'chairman')->phone);
    }

    public function test_second_submission_for_same_region_is_rejected(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $this->post('/nominate', $this->validPayload($region))->assertRedirect(route('nominate.received'));

        $second = $this->validPayload($region, ['submitter' => ['name' => 'Someone Else']]);
        $response = $this->from('/nominate')->post('/nominate', $second);

        $response->assertSessionHasErrors('region_id');
        $this->assertStringContainsString('already submitted', session('errors')->first('region_id'));
        $this->assertSame(1, RegionNomination::count());
        $this->assertSame('Pastor Submitter', RegionNomination::first()->submitter_name);
    }

    public function test_database_enforces_one_nomination_per_region(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $row = [
            'rccg_region_id' => $region->id,
            'submitter_name' => 'A',
            'submitter_phone' => '+2348000000000',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        \DB::table('region_nominations')->insert($row + ['reference' => 'NOM-AAAA']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        \DB::table('region_nominations')->insert($row + ['reference' => 'NOM-BBBB']);
    }

    public function test_service_maps_a_lost_race_on_the_region_unique_index_to_the_friendly_error(): void
    {
        // Simulates the second of two simultaneous submissions: validation passed
        // for both, then the other one committed first.
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $this->post('/nominate', $this->validPayload($region))->assertRedirect(route('nominate.received'));
        $nominees = array_fill_keys(self::POSITIONS, ['name' => 'Late Nominee', 'phone' => '+2348011111111', 'email' => null]);

        try {
            app(RegionNominationService::class)->submit(
                $region->id,
                ['name' => 'Late Submitter', 'phone' => '+2348022222222'],
                $nominees,
                '127.0.0.1',
            );
            $this->fail('Expected RegionAlreadyNominatedException');
        } catch (RegionAlreadyNominatedException $e) {
            $this->assertStringContainsString('already submitted', $e->getMessage());
        }

        $this->assertSame(1, RegionNomination::count());
        $this->assertSame(7, RegionNominee::count());
        $this->assertSame('Pastor Submitter', RegionNomination::first()->submitter_name);
    }

    public function test_full_international_number_in_the_national_box_is_not_double_prefixed(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region, ['nominees' => ['chairman' => ['phone_national' => '+234 801 234 5678']]]);

        $this->post('/nominate', $payload)->assertRedirect(route('nominate.received'));

        $this->assertSame('+2348012345678', RegionNomination::firstOrFail()->nominees->firstWhere('position', 'chairman')->phone);
    }

    public function test_missing_chairman_name_and_phone_are_rejected(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region, ['nominees' => ['chairman' => [
            'name' => '', 'phone_national' => '',
        ]]]);

        $response = $this->post('/nominate', $payload);

        $response->assertSessionHasErrors(['nominees.chairman.name', 'nominees.chairman.phone']);
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_bad_phone_number_is_rejected(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region, ['nominees' => ['secretary' => ['phone_national' => '12ab']]]);

        $this->post('/nominate', $payload)->assertSessionHasErrors('nominees.secretary.phone');
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_duplicate_phone_numbers_within_one_submission_are_rejected(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region);
        $payload['nominees']['member_4']['phone_national'] = $payload['nominees']['chairman']['phone_national'];

        $this->post('/nominate', $payload)->assertSessionHasErrors('nominees.member_4.phone');
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_review_checkbox_and_submitter_are_required(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $payload = $this->validPayload($region, ['submitter' => ['name' => '']]);
        unset($payload['confirm_agreed']);

        $this->post('/nominate', $payload)->assertSessionHasErrors(['submitter.name', 'confirm_agreed']);
    }

    public function test_unknown_region_and_r4c_team_are_rejected(): void
    {
        $r4c = RccgRegion::firstOrCreate(['name' => 'R4C Team']);

        $this->post('/nominate', $this->validPayload($r4c))->assertSessionHasErrors('region_id');
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_honeypot_rejects_submission(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);

        $response = $this->post('/nominate', $this->validPayload($region, ['website' => 'http://spam.example']));

        $response->assertSessionHasErrors('website');
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_post_is_rate_limited_per_ip(): void
    {
        $region = RccgRegion::create(['name' => 'REGION 5']);
        $bad = $this->validPayload($region, ['website' => 'x']);

        for ($i = 0; $i < 30; $i++) {
            $this->post('/nominate', $bad)->assertStatus(302);
        }

        $this->post('/nominate', $this->validPayload($region))->assertStatus(429);
        $this->assertSame(0, RegionNomination::count());
    }

    public function test_receipt_email_is_sent_only_when_submitter_gave_email(): void
    {
        Notification::fake();
        $one = RccgRegion::create(['name' => 'REGION 1']);
        $two = RccgRegion::create(['name' => 'REGION 2']);

        $this->post('/nominate', $this->validPayload($one))->assertRedirect();
        Notification::assertNothingSent();

        $this->post('/nominate', $this->validPayload($two, ['submitter' => ['email' => 'sub@example.com']]))->assertRedirect();
        Notification::assertSentOnDemand(NominationReceipt::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'sub@example.com');
    }

    public function test_received_page_without_a_submission_redirects_to_form(): void
    {
        $this->get(route('nominate.received'))->assertRedirect(route('nominate.create'));
    }
}

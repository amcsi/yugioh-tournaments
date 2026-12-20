<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecordVisitTest extends TestCase
{
    private const CHROME_ANDROID = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Mobile Safari/537.36';

    private const GOOGLEBOT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    private function visit(array $payload = [], string $userAgent = self::CHROME_ANDROID, string $ip = '203.0.113.7', array $server = [])
    {
        // sendBeacon posts a plain-text body to avoid a CORS preflight.
        return $this->call(
            'POST',
            '/api/visits',
            server: [
                'HTTP_USER_AGENT' => $userAgent,
                'REMOTE_ADDR' => $ip,
                'CONTENT_TYPE' => 'text/plain;charset=UTF-8',
            ] + $server,
            content: json_encode($payload + ['path' => '/', 'referrer' => 'https://www.google.com/search?q=yugioh']),
        );
    }

    public function test_stores_an_anonymised_visit(): void
    {
        $this->visit()->assertNoContent();

        $visit = DB::table('visits')->sole();
        $this->assertSame('/', $visit->path);
        $this->assertSame('google.com', $visit->referrer_host);
        $this->assertSame('Chrome Mobile', $visit->browser);
        $this->assertSame('Android', $visit->os);
        $this->assertSame('smartphone', $visit->device);
        $this->assertSame(64, strlen($visit->visitor_hash));

        $row = json_encode($visit);
        $this->assertStringNotContainsString('203.0.113.7', $row);
        $this->assertStringNotContainsString('Pixel 8', $row);
    }

    public function test_same_visitor_gets_same_hash_within_a_day_but_not_across_days(): void
    {
        CarbonImmutable::setTestNow('2026-10-21 08:00:00');
        $this->visit();
        $this->visit();
        $this->visit(ip: '198.51.100.1');

        CarbonImmutable::setTestNow('2026-10-22 08:00:00');
        $this->visit();

        $hashes = DB::table('visits')->orderBy('id')->pluck('visitor_hash');
        $this->assertSame($hashes[0], $hashes[1]);
        $this->assertNotSame($hashes[0], $hashes[2]);
        $this->assertNotSame($hashes[0], $hashes[3]);
    }

    public function test_uses_netlify_client_ip_when_proxied_through_netlify(): void
    {
        // Two different visitors arriving through the same Netlify edge + nginx-proxy hop.
        $this->visit(ip: '172.18.0.5', server: ['HTTP_X_NF_CLIENT_CONNECTION_IP' => '203.0.113.7']);
        $this->visit(ip: '172.18.0.5', server: ['HTTP_X_NF_CLIENT_CONNECTION_IP' => '198.51.100.1']);
        // The first visitor again, hitting the API directly.
        $this->visit(ip: '203.0.113.7');

        $hashes = DB::table('visits')->orderBy('id')->pluck('visitor_hash');
        $this->assertNotSame($hashes[0], $hashes[1]);
        $this->assertSame($hashes[0], $hashes[2]);
    }

    public function test_ignores_invalid_netlify_client_ip(): void
    {
        $this->visit(ip: '203.0.113.7', server: ['HTTP_X_NF_CLIENT_CONNECTION_IP' => 'not-an-ip']);
        $this->visit(ip: '203.0.113.7');

        $hashes = DB::table('visits')->orderBy('id')->pluck('visitor_hash');
        $this->assertSame($hashes[0], $hashes[1]);
    }

    public function test_uses_forwarded_ip_from_the_servers_reverse_proxy(): void
    {
        $this->visit(ip: '172.18.0.5', server: ['HTTP_X_FORWARDED_FOR' => '203.0.113.7']);
        $this->visit(ip: '203.0.113.7');

        $hashes = DB::table('visits')->orderBy('id')->pluck('visitor_hash');
        $this->assertSame($hashes[0], $hashes[1]);
    }

    public function test_ignores_bots(): void
    {
        $this->visit(userAgent: self::GOOGLEBOT)->assertNoContent();

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_internal_referrer_is_not_stored(): void
    {
        $this->visit(
            ['referrer' => 'https://www.yugiohverseny.hu/?store=metagame'],
            server: ['HTTP_ORIGIN' => 'https://yugiohverseny.hu'],
        );

        $this->assertNull(DB::table('visits')->value('referrer_host'));
    }

    public function test_tolerates_garbage_body(): void
    {
        $this->call('POST', '/api/visits', server: ['HTTP_USER_AGENT' => self::CHROME_ANDROID], content: 'not json')
            ->assertNoContent();

        $this->assertNull(DB::table('visits')->value('path'));
    }
}

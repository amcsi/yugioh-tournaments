<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use DeviceDetector\ClientHints;
use DeviceDetector\DeviceDetector;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cookieless, GDPR-friendly visit counting: neither the IP nor the full user
 * agent is stored, only a hash salted with a secret that is replaced daily.
 */
class RecordVisitController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $userAgent = (string) $request->userAgent();
        $detector = new DeviceDetector($userAgent, ClientHints::factory($request->server->all()));
        $detector->discardBotInformation();
        $detector->parse();

        if ($userAgent === '' || $detector->isBot()) {
            return response()->noContent();
        }

        // sendBeacon posts a text/plain body, so decode it ourselves.
        $payload = json_decode($request->getContent(), true);
        $payload = is_array($payload) ? $payload : [];

        $now = CarbonImmutable::now();

        DB::table('visits')->insert([
            'visited_at' => $now,
            'visitor_hash' => hash('sha256', $this->dailySalt($now)."\n".$request->ip()."\n".$userAgent),
            'path' => $this->string($payload['path'] ?? null, 255),
            'referrer_host' => $this->referrerHost($payload['referrer'] ?? null, $request),
            'browser' => $this->string($detector->getClient('name'), 64),
            'os' => $this->string($detector->getOs('name'), 64),
            'device' => $this->string($detector->getDeviceName(), 32),
            'screen_width' => is_int($payload['screenWidth'] ?? null) && $payload['screenWidth'] > 0 && $payload['screenWidth'] < 65536
                ? $payload['screenWidth']
                : null,
        ]);

        return response()->noContent();
    }

    /**
     * A single cache entry is overwritten each day, so yesterday's salt
     * doesn't linger and hashes can't be linked across days.
     */
    private function dailySalt(CarbonImmutable $now): string
    {
        $today = $now->toDateString();
        $salt = Cache::get('visits:salt');

        if (! is_array($salt) || ($salt['date'] ?? null) !== $today) {
            $salt = ['date' => $today, 'value' => Str::random(64)];
            Cache::forever('visits:salt', $salt);
        }

        return $salt['value'];
    }

    private function referrerHost(mixed $referrer, Request $request): ?string
    {
        $host = is_string($referrer) ? parse_url($referrer, PHP_URL_HOST) : null;
        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = Str::of($host)->lower()->chopStart('www.')->toString();
        $originHost = parse_url((string) $request->header('Origin'), PHP_URL_HOST);
        if (is_string($originHost) && Str::of($originHost)->lower()->chopStart('www.')->toString() === $host) {
            return null;
        }

        return $this->string($host, 255);
    }

    private function string(mixed $value, int $maxLength): ?string
    {
        return is_string($value) && $value !== '' ? mb_substr($value, 0, $maxLength) : null;
    }
}

<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;
use App\Models\WpCampaign;
use App\Models\WpCampaignContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Open / click tracking for native email campaigns. No auth — the signed token
 * in the URL is the key (and it can only ever flip a recipient to read/clicked,
 * never read data out). Mirrors MailTrixy's TrackingController, adapted to the
 * WpCampaignContact rows the WhatsApp/email campaign analytics already read.
 */
class EmailTrackingController extends Controller
{
    // 1x1 transparent GIF.
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    /** Signed token for a (campaign, contact) pair — tamper-proof, not secret. */
    public static function token(int $campaignId, int $contactId): string
    {
        return substr(hash_hmac('sha256', $campaignId . ':' . $contactId, (string) config('app.key')), 0, 16);
    }

    private function recipient(int $campaignId, int $contactId, string $token): ?WpCampaignContact
    {
        if (! hash_equals(self::token($campaignId, $contactId), $token)) {
            return null;
        }

        return WpCampaignContact::query()
            ->where('campaign_id', $campaignId)
            ->where('contact_id', $contactId)
            ->first();
    }

    /** Open pixel — marks the recipient read (and delivered) once, returns a GIF. */
    public function open(int $campaign, int $contact, string $token)
    {
        try {
            $row = $this->recipient($campaign, $contact, $token);
            if ($row && ! $row->read_at) {
                $data = ['read_at' => now()];
                if (! $row->delivered_at) {
                    $data['delivered_at'] = now();
                }
                $row->forceFill($data)->saveQuietly();
                optional(WpCampaign::find($campaign))->recomputeAggregates();
            }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-TRACK] open failed: ' . $e->getMessage());
        }

        return response(base64_decode(self::PIXEL), 200, [
            'Content-Type'  => 'image/gif',
            'Content-Length' => 43,
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
            'Expires'       => 'Thu, 01 Jan 1970 00:00:00 GMT',
        ]);
    }

    /** Click redirect — marks the recipient clicked (+ read/delivered), then 302s. */
    public function click(int $campaign, int $contact, string $token, Request $request)
    {
        $url = (string) $request->query('u', '');
        $target = $url !== '' ? base64_decode(strtr($url, '-_', '+/'), true) : '';
        // Only ever bounce to an absolute http(s) link; anything else → home.
        if (! is_string($target) || ! preg_match('#^https?://#i', $target)) {
            $target = url('/');
        }

        try {
            $row = $this->recipient($campaign, $contact, $token);
            if ($row) {
                $data = ['click_count' => (int) $row->click_count + 1];
                if (! $row->clicked)      { $data['clicked'] = 1; }
                if (! $row->clicked_at)   { $data['clicked_at'] = now(); }
                if (! $row->read_at)      { $data['read_at'] = now(); }
                if (! $row->delivered_at) { $data['delivered_at'] = now(); }
                $row->forceFill($data)->saveQuietly();
                optional(WpCampaign::find($campaign))->recomputeAggregates();
            }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-TRACK] click failed: ' . $e->getMessage());
        }

        return redirect()->away($target);
    }
}

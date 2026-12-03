<?php

namespace App\Models;

use App\Models\Concerns\LogsNotifications;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ported from D:\wadesk_2806\New folder\app\Models\Contact.php.
 * Stripped: belongsToMany(Broadcast) — broadcasts model not yet ported.
 */
class Contact extends Model
{
    use HasFactory, LogsNotifications, SoftDeletes;

    protected $fillable = [
        'user_id',
        'workspace_id',
        'company_id',
        'title',
        'first_name',
        'middle_name',
        'last_name',
        'name',
        // Operator-set label that OVERRIDES the WhatsApp profile name everywhere.
        'display_name',
        'language',
        'address',
        'contact_group',
        'email',
        'country_code',
        'mobile',
        'mobile_hash',
        'channel',
        'channel_uid',
        'msg',
        'subject',
        'image',
        'is_unsubscribed',
        'unsubscribed_at',
        'is_blocked',
        'blocked_at',
        'custom_attributes',
        // Click-to-WhatsApp / lead-ad source: which ad brought this person in.
        'attribution',
    ];

        protected $casts = [
        'name'              => 'encrypted',
        'display_name'      => 'encrypted',
        'mobile'            => 'encrypted',
        'email'             => 'encrypted',
        'contact_group'     => 'encrypted:array',
        'custom_attributes' => 'array',
        'attribution'       => 'array',
        'is_unsubscribed'   => 'boolean',
        'unsubscribed_at'   => 'datetime',
        'is_blocked'        => 'boolean',
        'blocked_at'        => 'datetime',
        'deleted_at'        => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault();
    }

    /**
     * Sales Pipeline deals attached to this contact — open ones first so the
     * contact record + the inbox panel show what's actively in play. Drives
     * the "this person already has 2 open deals" context competitors sell.
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class)
            ->orderByRaw("CASE status WHEN 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('id');
    }

    /** The company/organization this contact belongs to (Phase 1 B2B layer). */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Workspace-shared visibility — every member of the current
     * workspace sees every contact in it. Pre-migration rows fall
     * back to the original creator only.
     */
    /**
     * Contacts who have NOT opted out — the audience any bulk send is allowed
     * to touch. Keeps false AND null (never-set) so only an explicit opt-out
     * is dropped; a legacy row with a NULL flag is still a subscriber.
     *
     * Use this on every campaign / broadcast / scheduled audience query. It
     * exists because the same filter was hand-written in two controllers and
     * simply forgotten in a third (/scheduled), which meant a customer who
     * replied STOP kept receiving scheduled messages.
     */
    public function scopeSubscribed(Builder $q): Builder
    {
        return $q->where(function ($w) {
            $w->where('is_unsubscribed', false)->orWhereNull('is_unsubscribed');
        });
    }

    public function scopeForCurrentWorkspace(Builder $q): Builder
    {
        $user = auth()->user();
        if (!$user) return $q->whereRaw('1=0');
        $uId  = (int) $user->id;
        $wsId = (int) ($user->current_workspace_id ?? 0);
        return $q->where(function ($qq) use ($wsId, $uId) {
            $qq->where('workspace_id', $wsId)
               ->orWhere(function ($qqq) use ($uId) {
                   $qqq->whereNull('workspace_id')->where('user_id', $uId);
               });
        });
    }

    /**
     * Resolve display initials for avatar placeholders.
     * Falls back to "?" when name is empty.
     */
    public function getInitialsAttribute(): string
    {
        $source = $this->name ?: trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        if ($source === '') {
            return '?';
        }
        $parts = preg_split('/\s+/', trim($source));
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last) ?: '?';
    }

    /**
     * Flow auto-enrollment trigger — fire FlowEnrollmentService::onGroupJoin
     * whenever a group id is NEWLY added to the contact's group list. Any
     * active+published flow with trigger_kind='group_join' and
     * trigger_value=<gid> picks up the contact.
     *
     * The `contact_group` column is an encrypted JSON array of group ids
     * (denormalized — there's no pivot table). We diff old vs new on
     * every save so every write site (controller create/update, import,
     * bulk move) goes through this single funnel.
     */
    /**
     * Longest NATIONAL (subscriber) number for a dial code — i.e. the number a
     * merchant types into a CSV, without the country code.
     *
     * Used to decide "is this already international, or still national?".
     * A plain length cut-off of 10 is India-shaped and breaks elsewhere: a
     * Brazilian mobile in area code 55 is 55987654321 — eleven digits that
     * happen to START with Brazil's own dial code. Comparing prefixes can't
     * separate "55 the area code" from "55 the country code", and a flat
     * length rule leaves it national-but-unprefixed.
     *
     * The rule works because an ALREADY international number is always
     * strlen(cc) + national, which is by definition longer than the national
     * maximum — so it never matches and never gets double-prefixed.
     *
     * Default 10 covers most of the world; only the longer plans are listed.
     */
    private static function nationalLength(string $ccDigits): int
    {
        return [
            '49'  => 11,  // Germany
            '55'  => 11,  // Brazil — area codes collide with the dial code
            '86'  => 11,  // China
            '62'  => 12,  // Indonesia
            '43'  => 11,  // Austria
            '31'  => 10,  // Netherlands
            '81'  => 10,  // Japan
            '61'  => 9,   // Australia
            '27'  => 9,   // South Africa
            '254' => 9,   // Kenya
            '971' => 9,   // UAE
            '66'  => 9,   // Thailand
            '84'  => 9,   // Vietnam
        ][$ccDigits] ?? 10;
    }

    /**
     * Canonicalise a phone to bare digits, country-code-prefixed, so the same
     * number stored as (cc + mobile) OR joined in `mobile` compares equal.
     */
    public static function canonicalizePhone(?string $cc, ?string $mobile): string
    {
        $m = preg_replace('/\D+/', '', (string) $mobile);
        if ($m === '') return '';
        // Strip a leading international dial prefix ("00971…" == "971…") so the
        // same number typed either way dedups to one contact.
        if (strlen($m) > 2 && str_starts_with($m, '00')) {
            $m = substr($m, 2);
        }
        $c = preg_replace('/\D+/', '', (string) $cc);
        if ($c !== '' && !str_starts_with($m, $c)) {
            $m = $c . $m;
        }
        return $m;
    }

    /**
     * The saved contact's display NAME for a phone number (digits, international),
     * or null if no saved contact / no name. Uses the indexed mobile_hash (mobile
     * itself is encrypted), so it's a single fast lookup — safe to call per inbound
     * message. Request-memoised so repeated numbers in one render don't re-query.
     */
    public static function nameForPhone(int $workspaceId, ?string $digits): ?string
    {
        static $cache = [];
        $d = preg_replace('/\D+/', '', (string) $digits);
        if (strlen($d) < 6) return null;
        $key = $workspaceId . ':' . $d;
        if (array_key_exists($key, $cache)) return $cache[$key];

        $name = null;
        try {
            $hash = static::hashPhone(null, $d);
            if ($hash) {
                // display_name WINS over name — it is the operator's explicit
                // "show this label instead" instruction. Both are encrypted, so
                // they can't be COALESCE'd in SQL; read the row and pick in PHP.
                $row = static::query()
                    ->where('workspace_id', $workspaceId)
                    ->where('mobile_hash', $hash)
                    ->first(['display_name', 'name']);
                $found = $row ? trim((string) ($row->display_name ?: $row->name)) : '';
                $name  = $found !== '' ? $found : null;
            }
        } catch (\Throwable $e) { /* lookup non-fatal */ }

        return $cache[$key] = $name;
    }

    /**
     * Resolve (or create) the Contact for a non-phone social-channel DM sender
     * — TikTok / Telegram / Facebook. Keyed by (workspace, channel, channel_uid)
     * so a repeat DM re-uses the same row rather than duplicating. Fills the
     * display name / avatar the first time and tags the lead with its source.
     * Never throws — a contact-capture failure must not break message ingest.
     */
    public static function forSocialSender(int $workspaceId, string $channel, string $uid, ?string $name = null, ?string $image = null, ?string $sourceLabel = null): ?self
    {
        $channel = strtolower(trim($channel));
        $uid     = trim($uid);
        if ($workspaceId <= 0 || $channel === '' || $uid === '') {
            return null;
        }
        try {
            $contact = static::withTrashed()->firstOrNew([
                'workspace_id' => $workspaceId,
                'channel'      => $channel,
                'channel_uid'  => $uid,
            ]);
            if ($contact->trashed()) {
                $contact->restore();
            }
            $isNew = ! $contact->exists;
            if ($isNew) {
                $contact->name = ($name !== null && trim($name) !== '') ? trim($name) : ucfirst($channel).' user';
                $contact->msg  = $sourceLabel ?: ('Source: '.ucfirst($channel).' DM');
            } elseif ($name !== null && trim($name) !== '' && (string) $contact->name === '') {
                $contact->name = trim($name);
            }
            // Backfill an avatar when we first learn one.
            if ($image !== null && trim($image) !== '' && (string) $contact->image === '') {
                $contact->image = trim($image);
            }
            $contact->save();

            return $contact;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[CONTACT] social capture failed ('.$channel.'): '.$e->getMessage());

            return null;
        }
    }

    /** Deterministic lookup key for a phone (mobile is encrypted → not queryable). */
    public static function hashPhone(?string $cc, ?string $mobile): ?string
    {
        $canon = static::canonicalizePhone($cc, $mobile);
        return $canon === '' ? null : hash('sha256', $canon);
    }

    /**
     * Find the existing workspace contact for a phone number — the ONE place
     * every capture path asks "do we already have this number?" so a webhook,
     * inbound message, campaign or flow can never spawn a duplicate.
     *
     * Two tiers:
     *   1) exact canonical hash (indexed, the common case), then
     *   2) an UNAMBIGUOUS trailing-9-digit match — the same national subscriber
     *      digits stored in a different dialing shape (MX mobiles gain a "1"
     *      after the cc, AR a "9", trunk "0"s appear/disappear, the cc lives in
     *      a separate column). Accept it ONLY when exactly one contact shares
     *      the tail, so two genuinely different customers are never merged.
     */
    public static function findByPhone(int $workspaceId, ?string $rawPhone, ?string $countryCode = null): ?self
    {
        if ($workspaceId <= 0) return null;
        $incoming = static::canonicalizePhone($countryCode, $rawPhone);
        if (strlen($incoming) < 6) return null;

        $hash = static::hashPhone($countryCode, $rawPhone);
        if ($hash) {
            $c = static::query()
                ->where('workspace_id', $workspaceId)
                ->where('mobile_hash', $hash)
                ->first();
            if ($c) return $c;
        }

        // Fallback scan runs ONLY when the exact hash missed (i.e. this looks
        // like a new number), so the hot path stays a single indexed lookup.
        $tail = substr($incoming, -9);
        if (strlen($tail) < 9) return null;
        $hits = static::query()
            ->where('workspace_id', $workspaceId)
            ->get()
            ->filter(function ($c) use ($tail) {
                $stored = static::canonicalizePhone($c->country_code, $c->mobile);
                return $stored !== '' && strlen($stored) >= 9 && substr($stored, -9) === $tail;
            });
        return $hits->count() === 1 ? $hits->first() : null;
    }

    /**
     * Auto-capture a manually-entered number as a contact (dedup by phone within
     * the workspace via findByPhone). Called from every place a raw number is
     * typed to send — broadcasts, campaigns, scheduled, quick-send, chat, and
     * inbound/webhook capture — so numbers a user messages once are never lost
     * AND an already-existing number is REUSED, never duplicated. Returns the
     * existing/created contact, or null when the input isn't a usable phone.
     * Never throws.
     */
    public static function rememberPhone(int $workspaceId, ?int $userId, ?string $rawPhone, ?string $name = null, ?string $countryCode = null): ?self
    {
        try {
            $digits = preg_replace('/\D+/', '', (string) $rawPhone);
            if (strlen($digits) < 6) return null; // not a real phone
            if (!static::hashPhone($countryCode, $rawPhone)) return null;

            // Reuse an existing contact for this number in ANY dialing shape.
            $existing = static::findByPhone($workspaceId, $rawPhone, $countryCode);
            if ($existing) {
                // Backfill the WhatsApp profile name from the inbound webhook when
                // the contact has NO name yet (e.g. a CSV-imported number that
                // never had one). Fill-blank only — an operator-curated name is
                // never overwritten. Without this, such a contact stayed nameless
                // even after Meta sent a profile name, so campaign {{name}} /
                // {{first_name}} resolved to empty.
                if ($name !== null && trim($name) !== '' && trim((string) $existing->name) === '') {
                    try { $existing->forceFill(['name' => trim($name)])->save(); } catch (\Throwable $e) {}
                }
                return $existing;
            }

            // If a soft-deleted contact exists with this number, restore it.
            $hash = static::hashPhone($countryCode, $rawPhone);
            if ($hash) {
                $trashed = static::onlyTrashed()
                    ->where('workspace_id', $workspaceId)
                    ->where('mobile_hash', $hash)
                    ->first();
                if ($trashed) {
                    $trashed->restore();
                    if ($name !== null && trim($name) !== '' && empty($trashed->name)) {
                        $trashed->name = trim($name);
                        $trashed->save();
                    }
                    return $trashed;
                }
            }

            return static::create([
                'workspace_id' => $workspaceId,
                'user_id'      => $userId,
                'mobile'       => (string) $rawPhone,
                'country_code' => $countryCode ?: null,
                'name'         => ($name !== null && trim($name) !== '') ? trim($name) : null,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('[CONTACT-CAPTURE] rememberPhone failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Contact-level tags (contact_tag pivot). Attaching one from /contacts is
     * what fires the flow `tag_added` audience trigger — see
     * ContactsController::attachTag → FlowEnrollmentService::onTagAdded.
     */
    public function tags(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Tag::class, 'contact_tag')
            ->withTimestamps()
            ->withPivot('added_by');
    }

    protected static function booted(): void
    {
        // Rescue a country code that arrived as a custom ATTRIBUTE instead of
        // the real column.
        //
        // An import once wrote the CSV's country_code into custom_attributes and
        // left the column null. Nothing downstream looks there — the contacts
        // list, the export and the campaign recipient builder all compose the
        // number as `country_code . mobile` — so 1,046 contacts rendered and
        // SENT as bare national numbers (6387118205 instead of 916387118205),
        // while the card still showed a reassuring "Country Code: 91" chip
        // drawn from the attribute. Promoting it here covers every write path
        // (CSV import, REST API, extension, mobile app) rather than patching
        // each one and missing the next.
        static::saving(function (Contact $contact) {
            $attrs = is_array($contact->custom_attributes) ? $contact->custom_attributes : [];
            if (trim((string) $contact->country_code) === '' && isset($attrs['country_code'])) {
                $cc = preg_replace('/\D+/', '', (string) $attrs['country_code']);
                if ($cc !== '') {
                    $contact->country_code = '+' . $cc;
                    unset($attrs['country_code']);          // drop the misleading chip
                    $contact->custom_attributes = $attrs ?: null;
                }
            }
        });

        // Store the number in full international form once the country code is
        // known.
        //
        // Readers compose it as `country_code . mobile`, but ONLY when mobile
        // doesn't already start with the dial code — a guard that cannot tell
        // "91" the country code from "91" the first two digits of the number.
        // So an Indian 10-digit mobile like 9124545265 was treated as already
        // prefixed and rendered/sent as +9124545265, dropping the +91 entirely.
        // Roughly one Indian mobile in ten starts with 91, so a 1,000-row import
        // silently mangles ~100 numbers.
        //
        // Normalising on write removes the ambiguity: the stored value genuinely
        // begins with the dial code at full length, so every reader is correct
        // without changing a single one of them. Numbers longer than 10 digits
        // already carry their country code and are left alone.
        static::saving(function (Contact $contact) {
            $cc  = preg_replace('/\D+/', '', (string) $contact->country_code);
            $mob = preg_replace('/\D+/', '', (string) $contact->mobile);
            if ($cc !== '' && $mob !== '' && strlen($mob) <= static::nationalLength($cc)) {
                $contact->mobile = $cc . $mob;
            }
        });

        // Keep the queryable phone hash in lock-step with the encrypted mobile
        // on EVERY write, so dedup + lookups work without decrypting every row.
        // Registered LAST so it hashes the rescued country code AND the
        // normalised number.
        static::saving(function (Contact $contact) {
            $contact->mobile_hash = static::hashPhone($contact->country_code, $contact->mobile);
        });

        static::created(function (Contact $contact) {
            // New-contact flow trigger (trigger_kind='contact_created').
            try { app(\App\Services\Flow\FlowEnrollmentService::class)->onContactCreated($contact); }
            catch (\Throwable $e) { \Log::warning('Flow onContactCreated: ' . $e->getMessage()); }

            // Drip campaigns share this event point rather than adding their
            // own, so the two systems can never disagree about when a contact
            // "was created".
            try { app(\App\Services\Drip\DripRunner::class)->onContactCreated($contact); }
            catch (\Throwable $e) { \Log::warning('Drip onContactCreated: ' . $e->getMessage()); }

            $groups = is_array($contact->contact_group) ? $contact->contact_group : [];
            foreach ($groups as $gid) {
                $gid = (int) $gid;
                if ($gid > 0) {
                    try { app(\App\Services\Flow\FlowEnrollmentService::class)->onGroupJoin($contact, $gid); }
                    catch (\Throwable $e) { \Log::warning('Flow onGroupJoin (created): ' . $e->getMessage()); }

                    try { app(\App\Services\Drip\DripRunner::class)->onGroupJoin($contact, $gid); }
                    catch (\Throwable $e) { \Log::warning('Drip onGroupJoin (created): ' . $e->getMessage()); }
                }
            }
        });

        static::updated(function (Contact $contact) {
            // Opt-in (re-subscribe) flow trigger: is_unsubscribed true→false.
            // Safe no-op if the column is absent (wasChanged returns false).
            if ($contact->wasChanged('is_unsubscribed') && !$contact->is_unsubscribed && $contact->getOriginal('is_unsubscribed')) {
                try { app(\App\Services\Flow\FlowEnrollmentService::class)->onOptIn($contact); }
                catch (\Throwable $e) { \Log::warning('Flow onOptIn: ' . $e->getMessage()); }
            }

            if (!$contact->wasChanged('contact_group')) return;
            $oldRaw = $contact->getOriginal('contact_group');
            // The original value comes back as the raw (still-encrypted)
            // string when cast=encrypted:array. Decrypt manually so the
            // diff works on plain arrays.
            $old = [];
            if (is_array($oldRaw)) {
                $old = $oldRaw;
            } elseif (is_string($oldRaw) && $oldRaw !== '') {
                try {
                    $decrypted = decrypt($oldRaw);
                    $old = is_array($decrypted)
                        ? $decrypted
                        : (is_string($decrypted) ? (json_decode($decrypted, true) ?: []) : []);
                } catch (\Throwable $e) {
                    $old = [];
                }
            }
            $new = is_array($contact->contact_group) ? $contact->contact_group : [];
            $added = array_diff(array_map('strval', $new), array_map('strval', $old));
            foreach ($added as $gid) {
                $gid = (int) $gid;
                if ($gid > 0) {
                    try { app(\App\Services\Flow\FlowEnrollmentService::class)->onGroupJoin($contact, $gid); }
                    catch (\Throwable $e) { \Log::warning('Flow onGroupJoin (updated): ' . $e->getMessage()); }

                    try { app(\App\Services\Drip\DripRunner::class)->onGroupJoin($contact, $gid); }
                    catch (\Throwable $e) { \Log::warning('Drip onGroupJoin (updated): ' . $e->getMessage()); }
                }
            }
        });
    }
}

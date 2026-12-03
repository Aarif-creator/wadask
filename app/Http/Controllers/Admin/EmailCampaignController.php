<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendEmailCampaignBatchJob;
use App\Mail\EmailCampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Scaling;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * /admin/email-campaigns — compose and send email to the platform's REGISTERED
 * USERS via the admin-configured SMTP (/admin/settings/mail). Supports starter
 * "announcement" templates (price / terms / policy / feature / general) so the
 * admin can one-click a change notice. Recipients opted out via the unsubscribe
 * link are always excluded. Sending is chunked into queued batch jobs.
 */
class EmailCampaignController extends Controller
{
    /** Recipients per batch job. */
    private const BATCH = 100;

    // -----------------------------------------------------------------
    // Starter announcement templates. Keyed slug => [label, subject, body].
    // {{name}} / {{email}} / {{unsubscribe_url}} are substituted at send time.
    // -----------------------------------------------------------------
    public static function templates(): array
    {
        $app = config('app.name');
        return [
            'price' => [
                'label'   => __('Pricing / plan change'),
                'subject' => __('An update to our pricing'),
                'body'    => "<p>" . __('Hi {{name}},') . "</p>"
                    . "<p>" . __("We're writing to let you know that we've updated our pricing. The new plans and rates are now live on our website.") . "</p>"
                    . "<p>" . __('Your current plan is not affected until your next renewal. You can review the latest pricing any time from your account.') . "</p>"
                    . "<p>" . __('Thank you for being with :app.', ['app' => $app]) . "</p>",
            ],
            'terms' => [
                'label'   => __('Terms & Conditions update'),
                'subject' => __("We've updated our Terms & Conditions"),
                'body'    => "<p>" . __('Hi {{name}},') . "</p>"
                    . "<p>" . __('We have updated our Terms & Conditions. The changes take effect immediately and apply to your continued use of our service.') . "</p>"
                    . "<p>" . __('We encourage you to review the updated Terms on our website.') . "</p>"
                    . "<p>" . __('Thank you,') . "<br>" . $app . "</p>",
            ],
            'policy' => [
                'label'   => __('Privacy / Policy / About update'),
                'subject' => __("We've updated our policies"),
                'body'    => "<p>" . __('Hi {{name}},') . "</p>"
                    . "<p>" . __('We have made updates to our policies. Please take a moment to review the latest version on our website.') . "</p>"
                    . "<p>" . __('If you have any questions, just reply to this email.') . "</p>"
                    . "<p>" . __('Thank you,') . "<br>" . $app . "</p>",
            ],
            'feature' => [
                'label'   => __('New feature / product update'),
                'subject' => __("Something new on :app", ['app' => $app]),
                'body'    => "<p>" . __('Hi {{name}},') . "</p>"
                    . "<p>" . __("We've just shipped a new feature we think you'll love. Log in to your account to try it out.") . "</p>"
                    . "<p>" . __('As always, we would love to hear your feedback.') . "</p>"
                    . "<p>" . __('Thanks,') . "<br>" . $app . "</p>",
            ],
            'general' => [
                'label'   => __('General announcement'),
                'subject' => '',
                'body'    => "<p>" . __('Hi {{name}},') . "</p>\n<p></p>",
            ],
        ];
    }

    public function index(Request $request): View
    {
        $campaigns = EmailCampaign::query()
            ->with('admin:id,name')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total'    => EmailCampaign::query()->count(),
            'sent'     => EmailCampaign::query()->where('status', 'sent')->count(),
            'sending'  => EmailCampaign::query()->whereIn('status', ['queued', 'sending'])->count(),
            'opted_out'=> User::query()->whereNotNull('email_opt_out_at')->count(),
        ];

        return view('admin.email-campaigns.index', [
            'campaigns'      => $campaigns,
            'stats'          => $stats,
            'mailConfigured' => $this->mailConfigured(),
            'reminders'      => [
                'enabled' => \App\Services\Billing\PlanExpiryReminderService::enabled(),
                'days'    => (string) SystemSetting::get('plan_expiry_mail_days', \App\Services\Billing\PlanExpiryReminderService::DEFAULT_DAYS),
                'time'    => \App\Services\Billing\PlanExpiryReminderService::sendTime(),
                'tz'      => \App\Services\Billing\PlanExpiryReminderService::timezone(),
                'subject' => (string) SystemSetting::get('plan_expiry_mail_subject', \App\Services\Billing\PlanExpiryReminderService::DEFAULT_SUBJECT),
                'body'    => (string) SystemSetting::get('plan_expiry_mail_body', \App\Services\Billing\PlanExpiryReminderService::DEFAULT_BODY),
            ],
            'timezones'      => timezone_identifiers_list(),
        ]);
    }

    public function create(Request $request): View
    {
        $templates = self::templates();
        $selected  = (string) $request->query('template', '');
        if ($selected !== '' && ! isset($templates[$selected])) {
            $selected = '';
        }

        return view('admin.email-campaigns.create', [
            'templates'      => $templates,
            'selected'       => $selected,
            'mergeFields'    => EmailCampaign::mergeFields(),
            'segmentCount'   => $this->recipientQuery('all')->count(),
            'mailConfigured' => $this->mailConfigured(),
            'scaling'        => Scaling::enabled(),
        ]);
    }

    public function show(int $id): View
    {
        $campaign = EmailCampaign::findOrFail($id);
        $recipients = $campaign->recipients()
            ->orderByRaw("FIELD(status,'failed','pending','sent')")
            ->orderByDesc('id')
            ->paginate(50);

        return view('admin.email-campaigns.show', [
            'campaign'   => $campaign,
            'recipients' => $recipients,
            'breakdown'  => [
                'pending' => $campaign->recipients()->where('status', 'pending')->count(),
                'sent'    => $campaign->recipients()->where('status', 'sent')->count(),
                'failed'  => $campaign->recipients()->where('status', 'failed')->count(),
            ],
        ]);
    }

    /** AJAX — live recipient count for the chosen segment (before sending). */
    public function count(Request $request): JsonResponse
    {
        $data = $this->validateSegment($request);
        $n = $this->recipientQuery($data['segment'], $data['registered_from'] ?? null, $data['registered_to'] ?? null)->count();
        return response()->json(['count' => $n]);
    }

    /** Send a single test email to an address the admin enters. */
    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:191'],
            'subject'    => ['required', 'string', 'max:255'],
            'body_html'  => ['required', 'string'],
        ]);

        if (! $this->mailConfigured()) {
            return back()->withInput()->with('error', __('Configure SMTP first at Settings → Mail before sending.'));
        }

        try {
            $me = auth()->user();
            $name = $me->display_name ?: $me->name;
            // A real signed unsubscribe link for the admin's own account, so the
            // test email exercises the full footer → success-page → re-subscribe
            // flow (the admin can undo it right there, so no one gets stuck).
            $unsub = \Illuminate\Support\Facades\URL::signedRoute('email.unsubscribe', ['user' => $me->id]);
            $tokens = [
                '{{name}}'            => $name ?: __('there'),
                '{{first_name}}'      => $name ? (preg_split('/\s+/', trim($name))[0] ?? $name) : __('there'),
                '{{email}}'           => $data['test_email'],
                '{{phone}}'           => trim((($me->country_code ? $me->country_code . ' ' : '')) . (string) ($me->mobile ?? '')),
                '{{city}}'            => (string) ($me->city ?? ''),
                '{{state}}'           => (string) ($me->state ?? ''),
                '{{country}}'         => (string) ($me->country ?? ''),
                '{{zip}}'             => (string) ($me->zip ?? ''),
                '{{unsubscribe_url}}' => $unsub,
            ];
            Mail::to($data['test_email'])->send(new EmailCampaignMail(
                subjectLine: '[' . __('TEST') . '] ' . strtr($data['subject'], $tokens),
                bodyHtml: strtr($data['body_html'], $tokens),
                unsubscribeUrl: $unsub,
                recipientName: $name ?: null,
            ));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', __('Test send failed: ') . $e->getMessage());
        }

        return back()->withInput()->with('success', __('Test email sent to :email.', ['email' => $data['test_email']]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject'         => ['required', 'string', 'max:255'],
            'body_html'       => ['required', 'string'],
            'template_key'    => ['nullable', Rule::in(array_keys(self::templates()))],
            'segment'         => ['required', Rule::in(['all', 'verified', 'unverified'])],
            'registered_from' => ['nullable', 'date'],
            'registered_to'   => ['nullable', 'date', 'after_or_equal:registered_from'],
        ]);

        if (! $this->mailConfigured()) {
            return back()->withInput()->with('error', __('Configure SMTP first at Settings → Mail before sending a campaign.'));
        }

        $query = $this->recipientQuery($data['segment'], $data['registered_from'] ?? null, $data['registered_to'] ?? null);
        $total = (clone $query)->count();
        if ($total === 0) {
            return back()->withInput()->with('error', __('No registered users match that audience.'));
        }

        $campaign = EmailCampaign::create([
            'admin_user_id'    => auth()->id(),
            'subject'          => $data['subject'],
            'body_html'        => $data['body_html'],
            'template_key'     => $data['template_key'] ?? null,
            'segment'          => $data['segment'],
            'registered_from'  => $data['registered_from'] ?? null,
            'registered_to'    => $data['registered_to'] ?? null,
            'status'           => 'queued',
            'total_recipients' => $total,
        ]);

        // Materialize the recipient ledger in chunks (bulk insert, timestamps set
        // manually since insert() bypasses the model).
        $now = now();
        $query->select(['id', 'name', 'display_name', 'email'])->chunkById(500, function ($users) use ($campaign, $now) {
            $rows = [];
            foreach ($users as $u) {
                $rows[] = [
                    'email_campaign_id' => $campaign->id,
                    'user_id'           => $u->id,
                    'email'             => $u->email,
                    'name'              => $u->display_name ?: $u->name,
                    'status'            => 'pending',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }
            if ($rows) {
                EmailCampaignRecipient::insert($rows);
            }
        });

        // Dispatch one batch job per chunk of recipient rows. On the queue when
        // Advanced Scaling is ON (a worker drains it); otherwise afterResponse so
        // it still sends on installs without a worker (same pattern as WA sends).
        $useQueue = Scaling::enabled();
        EmailCampaignRecipient::where('email_campaign_id', $campaign->id)
            ->select('id')
            ->chunkById(self::BATCH, function ($chunk) use ($campaign, $useQueue) {
                $ids = $chunk->pluck('id')->all();
                $job = new SendEmailCampaignBatchJob($campaign->id, $ids);
                if ($useQueue) {
                    dispatch($job);
                } else {
                    dispatch($job)->afterResponse();
                }
            });

        return redirect()->route('admin.email-campaigns.show', $campaign->id)
            ->with('success', __('Campaign queued to :n recipient(s). Delivery is in progress.', ['n' => $total]));
    }

    public function destroy(int $id): RedirectResponse
    {
        EmailCampaign::findOrFail($id)->delete(); // cascades recipient rows
        return redirect()->route('admin.email-campaigns.index')->with('success', __('Campaign deleted.'));
    }

    /** Save the automated plan-expiry reminder settings. */
    public function saveReminders(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan_expiry_mail_enabled' => ['nullable', 'boolean'],
            'plan_expiry_mail_days'    => ['nullable', 'string', 'max:64'],
            'plan_expiry_mail_time'    => ['nullable', 'date_format:H:i'],
            'plan_expiry_mail_tz'      => ['nullable', 'string', 'timezone'],
            'plan_expiry_mail_subject' => ['nullable', 'string', 'max:255'],
            'plan_expiry_mail_body'    => ['nullable', 'string'],
        ]);

        // Normalize the thresholds to a clean, in-range CSV (largest first).
        $days = collect(preg_split('/[,\s]+/', (string) ($data['plan_expiry_mail_days'] ?? '')))
            ->map(fn ($d) => (int) trim((string) $d))
            ->filter(fn ($d) => $d >= 1 && $d <= 60)
            ->unique()->sortDesc()->values()->all();
        $daysCsv = implode(',', $days) ?: \App\Services\Billing\PlanExpiryReminderService::DEFAULT_DAYS;

        SystemSetting::set('plan_expiry_mail_enabled', !empty($data['plan_expiry_mail_enabled']) ? 1 : 0, 'int');
        SystemSetting::set('plan_expiry_mail_days', $daysCsv, 'string');
        SystemSetting::set('plan_expiry_mail_time', trim((string) ($data['plan_expiry_mail_time'] ?? '')) ?: \App\Services\Billing\PlanExpiryReminderService::DEFAULT_TIME, 'string');
        SystemSetting::set('plan_expiry_mail_tz', trim((string) ($data['plan_expiry_mail_tz'] ?? '')) ?: (string) config('app.timezone', 'UTC'), 'string');
        SystemSetting::set('plan_expiry_mail_subject', trim((string) ($data['plan_expiry_mail_subject'] ?? '')) ?: \App\Services\Billing\PlanExpiryReminderService::DEFAULT_SUBJECT, 'string');
        SystemSetting::set('plan_expiry_mail_body', (string) ($data['plan_expiry_mail_body'] ?? '') ?: \App\Services\Billing\PlanExpiryReminderService::DEFAULT_BODY, 'string');

        return back()->with('success', __('Plan-expiry reminder settings saved.'));
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /**
     * Build the registered-user recipient query for a segment. Always excludes
     * users with no email and anyone who has opted out of marketing email.
     */
    private function recipientQuery(string $segment, ?string $from = null, ?string $to = null): Builder
    {
        $q = User::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->emailOptedIn();

        if ($segment === 'verified')   $q->whereNotNull('email_verified_at');
        if ($segment === 'unverified') $q->whereNull('email_verified_at');

        if ($from) $q->whereDate('created_at', '>=', $from);
        if ($to)   $q->whereDate('created_at', '<=', $to);

        return $q;
    }

    private function validateSegment(Request $request): array
    {
        return $request->validate([
            'segment'         => ['required', Rule::in(['all', 'verified', 'unverified'])],
            'registered_from' => ['nullable', 'date'],
            'registered_to'   => ['nullable', 'date', 'after_or_equal:registered_from'],
        ]);
    }

    /** True when the admin has set a real mailer (not the dev "log" driver). */
    private function mailConfigured(): bool
    {
        $mailer = (string) SystemSetting::get('mail_mailer', config('mail.default', 'log'));
        if (in_array($mailer, ['log', 'array'], true)) {
            return false;
        }
        if ($mailer === 'smtp') {
            return trim((string) SystemSetting::get('mail_host', config('mail.mailers.smtp.host', ''))) !== '';
        }
        return true; // ses/mailgun/postmark/resend/sendmail — configured via their own keys
    }
}

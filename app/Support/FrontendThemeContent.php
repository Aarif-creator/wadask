<?php

namespace App\Support;

/**
 * Content shared by the Classic, Modern and Pulse marketing themes for the
 * Features and About pages. Each theme renders it in its own visual language;
 * the words live here once.
 *
 * About reads the SAME frontend-editor keys (about.*) and defaults as the
 * Default theme's about page, so an edit made in Admin > Frontend editor shows
 * on every theme. Headlines that the editor stores as rich text are reduced to
 * plain text with <br> and <span> kept (themes colour the span themselves).
 */
class FrontendThemeContent
{
    /** Rich-text editor value -> safe themed HTML (only <br> and bare <span>). */
    public static function rich(string $key, string $default): string
    {
        $html = (string) fc($key, $default);
        $html = strip_tags($html, '<br><span>');
        return preg_replace('/<span[^>]*>/i', '<span>', $html);
    }

    /** @return array<int,array{key:string,label:string,icon:string,title:string,intro:string,items:array<int,array{0:string,1:string}>}> */
    public static function features(): array
    {
        $brand = brand_name();

        return [
            [
                'key' => 'channels', 'icon' => 'channels',
                'label' => __('Channels'),
                'title' => __('Every channel your customers use, in one place'),
                'intro' => __('Connect official and QR-linked WhatsApp numbers next to Instagram, Messenger, Telegram, email and SMS. Every conversation lands in the same workspace, with the same tools.'),
                'items' => [
                    [__('WhatsApp Cloud API'), __('Official Meta Business API with embedded signup, verified business profile, templates and high-volume sending.')],
                    [__('WhatsApp QR numbers'), __('Link any phone by scanning a QR code or pairing code. Multiple devices per workspace, each with its own proxy if you need it.')],
                    [__('Twilio WhatsApp'), __('Bring your Twilio numbers and Content templates and run them from the same inbox.')],
                    [__('Instagram and Messenger'), __('DMs, comment auto-replies and broadcasts for your Facebook Pages and Instagram accounts.')],
                    [__('Telegram, email and SMS'), __('Telegram bots, a native email channel with your own mailbox, and two-way SMS through your own gateway.')],
                    [__('Website chat widget'), __('One line of script adds an AI-powered chat bubble to any website. Chats arrive in the Team Inbox.')],
                    [__('WhatsApp calling'), __('Place and receive WhatsApp voice calls from the browser, with call logs and recordings.')],
                ],
            ],
            [
                'key' => 'inbox', 'icon' => 'inbox',
                'label' => __('Team Inbox'),
                'title' => __('A shared inbox built for teams that reply fast'),
                'intro' => __('One queue for every channel. Assign, route, tag and resolve conversations together, with the context of every past message in view.'),
                'items' => [
                    [__('Unified queue'), __('Every channel and number in one list, threaded per contact, with filters for channel, number, status and agent.')],
                    [__('Assignment and routing'), __('Round-robin and rule-based routing to agents or teams, with a default AI agent per number.')],
                    [__('SLA timers and Kanban'), __('SLA policies with countdowns, plus a Kanban board view to move conversations through stages.')],
                    [__('Notes, mentions and saved replies'), __('Private notes, @mentions, quick replies and canned responses with variables.')],
                    [__('24-hour window awareness'), __('See when the WhatsApp service window closes and switch to an approved template in one click.')],
                    [__('Real-time translation'), __('Read every message in your language and reply in the customer\'s language automatically.')],
                    [__('Chat lock and blocking'), __('Lock a conversation to one agent, block abusive contacts and keep an audit of who did what.')],
                    [__('Installable inbox app'), __('Run the Team Inbox as an app on desktop or mobile with push notifications for new messages.')],
                ],
            ],
            [
                'key' => 'campaigns', 'icon' => 'campaigns',
                'label' => __('Campaigns'),
                'title' => __('Broadcasts and campaigns that protect your number'),
                'intro' => __('Send approved templates to thousands of contacts with pacing, scheduling and duplicate protection, then measure every delivery, read, reply and click.'),
                'items' => [
                    [__('Template campaigns'), __('Pick a template, an audience from contacts, groups, tags, CSV or Excel, and map each variable to a column or attribute.')],
                    [__('Smart pacing'), __('Throttle, batch and send windows that keep your quality rating healthy, plus daily limits per number.')],
                    [__('Scheduling and recurring sends'), __('Schedule in any timezone, or repeat daily, weekly or monthly with an end date.')],
                    [__('A/B testing'), __('Split an audience between two templates and compare delivery, reads and replies side by side.')],
                    [__('Follow-ups and drip sequences'), __('Automatic follow-ups when a message is read, ignored or fails, and multi-step drip campaigns that stop on reply.')],
                    [__('Marketing Messages API'), __('Send marketing templates through Meta\'s Marketing Messages API for optimised delivery, with automatic fallback.')],
                    [__('Delivery analytics'), __('Sent, delivered, read, replied and clicked per recipient, with failure reasons and one-click resend.')],
                ],
            ],
            [
                'key' => 'flows', 'icon' => 'flows',
                'label' => __('Flow builder'),
                'title' => __('Automations you draw, not code'),
                'intro' => __('A visual canvas for chatbots and journeys. Drag nodes, connect them, publish. Or describe the flow in plain words and let AI build the first version.'),
                'items' => [
                    [__('Visual flow builder'), __('Messages, buttons, lists, media, conditions, delays, questions, tags and handoff nodes on an auto-arranging canvas.')],
                    [__('AI flow generation'), __('Describe a journey in a sentence and get a working flow you can edit node by node.')],
                    [__('Keyword triggers and auto-replies'), __('Exact, contains and fuzzy keyword matching, welcome messages, away messages and out-of-hours replies.')],
                    [__('Webhooks and code'), __('Call any API mid-flow, map the response to variables, or run your own JavaScript in a code node.')],
                    [__('Google Sheets and appointments'), __('Read and write sheet rows, book appointments into a calendar and send confirmations.')],
                    [__('WhatsApp Forms'), __('Native interactive forms with single choice, multiple choice and text fields, with every submission stored.')],
                    [__('Cross-channel journeys'), __('Start on Instagram, continue on WhatsApp, notify your team on another channel, all in one flow.')],
                    [__('Flow analytics'), __('Completion rates, drop-off per node and keyword analytics to see where customers leave.')],
                ],
            ],
            [
                'key' => 'ai', 'icon' => 'ai',
                'label' => __('AI'),
                'title' => __('AI agents that answer, sell and hand over'),
                'intro' => __('Train agents on your own knowledge, connect your own AI keys, and let them reply around the clock. When a person is needed, the chat moves to your team.'),
                'items' => [
                    [__('AI agents per number'), __('Give each number its own agent with a persona, rules and a knowledge base.')],
                    [__('Bring your own key'), __('Use OpenAI, Anthropic, Google, DeepSeek, Groq or a custom endpoint. Each workspace uses its own key.')],
                    [__('Knowledge base'), __('Upload documents, links and FAQs. Agents answer from your content, including your product catalog.')],
                    [__('Images and voice notes'), __('Agents understand photos customers send and transcribe voice messages before replying.')],
                    [__('Human handoff'), __('Agents pass the chat to a person on request or when unsure, and stay quiet while your team handles it.')],
                    [__('AI CRM copilot'), __('Ask for pipeline updates, create deals or summarise a customer in plain words.')],
                    [__('AI usage dashboard'), __('See tokens, cost and replies per agent and per model.')],
                ],
            ],
            [
                'key' => 'crm', 'icon' => 'crm',
                'label' => __('CRM'),
                'title' => __('A CRM that already knows every conversation'),
                'intro' => __('Contacts, companies and deals sit next to the chats that created them, so sales and support work from the same record.'),
                'items' => [
                    [__('Contacts and attributes'), __('Custom attributes, tags, groups, opt-in status and the number each contact first messaged. Import and export any time.')],
                    [__('Deals and pipelines'), __('Drag deals through stages, track value and record won or lost reasons.')],
                    [__('Companies, tasks and calendar'), __('Account records, tasks with due dates and a shared calendar for the team.')],
                    [__('Proposals and estimates'), __('Create proposals and estimates and share them with customers.')],
                    [__('Lead finder'), __('Discover new business leads and pull them straight into your contacts.')],
                    [__('Appointments'), __('Customers book time slots over chat. Bookings sync to your calendar and can collect payment.')],
                ],
            ],
            [
                'key' => 'commerce', 'icon' => 'commerce',
                'label' => __('Commerce'),
                'title' => __('Sell inside the chat'),
                'intro' => __('Share products, take orders and collect payments without sending customers anywhere else.'),
                'items' => [
                    [__('Catalog and storefront'), __('Sync your WhatsApp catalog and publish a storefront on your own domain.')],
                    [__('Product messages'), __('Single product, multi-product and carousel messages that open the cart in WhatsApp.')],
                    [__('Orders and payment links'), __('Track orders and send payment links through your preferred payment gateway.')],
                    [__('Shopify and WooCommerce'), __('Order, shipping and abandoned-cart messages, plus customer sync, from your store.')],
                    [__('Coupons and offers'), __('Coupon and limited-time offer templates that show the code and countdown in the message.')],
                ],
            ],
            [
                'key' => 'templates', 'icon' => 'templates',
                'label' => __('Templates'),
                'title' => __('Templates that get approved'),
                'intro' => __('Build every Meta template type with a live preview, check it against Meta\'s rules before you submit, and keep it in sync after approval.'),
                'items' => [
                    [__('Every template type'), __('Text, media, buttons, carousel, catalog, coupon, location, authentication and call-permission templates.')],
                    [__('Pre-submit checks'), __('Catch the mistakes that cause rejections before the template reaches Meta.')],
                    [__('Import and sync'), __('Import existing templates from Meta and keep status, quality and category up to date.')],
                    [__('Template library'), __('Start from ready-made templates for common use cases and adapt them in minutes.')],
                    [__('AI writing'), __('Draft template copy in any language from a short brief.')],
                ],
            ],
            [
                'key' => 'developers', 'icon' => 'developers',
                'label' => __('Integrations'),
                'title' => __('Connected to the tools you already run'),
                'intro' => __('Open APIs and ready-made integrations, so :brand fits into your stack instead of replacing it.', ['brand' => $brand]),
                'items' => [
                    [__('REST API'), __('Send messages and templates, manage contacts and read conversations from your own systems.')],
                    [__('Webhooks'), __('Outgoing events for messages and statuses, plus incoming webhooks that start flows or send messages.')],
                    [__('Google Workspace'), __('Sheets, Docs, Drive and Calendar inside flows and appointments.')],
                    [__('HubSpot, Slack, Trello and n8n'), __('Sync contacts and deals, post alerts and automate with thousands of apps.')],
                    [__('Meta ads'), __('Click-to-WhatsApp ad campaigns with tracking from the first message.')],
                ],
            ],
            [
                'key' => 'security', 'icon' => 'security',
                'label' => __('Security'),
                'title' => __('Built to keep data where it belongs'),
                'intro' => __('Strict workspace isolation, granular roles and a full audit trail, with the option to run everything on your own servers.'),
                'items' => [
                    [__('Workspaces and roles'), __('Separate workspaces for brands or clients, with owner, admin, manager and agent roles.')],
                    [__('Two-factor sign-in'), __('2FA, session controls, IP allowlists and sign-in alerts.')],
                    [__('Audit log'), __('Every important action is recorded with who, when and from where.')],
                    [__('White-label'), __('Your logo, your colours and your own domain for the app and the storefront.')],
                    [__('Self-hosted or cloud'), __('Run it on your own infrastructure or let us host it for you.')],
                ],
            ],
        ];
    }

    /** Values / timeline / numbers etc. for the About page, from the shared about.* keys. */
    public static function about(): array
    {
        $brand = brand_name();
        $values = [
            [__('Per-seat is wrong.'), __('You should pay for messages your customers receive — never for chairs in your office.')],
            [__('Tools should talk.'), __('Broadcasts read replies. Flows know your catalog. Analytics tag every send.')],
            [__('Support is a human.'), __('Email us, get a person inside 4 hours. Free plan included. Yes, really.')],
            [__('Ship weekly, polish daily.'), __('We deploy every Tuesday. Nothing fancy — we just refuse to break our promises.')],
            [__('Default to honest.'), __('No dark patterns. No hidden tiers. No "contact sales" for the listed price. Ever.')],
        ];
        $timeline = [
            ['Q1 2024', __('Founded'), __('Priya & Dario start building :brand out of a Bengaluru garage. First commit lands on a Tuesday.', ['brand' => $brand]), true],
            ['Q2 2024', __('Seed round · $4.2M'), __('Y Combinator + Sequoia Surge back the team. First two engineers join, ship broadcasts module.'), true],
            ['Q3 2024', __('First 100 customers'), __('Bloomly Flowers signs up. Maison & Co. migrates from Wati. Inbox + Flows go live the same week.'), true],
            ['Q4 2024', __('SOC 2 Type II'), __('Independent audit completed. EU office opens in Berlin. Templates library hits 71 starters.'), true],
            ['Q1 2025', __('AI Copilot · v4.0'), __('Describe a flow in plain English, get a 14-node graph in 2.4 seconds. Adoption hits 67% in week one.'), true],
            ['Q2 2025', __('Crossed 1,000 teams'), __('Marigold & Co · Lagos, Pebble · Mumbai, FORMAS · São Paulo all migrate in the same week.'), true],
            ['Q1 2026', __('AI Flow Generation · v4.2'), __('Latest release — full-stack flow generation, version control, public roadmap. 4,218 teams shipping.'), false],
            ['Q2 2026', __('Next: payments · v5.0'), __('In-thread checkout across 22 gateways. Beta opens to Pro plan customers in June.'), false],
        ];
        $numbers = [
            ['240M', __('messages / month'), __('across 38 markets')], ['4,218', __('teams'), __('shipping every day')],
            ['$0', __('per-agent fees'), __('and never will be')], ['96%', __('CSAT'), '12,400 ' . __('ratings')],
            ['142%', __('net retention'), __('over 12 months')], ['18m', __('template approval'), __('median, under 4% reject')],
            ['42s', __('first response'), __('SLA, business hours')], ['99.98%', __('uptime'), __('rolling 90 days')],
        ];
        $glance = [
            [__('Founded'), __('Mar 2024')], [__('Headquarters'), __('Bengaluru, India')], [__('EU office'), __('Berlin, Germany')],
            [__('Employees'), '38'], [__('Customers'), '4,218'], [__('Funding'), __('Seed · $4.2M')],
        ];

        return [
            'eyebrow'  => fc('about.hero.eyebrow', __('— About us')),
            'headline' => self::rich('about.hero.headline', __('We build <span class="italic text-wa-deep">one workspace</span><br>so you can stop<br>stitching <span class="italic">five tools.</span>')),
            'intro'    => fc('about.hero.intro', __('Twelve products under one bill. Broadcasts, flows, inbox, templates, AI, payments — built to talk to each other from day one.')),
            'stats'    => [
                [fc('about.hero.stat1-value', '2024'), fc('about.hero.stat1-label', __('founded'))],
                [fc('about.hero.stat2-value', '38'), fc('about.hero.stat2-label', __('markets'))],
                [fc('about.hero.stat3-value', '240M'), fc('about.hero.stat3-label', __('msgs / mo'))],
            ],
            'story' => [
                'eyebrow'  => fc('about.origin-story.eyebrow', __('— How we started')),
                'location' => fc('about.origin-story.location', __('Bengaluru + Berlin')),
                'since'    => fc('about.origin-story.since', __('shipping since 2024')),
                'paras'    => [
                    fc('about.origin-story.para1', __('In 2023, our co-founders were running a flower business out of Mumbai. Five different tools. Five different bills. Customer messages arriving at midnight in five different inboxes.')),
                    fc('about.origin-story.para2', __('We built :brand as the workspace we wished we had — broadcasts that read replies, flows that know the catalog, templates that get approved before you send them.', ['brand' => $brand])),
                    self::rich('about.origin-story.para3', __('A year later <span class="italic text-wa-deep">4,218 teams</span> ship 240M messages a month through it.')),
                ],
                'glance' => array_map(fn ($g, $i) => [
                    fc('about.origin-story.glance-r' . ($i + 1) . '-label', $g[0]),
                    fc('about.origin-story.glance-r' . ($i + 1) . '-value', $g[1]),
                ], $glance, array_keys($glance)),
            ],
            'values' => [
                'eyebrow'  => fc('about.values.eyebrow', __('— What we believe')),
                'headline' => self::rich('about.values.headline', __('Strong opinions,<br>loosely <span class="italic text-wa-deep">held.</span>')),
                'items'    => array_map(fn ($v, $i) => [
                    fc('about.values.item' . ($i + 1) . '-title', $v[0]),
                    fc('about.values.item' . ($i + 1) . '-desc', $v[1]),
                ], $values, array_keys($values)),
            ],
            'timeline' => [
                'eyebrow'  => fc('about.timeline.eyebrow', __('— Timeline')),
                'headline' => self::rich('about.timeline.headline', __('From flower shop<br>to <span class="italic text-wa-deep">240M / month.</span>')),
                'items'    => array_map(fn ($t, $i) => [
                    fc('about.timeline.item' . ($i + 1) . '-qtr', $t[0]),
                    fc('about.timeline.item' . ($i + 1) . '-title', $t[1]),
                    fc('about.timeline.item' . ($i + 1) . '-desc', $t[2]),
                    $t[3],
                ], $timeline, array_keys($timeline)),
            ],
            'numbers' => [
                'eyebrow' => fc('about.numbers.eyebrow', __('— By the numbers')),
                'items'   => array_map(fn ($n, $i) => [
                    fc('about.numbers.item' . ($i + 1) . '-big', $n[0]),
                    fc('about.numbers.item' . ($i + 1) . '-label', $n[1]),
                    fc('about.numbers.item' . ($i + 1) . '-sub', $n[2]),
                ], $numbers, array_keys($numbers)),
            ],
        ];
    }

    /** Inline SVG (24x24 stroke) for a feature-area icon. */
    public static function icon(string $name, string $class = 'w-5 h-5'): string
    {
        $p = [
            'channels'   => '<path d="M4 12a8 8 0 1 1 3.3 6.5L4 20l1.5-3.6A8 8 0 0 1 4 12z"/><path d="M9 10h6M9 14h4"/>',
            'inbox'      => '<path d="M3 13l2.5-7.5A2 2 0 0 1 7.4 4h9.2a2 2 0 0 1 1.9 1.5L21 13v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 13h5l1.5 2.5h5L16 13h5"/>',
            'campaigns'  => '<path d="M3 11l15-6v14L3 13z"/><path d="M7 12.5V18a2 2 0 0 0 4 0v-4"/><path d="M21 9v4"/>',
            'flows'      => '<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="15" y="15" width="6" height="6" rx="1.5"/><rect x="15" y="3" width="6" height="6" rx="1.5"/><path d="M9 6h6M18 9v6M6 9v6a3 3 0 0 0 3 3h6"/>',
            'ai'         => '<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
            'crm'        => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
            'commerce'   => '<path d="M4 7h16l-1.5 11a2 2 0 0 1-2 1.8H7.5a2 2 0 0 1-2-1.8z"/><path d="M8.5 10V6.5a3.5 3.5 0 0 1 7 0V10"/>',
            'templates'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
            'developers' => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
            'security'   => '<path d="M12 3l8 3v6c0 4.5-3.4 8.2-8 9-4.6-.8-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
            'check'      => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        ][$name] ?? '';
        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
    }
}

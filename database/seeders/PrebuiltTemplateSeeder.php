<?php

namespace Database\Seeders;

use App\Models\WaTemplate;
use Illuminate\Database\Seeder;

/**
 * A handful of ready-to-use WhatsApp template BLUEPRINTS so the Pre-built
 * Templates library (admin → tenant modal) is populated out of the box.
 * Idempotent: skips any blueprint whose name already exists.
 */
class PrebuiltTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            [
                'template_name' => 'welcome_offer',
                'meta_category' => 'marketing',
                'template_type' => 'standard',
                'header'        => 'Welcome to {{1}}',
                'template_body' => "Hi {{1}}, thanks for joining us!\n\nAs a welcome gift, here is *10% OFF* your first order. Use code WELCOME10 at checkout.\n\nTap below to start shopping.",
                'footer'        => 'Reply STOP to opt out',
                'buttons'       => [
                    ['type' => 'url', 'text' => 'Shop now', 'value' => 'https://example.com'],
                    ['type' => 'quick_reply', 'text' => 'Talk to us', 'value' => ''],
                ],
            ],
            [
                'template_name' => 'appointment_reminder',
                'meta_category' => 'utility',
                'template_type' => 'standard',
                'header'        => 'Appointment reminder',
                'template_body' => "Hi {{1}}, this is a reminder for your appointment on *{{2}}* at *{{3}}*.\n\nPlease arrive 10 minutes early. Reply if you need to reschedule.",
                'footer'        => 'See you soon',
                'buttons'       => [
                    ['type' => 'quick_reply', 'text' => 'Confirm', 'value' => ''],
                    ['type' => 'quick_reply', 'text' => 'Reschedule', 'value' => ''],
                ],
            ],
            [
                'template_name' => 'order_confirmation',
                'meta_category' => 'utility',
                'template_type' => 'standard',
                'header'        => 'Order confirmed',
                'template_body' => "Thank you {{1}}! Your order *#{{2}}* is confirmed.\n\nTotal: {{3}}\nEstimated delivery: {{4}}\n\nWe'll notify you when it ships.",
                'footer'        => null,
                'buttons'       => [
                    ['type' => 'url', 'text' => 'Track order', 'value' => 'https://example.com/track'],
                ],
            ],
            [
                'template_name' => 'feedback_request',
                'meta_category' => 'marketing',
                'template_type' => 'standard',
                'header'        => 'How did we do?',
                'template_body' => "Hi {{1}}, we'd love your feedback on your recent experience with us.\n\nIt only takes a minute and helps us serve you better.",
                'footer'        => 'Thank you',
                'buttons'       => [
                    ['type' => 'url', 'text' => 'Leave feedback', 'value' => 'https://example.com/feedback'],
                ],
            ],
            [
                'template_name' => 'flash_sale',
                'meta_category' => 'marketing',
                'template_type' => 'media',
                'attachment_type' => 'image',
                'header'        => null,
                'template_body' => "{{1}}, our *FLASH SALE* is live!\n\nUp to 50% OFF across the store — today only. Don't miss out.",
                'footer'        => 'Limited time offer',
                'buttons'       => [
                    ['type' => 'url', 'text' => 'Grab the deal', 'value' => 'https://example.com/sale'],
                    ['type' => 'quick_reply', 'text' => 'Remind me later', 'value' => ''],
                ],
            ],
        ];

        foreach ($samples as $s) {
            $exists = WaTemplate::query()->prebuilt()
                ->where('template_name', $s['template_name'])->exists();
            if ($exists) continue;

            WaTemplate::create([
                'is_prebuilt'      => true,
                'workspace_id'     => null,
                'user_id'          => null,
                'channel'          => 'waba',
                'status'           => 'draft',
                'template_name'    => $s['template_name'],
                'category'         => $s['meta_category'],
                'meta_category'    => $s['meta_category'],
                'language'         => 'en_US',
                'template_type'    => $s['template_type'],
                'header'           => $s['header'] ?? null,
                'attachment_type'  => $s['attachment_type'] ?? null,
                'template_body'    => $s['template_body'],
                'footer'           => $s['footer'] ?? null,
                'buttons'          => $s['buttons'] ?: null,
            ]);
        }
    }
}

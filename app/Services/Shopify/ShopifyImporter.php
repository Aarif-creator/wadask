<?php

namespace App\Services\Shopify;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ShopifyIntegration;
use App\Models\WaOrder;
use App\Models\WaProduct;
use App\Models\WaProductVariant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mirrors a connected Shopify store's products / orders / customers into
 * our own tables so every Shopify-CRM surface (dashboard, catalog send,
 * broadcasts, automations, analytics) runs on real local data instead of
 * per-request live API calls.
 *
 * Idempotent: every row is keyed by its Shopify numeric id, so re-running
 * an import updates in place rather than duplicating. v1 pulls the first
 * page (250) of each resource; cursor pagination is a later enhancement.
 */
class ShopifyImporter
{
    public function __construct(private readonly ShopifyService $shopify) {}

    /** Run all three imports + stamp sync state. Returns per-resource counts. */
    public function importAll(ShopifyIntegration $integration): array
    {
        $stats = [
            'products'  => $this->importProducts($integration),
            'orders'    => $this->importOrders($integration),
            'customers' => $this->importCustomers($integration),
        ];

        $integration->forceFill([
            'products_synced_at'  => now(),
            'orders_synced_at'    => now(),
            'customers_synced_at' => now(),
            'sync_stats'          => $stats,
        ])->save();

        return $stats;
    }

    // -----------------------------------------------------------------
    // Products → wa_products
    // -----------------------------------------------------------------

    public function importProducts(ShopifyIntegration $integration): int
    {
        $rows = $this->shopify->getProducts($integration, 250);
        $n = 0;
        // Bulk loop: suppress per-row Meta catalog auto-sync so a large
        // import fires one batched re-sync (catalog UI / catalog:resync)
        // instead of one Meta call per product.
        \App\Services\WhatsAppCatalog\CatalogSyncService::withoutAutoSync(function () use ($rows, $integration, &$n) {
            foreach ($rows as $p) {
                try {
                    $this->upsertProduct($integration, $p);
                    $n++;
                } catch (\Throwable $e) {
                    Log::warning('[ShopifyImporter] product upsert failed', ['id' => $p['id'] ?? null, 'err' => $e->getMessage()]);
                }
            }
        });
        $integration->forceFill(['products_synced_at' => now()])->save();
        return $n;
    }

    public function upsertProduct(ShopifyIntegration $integration, array $p): WaProduct
    {
        $variant   = is_array($p['variants'][0] ?? null) ? $p['variants'][0] : [];
        $images    = is_array($p['images'] ?? null) ? $p['images'] : [];
        $imageUrl  = $images[0]['src'] ?? ($p['image']['src'] ?? null);
        $gallery   = array_values(array_filter(array_map(fn ($i) => $i['src'] ?? null, $images)));
        $statusMap = ['active' => 'active', 'draft' => 'draft', 'archived' => 'archived'];

        $product = WaProduct::updateOrCreate(
            [
                'workspace_id'       => $integration->workspace_id,
                'shopify_product_id' => (string) ($p['id'] ?? ''),
            ],
            [
                'user_id'             => $integration->user_id,
                'sku'                 => (string) ($variant['sku'] ?? ('SHOPIFY-' . ($p['id'] ?? ''))),
                'name'                => (string) ($p['title'] ?? 'Untitled'),
                'slug'                => (string) ($p['handle'] ?? Str::slug((string) ($p['title'] ?? ''))),
                'description'         => strip_tags((string) ($p['body_html'] ?? '')),
                'body_html'           => (string) ($p['body_html'] ?? ''),
                // Parent price = the FIRST variant's price — the "from" price the
                // storefront/catalog show; each variant carries its own price below.
                'price_minor'         => $this->toMinor($variant['price'] ?? null),
                'compare_price_minor' => $this->toMinor($variant['compare_at_price'] ?? null),
                'currency_code'       => $integration->shop_currency ?: 'USD',
                'image_url'           => $imageUrl,
                'gallery_json'        => $gallery,
                'in_stock'            => ShopifyStockService::deriveInStock($p),
                'status'              => $statusMap[strtolower((string) ($p['status'] ?? 'active'))] ?? 'active',
                'category'            => $p['product_type'] ?? null,
                'brand'               => $p['vendor'] ?? null,
                'product_url'         => 'https://' . $integration->store_url . '/products/' . ($p['handle'] ?? ''),
                'tags_json'           => $this->splitTags($p['tags'] ?? null),
            ],
        );

        // Import EVERY variant (size/colour), not just variants[0]. A real
        // multi-variant product now gets one WaProductVariant per option
        // combination with its own SKU / price / stock (the 2.2 fix).
        $this->syncShopifyVariants($integration, $product, $p);

        return $product;
    }

    /**
     * Mirror a Shopify product's variants into wa_product_variants. Idempotent
     * per shopify_variant_id. A single "Default Title" variant (an optionless
     * product) creates NO variant rows — the flat wa_products row stays the
     * source of truth, so simple products are byte-unchanged.
     */
    private function syncShopifyVariants(ShopifyIntegration $integration, WaProduct $product, array $p): void
    {
        $variants = is_array($p['variants'] ?? null) ? $p['variants'] : [];

        // Shopify option position (1..3) → its name ("Color", "Size").
        $optionNames = [];
        foreach ((is_array($p['options'] ?? null) ? $p['options'] : []) as $opt) {
            $pos = (int) ($opt['position'] ?? 0);
            if ($pos >= 1) $optionNames[$pos] = (string) ($opt['name'] ?? ('Option ' . $pos));
        }

        // Optionless product → a single "Default Title" variant. No variant rows.
        $firstOpt = (string) ($variants[0]['option1'] ?? 'Default Title');
        if (count($variants) <= 1 && ($firstOpt === '' || $firstOpt === 'Default Title')) {
            // Clean up any variants a previous (now single-variant) import made.
            WaProductVariant::where('product_id', $product->id)->delete();
            return;
        }

        // Map variant image_id → src for per-variant images.
        $imgById = [];
        foreach ((is_array($p['images'] ?? null) ? $p['images'] : []) as $img) {
            if (!empty($img['id'])) $imgById[(string) $img['id']] = $img['src'] ?? null;
        }

        $keptIds = [];
        foreach ($variants as $v) {
            $opts = [];
            foreach ([1, 2, 3] as $i) {
                $val = $v['option' . $i] ?? null;
                if ($val !== null && $val !== '' && $val !== 'Default Title') {
                    $opts[$optionNames[$i] ?? ('Option ' . $i)] = (string) $val;
                }
            }
            $qty = (int) ($v['inventory_quantity'] ?? 0);
            $sku = (string) ($v['sku'] ?? '');
            $row = WaProductVariant::updateOrCreate(
                [
                    'workspace_id'       => $integration->workspace_id,
                    'shopify_variant_id' => (string) ($v['id'] ?? ''),
                ],
                [
                    'product_id'          => $product->id,
                    'options_json'        => $opts,
                    'variant_label'       => implode(' / ', array_values($opts)),
                    'sku'                 => $sku !== '' ? $sku : null,
                    'price_minor'         => $this->toMinor($v['price'] ?? null),
                    'compare_price_minor' => $this->toMinor($v['compare_at_price'] ?? null),
                    'stock_qty'           => $qty,
                    'in_stock'            => $qty > 0,
                    'image_url'           => !empty($v['image_id']) ? ($imgById[(string) $v['image_id']] ?? null) : null,
                    'sort_order'          => (int) ($v['position'] ?? 0),
                ],
            );
            $keptIds[] = $row->id;
        }

        // Drop variants that no longer exist in Shopify.
        if ($keptIds) {
            WaProductVariant::where('product_id', $product->id)
                ->whereNotIn('id', $keptIds)->delete();
        }
    }

    // -----------------------------------------------------------------
    // Orders → wa_orders
    // -----------------------------------------------------------------

    public function importOrders(ShopifyIntegration $integration): int
    {
        $rows = $this->shopify->getOrders($integration, 250);
        $n = 0;
        foreach ($rows as $o) {
            try {
                $this->upsertOrder($integration, $o);
                $n++;
            } catch (\Throwable $e) {
                Log::warning('[ShopifyImporter] order upsert failed', ['id' => $o['id'] ?? null, 'err' => $e->getMessage()]);
            }
        }
        $integration->forceFill(['orders_synced_at' => now()])->save();
        return $n;
    }

    public function upsertOrder(ShopifyIntegration $integration, array $o): WaOrder
    {
        $cust  = is_array($o['customer'] ?? null) ? $o['customer'] : [];
        $ship  = $this->formatAddress($o['shipping_address'] ?? null);
        $bill  = $this->formatAddress($o['billing_address'] ?? null);
        // Name: customer object first, else the shipping address name.
        $name  = trim((string) ($cust['first_name'] ?? '') . ' ' . (string) ($cust['last_name'] ?? ''))
            ?: ($ship['struct']['name'] ?? null);
        $phone = $cust['phone'] ?? $o['phone'] ?? ($o['shipping_address']['phone'] ?? null);

        // The products the customer ordered — full line-item detail.
        $items = array_map(fn ($li) => [
            'title'      => $li['title'] ?? '',
            'name'       => $li['name'] ?? ($li['title'] ?? ''),   // "Product - Variant"
            'variant'    => $li['variant_title'] ?? null,
            'qty'        => (int) ($li['quantity'] ?? 1),
            'price'      => $li['price'] ?? '0',
            'line_total' => number_format((float) ($li['price'] ?? 0) * (int) ($li['quantity'] ?? 1), 2, '.', ''),
            'sku'        => $li['sku'] ?? null,
            'vendor'     => $li['vendor'] ?? null,
            'product_id' => isset($li['product_id']) ? (string) $li['product_id'] : null,
            'variant_id' => isset($li['variant_id']) ? (string) $li['variant_id'] : null,
        ], is_array($o['line_items'] ?? null) ? $o['line_items'] : []);

        return WaOrder::updateOrCreate(
            [
                'workspace_id'     => $integration->workspace_id,
                'shopify_order_id' => (string) ($o['id'] ?? ''),
            ],
            [
                'source'         => 'shopify',
                'customer_phone' => $phone ? preg_replace('/\D+/', '', (string) $phone) : null,
                'customer_name'  => $name,
                'customer_email' => $cust['email'] ?? $o['email'] ?? null,
                'items_json'     => $items,
                'total_minor'    => $this->toMinor($o['total_price'] ?? null),
                'currency_code'  => $o['currency'] ?? $integration->shop_currency ?: 'USD',
                'status'         => $this->mapOrderStatus($o),
                'meta_json'      => [
                    'name'               => $o['name'] ?? null,
                    'order_number'       => $o['order_number'] ?? null,
                    'financial_status'   => $o['financial_status'] ?? null,
                    'fulfillment_status' => $o['fulfillment_status'] ?? null,
                    'created_at'         => $o['created_at'] ?? null,
                    // Delivery + billing details the client asked to capture.
                    'shipping_address'       => $ship['line'] ?: null,
                    'shipping_address_struct'=> $ship['struct'] ?: null,
                    'billing_address'        => $bill['line'] ?: null,
                    'billing_address_struct' => $bill['struct'] ?: null,
                    'subtotal_price'     => $o['subtotal_price'] ?? null,
                    'total_tax'          => $o['total_tax'] ?? null,
                    'total_discounts'    => $o['total_discounts'] ?? null,
                    'total_weight'       => $o['total_weight'] ?? null,
                    'note'               => $o['note'] ?? null,
                    'tags'               => $o['tags'] ?? null,
                    // Payment + source + processing details.
                    'processed_at'       => $o['processed_at'] ?? null,
                    'payment_methods'    => is_array($o['payment_gateway_names'] ?? null) ? implode(', ', $o['payment_gateway_names']) : null,
                    'source'             => $o['source_name'] ?? null,
                    'discount_codes'     => is_array($o['discount_codes'] ?? null)
                        ? implode(', ', array_filter(array_map(fn ($d) => is_array($d) ? ($d['code'] ?? '') : (string) $d, $o['discount_codes'])))
                        : null,
                ],
            ],
        );
    }

    // -----------------------------------------------------------------
    // Customers → contacts
    // -----------------------------------------------------------------

    public function importCustomers(ShopifyIntegration $integration): int
    {
        $rows = $this->shopify->getCustomers($integration, 250);
        if (!$rows) {
            $integration->forceFill(['customers_synced_at' => now()])->save();
            return 0;
        }

        $groupId = $this->shopifyGroupId($integration);
        $n = 0;
        foreach ($rows as $c) {
            $phone = preg_replace('/\D+/', '', (string) ($c['phone'] ?? ''));
            if ($phone === '') continue; // WhatsApp needs a number
            try {
                $this->upsertContact($integration, $c, $phone, $groupId);
                $n++;
            } catch (\Throwable $e) {
                Log::warning('[ShopifyImporter] customer upsert failed', ['id' => $c['id'] ?? null, 'err' => $e->getMessage()]);
            }
        }
        $integration->forceFill(['customers_synced_at' => now()])->save();
        return $n;
    }

    private function upsertContact(ShopifyIntegration $integration, array $c, string $phone, ?int $groupId): void
    {
        // Contacts encrypt mobile at rest, so we can't WHERE on it. Match
        // within the workspace by decrypting in a bounded recent set; if no
        // match, create. (Good enough for v1 import volumes.)
        $existing = Contact::where('workspace_id', $integration->workspace_id)
            ->get(['id', 'mobile', 'contact_group'])
            ->first(fn ($row) => preg_replace('/\D+/', '', (string) $row->mobile) === $phone);

        $name = trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')) ?: $phone;

        // Address — Shopify's default_address, else the first of addresses[].
        $addrSrc = is_array($c['default_address'] ?? null)
            ? $c['default_address']
            : (is_array(($c['addresses'][0] ?? null)) ? $c['addresses'][0] : []);
        $addr = $this->formatAddress($addrSrc);

        // The extra Shopify fields the client asked to capture.
        $shopifyAttrs = array_filter([
            'shopify_customer_id' => (string) ($c['id'] ?? ''),
            'orders_count'        => (int) ($c['orders_count'] ?? 0),
            'total_spent'         => (string) ($c['total_spent'] ?? '0'),
            'currency'            => $c['currency'] ?? null,
            'verified_email'      => isset($c['verified_email']) ? ($c['verified_email'] ? 'yes' : 'no') : null,
            'account_state'       => $c['state'] ?? null,
            'company'             => $addr['struct']['company'] ?? null,
            'address'             => $addr['line'] ?: null,
            'city'                => $addr['struct']['city'] ?? null,
            'province'            => $addr['struct']['province'] ?? null,
            'zip'                 => $addr['struct']['zip'] ?? null,
            'country'             => $addr['struct']['country'] ?? null,
            'shopify_address'     => $addr['struct'] ?: null,
            'shopify_tags'        => $c['tags'] ?? null,
            'shopify_note'        => $c['note'] ?? null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);

        if ($existing) {
            $updates = [];
            $groups = is_array($existing->contact_group) ? $existing->contact_group : [];
            if ($groupId && !in_array((string) $groupId, array_map('strval', $groups), true)) {
                $groups[] = (string) $groupId;
                $updates['contact_group'] = $groups;
            }
            // Backfill the address only when the contact has none, so an
            // operator-edited address is never clobbered by a re-sync.
            if ($addr['line'] !== '' && trim((string) $existing->address) === '') {
                $updates['address'] = $addr['line'];
            }
            // Merge the Shopify attributes in (don't drop operator-set keys).
            $existingAttrs = is_array($existing->custom_attributes) ? $existing->custom_attributes : [];
            $updates['custom_attributes'] = array_merge($existingAttrs, $shopifyAttrs);
            if ($updates) $existing->update($updates);
            return;
        }

        Contact::create([
            'workspace_id'   => $integration->workspace_id,
            'user_id'        => $integration->user_id,
            'name'           => $name,
            'mobile'         => $phone,
            'email'          => $c['email'] ?? null,
            'first_name'     => $c['first_name'] ?? null,
            'last_name'      => $c['last_name'] ?? null,
            'address'        => $addr['line'] ?: null,
            'contact_group'  => $groupId ? [(string) $groupId] : [],
            'custom_attributes' => $shopifyAttrs,
        ]);
    }

    /** Find-or-create the "Shopify Customers" group; cache its id on the integration. */
    private function shopifyGroupId(ShopifyIntegration $integration): ?int
    {
        $meta = $integration->metadata ?? [];
        if (!empty($meta['shopify_group_id']) && ContactGroup::whereKey($meta['shopify_group_id'])->exists()) {
            return (int) $meta['shopify_group_id'];
        }
        try {
            $group = ContactGroup::create([
                'workspace_id' => $integration->workspace_id,
                'user_id'      => $integration->user_id,
                'user_group'   => 'Shopify Customers',
                'status'       => true,
                'color'        => '#95BF47',
            ]);
            $meta['shopify_group_id'] = $group->id;
            $integration->update(['metadata' => $meta]);
            return $group->id;
        } catch (\Throwable $e) {
            Log::warning('[ShopifyImporter] group create failed: ' . $e->getMessage());
            return null;
        }
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    private function toMinor($price): int
    {
        if ($price === null || $price === '') return 0;
        return (int) round(((float) $price) * 100);
    }

    private function splitTags($tags): array
    {
        if (is_array($tags)) return array_values(array_filter($tags));
        if (is_string($tags) && $tags !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $tags))));
        }
        return [];
    }

    /**
     * Normalise a Shopify address block (customer default_address, order
     * shipping_address / billing_address) into a one-line string + a structured
     * array. Shopify uses the same shape everywhere, so one helper covers all.
     * Returns ['line' => 'street, city, province zip, country', 'struct' => [...]].
     */
    private function formatAddress($a): array
    {
        if (!is_array($a) || empty($a)) return ['line' => '', 'struct' => []];

        $parts = array_filter([
            trim((string) ($a['address1'] ?? '')),
            trim((string) ($a['address2'] ?? '')),
            trim((string) ($a['city'] ?? '')),
            trim(((string) ($a['province'] ?? '')) . ' ' . ((string) ($a['zip'] ?? ''))),
            trim((string) ($a['country'] ?? '')),
        ], fn ($v) => $v !== '');

        $struct = array_filter([
            'name'     => trim(((string) ($a['first_name'] ?? '')) . ' ' . ((string) ($a['last_name'] ?? ''))) ?: ($a['name'] ?? null),
            'company'  => $a['company'] ?? null,
            'address1' => $a['address1'] ?? null,
            'address2' => $a['address2'] ?? null,
            'city'     => $a['city'] ?? null,
            'province' => $a['province'] ?? null,
            'zip'      => $a['zip'] ?? null,
            'country'  => $a['country'] ?? null,
            'phone'    => $a['phone'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return ['line' => implode(', ', array_map('strval', $parts)), 'struct' => $struct];
    }

    private function mapOrderStatus(array $o): string
    {
        $fin = strtolower((string) ($o['financial_status'] ?? ''));
        $ful = strtolower((string) ($o['fulfillment_status'] ?? ''));
        if (in_array($fin, ['refunded', 'voided'], true) || ($o['cancelled_at'] ?? null)) return 'cancelled';
        if ($ful === 'fulfilled') return 'shipped';
        if ($fin === 'paid') return 'paid';
        if ($fin === 'pending') return 'new';
        return 'new';
    }
}

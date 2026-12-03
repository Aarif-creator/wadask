<?php

namespace App\Services\Tiktok;

use App\Models\TiktokShop;
use App\Models\WaProduct;
use App\Models\WaProductVariant;
use App\Services\WhatsAppCatalog\CatalogSyncService;
use Illuminate\Support\Facades\Log;

/**
 * Mirrors a connected TikTok Shop's products into our own tables (wa_products +
 * wa_product_variants) so every catalog surface (dashboard, catalog send,
 * broadcasts, automations, analytics) runs on real local data — the same
 * pattern as {@see \App\Services\Shopify\ShopifyImporter}.
 *
 * Idempotent: each product is keyed by (workspace_id + tiktok_product_id) and
 * each SKU by tiktok_sku_id, so a re-run updates in place instead of
 * duplicating. A single-SKU product with no sales_attributes stays a flat
 * wa_products row (no variant rows), mirroring Shopify's "Default Title" rule.
 *
 * ⚠️ Partner-gated. The TikTok product search endpoint needs the `product`
 * scope approved in Partner Center. Until then the client returns an EMPTY
 * product list and this importer imports 0 — no crash, no partial writes.
 */
class TiktokShopImporter
{
    /**
     * Fetch + mirror this shop's products. Returns the number of products
     * upserted (0 on the partner-gated empty result — never throws).
     */
    public function importProducts(TiktokShop $shop): int
    {
        $client = new TiktokShopClient($shop);
        $rows = $client->getProducts(100);

        $n = $this->importRows($shop, $rows);

        // Stamp sync state + build the display cards the products tab reads,
        // straight from what we just persisted (source of truth = wa_products).
        $this->stampSyncState($shop);

        return $n;
    }

    /**
     * Upsert a batch of raw TikTok product payloads. Split out from the API
     * fetch so tests (and webhooks) can drive the mapping directly. Bulk loop
     * suppresses per-row Meta catalog auto-sync — one batched re-sync instead
     * of one Meta call per product.
     */
    public function importRows(TiktokShop $shop, array $rows): int
    {
        $n = 0;
        CatalogSyncService::withoutAutoSync(function () use ($shop, $rows, &$n) {
            foreach ($rows as $p) {
                if (! is_array($p)) {
                    continue;
                }
                try {
                    $this->upsertProduct($shop, $p);
                    $n++;
                } catch (\Throwable $e) {
                    Log::warning('[TiktokShopImporter] product upsert failed', [
                        'id'  => $p['id'] ?? null,
                        'err' => $e->getMessage(),
                    ]);
                }
            }
        });

        return $n;
    }

    /**
     * Upsert one TikTok product → a WaProduct (+ its SKUs as WaProductVariant
     * rows). Keyed on (workspace_id, tiktok_product_id).
     *
     * TikTok product shape (product/202309 search):
     *   id, title, status, description, main_images[]{urls[]},
     *   skus[]{ id, seller_sku, price{sale_price|tax_exclusive_price, currency},
     *           inventory[]{warehouse_id, quantity}, sales_attributes[]{name, value_name} }
     */
    public function upsertProduct(TiktokShop $shop, array $p): WaProduct
    {
        $skus     = is_array($p['skus'] ?? null) ? array_values(array_filter($p['skus'], 'is_array')) : [];
        $firstSku = $skus[0] ?? [];

        $images   = is_array($p['main_images'] ?? null) ? $p['main_images'] : [];
        $gallery  = [];
        foreach ($images as $img) {
            $u = $this->imageUrl($img);
            if ($u !== null) {
                $gallery[] = $u;
            }
        }
        $imageUrl = $gallery[0] ?? null;

        // Parent price = the first SKU's price — the "from" price shown on
        // cards/catalog; each SKU keeps its own price on its variant row below.
        $parentPrice = $this->skuPriceMinor($firstSku);
        $currency    = $this->skuCurrency($firstSku) ?: 'USD';

        // Aggregate stock across every SKU (each SKU's inventory sums its
        // warehouses). All-untracked → null (unlimited); else the total.
        $totalStock  = null;
        foreach ($skus as $s) {
            $q = $this->skuStock($s);
            if ($q !== null) {
                $totalStock = (int) $totalStock + $q;
            }
        }
        $inStock = $totalStock === null ? true : $totalStock > 0;

        $product = WaProduct::updateOrCreate(
            [
                'workspace_id'      => $shop->workspace_id,
                'tiktok_product_id' => (string) ($p['id'] ?? ''),
            ],
            [
                'user_id'       => $shop->user_id,
                'sku'           => (string) ($firstSku['seller_sku'] ?? ('TIKTOK-' . ($p['id'] ?? ''))),
                'name'          => (string) ($p['title'] ?? 'Untitled'),
                'description'   => strip_tags((string) ($p['description'] ?? '')),
                'body_html'     => (string) ($p['description'] ?? ''),
                'price_minor'   => $parentPrice,
                'currency_code' => $currency,
                'image_url'     => $imageUrl,
                'gallery_json'  => $gallery,
                'stock_qty'     => $totalStock,
                'in_stock'      => $inStock,
                'status'        => $this->mapStatus((string) ($p['status'] ?? '')),
                'category'      => $this->categoryName($p),
                'brand'         => data_get($p, 'brand.name'),
            ],
        );

        $this->syncTiktokSkus($shop, $product, $skus);

        return $product;
    }

    /**
     * Mirror a TikTok product's SKUs into wa_product_variants. Idempotent per
     * tiktok_sku_id. A single SKU with no sales_attributes creates NO variant
     * rows — the flat wa_products row stays the source of truth (parity with the
     * Shopify "Default Title" case). Variants no longer present are pruned.
     */
    private function syncTiktokSkus(TiktokShop $shop, WaProduct $product, array $skus): void
    {
        // Optionless single-SKU product → no variant rows.
        $firstAttrs = is_array($skus[0]['sales_attributes'] ?? null) ? $skus[0]['sales_attributes'] : [];
        if (count($skus) <= 1 && empty($firstAttrs)) {
            WaProductVariant::where('product_id', $product->id)->delete();

            return;
        }

        $keptIds = [];
        $sort = 0;
        foreach ($skus as $s) {
            $opts = [];
            foreach ((is_array($s['sales_attributes'] ?? null) ? $s['sales_attributes'] : []) as $attr) {
                $name = trim((string) ($attr['name'] ?? ''));
                $val  = trim((string) ($attr['value_name'] ?? ''));
                if ($name !== '' && $val !== '') {
                    $opts[$name] = $val;
                }
            }

            $stock = $this->skuStock($s);
            $sku   = (string) ($s['seller_sku'] ?? '');

            $attrs = [
                'product_id'    => $product->id,
                'options_json'  => $opts,
                'variant_label' => implode(' / ', array_values($opts)),
                'sku'           => $sku !== '' ? $sku : null,
                'price_minor'   => $this->skuPriceMinor($s), // null → inherits parent
                'stock_qty'     => $stock,
                'in_stock'      => $stock === null ? true : $stock > 0,
                'sort_order'    => $sort++,
            ];

            // Idempotent per tiktok_sku_id. Look up WITH trashed: variant rows
            // soft-delete on prune, so a SKU that was removed then re-added must
            // be restored in place rather than re-inserted — a fresh insert
            // would collide with the soft-deleted row on the (workspace_id, sku)
            // unique index. Restore + refill covers the reappearing-variant case.
            $row = WaProductVariant::withTrashed()
                ->where('workspace_id', $shop->workspace_id)
                ->where('tiktok_sku_id', (string) ($s['id'] ?? ''))
                ->first();
            if ($row) {
                if (method_exists($row, 'trashed') && $row->trashed()) {
                    $row->restore();
                }
                $row->forceFill($attrs)->save();
            } else {
                $row = WaProductVariant::create($attrs + [
                    'workspace_id'  => $shop->workspace_id,
                    'tiktok_sku_id' => (string) ($s['id'] ?? ''),
                ]);
            }
            $keptIds[] = $row->id;
        }

        if ($keptIds) {
            WaProductVariant::where('product_id', $product->id)
                ->whereNotIn('id', $keptIds)->delete();
        }
    }

    // -----------------------------------------------------------------
    // Mapping helpers
    // -----------------------------------------------------------------

    /**
     * TikTok prices are STRINGS in MAJOR units with a currency (e.g. "115.71"
     * USD, "Rp 39.500" comes as "39500"). They are NOT minor units, so we do
     * NOT divide — we multiply ×100 into our internal price_minor convention
     * (always ×100 regardless of currency; see WaProduct::metaCatalogPrice,
     * which re-scales per-currency only when pushing to Meta). Returns null when
     * the SKU carries no usable price, so the variant inherits the parent.
     */
    private function skuPriceMinor(array $sku): ?int
    {
        $price = data_get($sku, 'price.sale_price');
        if ($price === null || $price === '') {
            $price = data_get($sku, 'price.tax_exclusive_price');
        }
        if ($price === null || $price === '') {
            $price = data_get($sku, 'price.original_price');
        }
        if ($price === null || $price === '') {
            return null;
        }

        return (int) round(((float) $price) * 100);
    }

    private function skuCurrency(array $sku): ?string
    {
        $cur = (string) data_get($sku, 'price.currency', '');

        return $cur !== '' ? strtoupper($cur) : null;
    }

    /**
     * SKU stock = sum of its warehouse inventory quantities. Returns null when
     * the SKU exposes no inventory array at all (untracked/unlimited).
     */
    private function skuStock(array $sku): ?int
    {
        $inv = $sku['inventory'] ?? null;
        if (! is_array($inv) || $inv === []) {
            return null;
        }
        $total = 0;
        foreach ($inv as $w) {
            $total += (int) (is_array($w) ? ($w['quantity'] ?? 0) : 0);
        }

        return $total;
    }

    /** First usable image URL from a TikTok image object. */
    private function imageUrl(array $img): ?string
    {
        $urls = $img['urls'] ?? null;
        if (is_array($urls) && ! empty($urls[0])) {
            return (string) $urls[0];
        }
        $thumbs = $img['thumb_urls'] ?? null;
        if (is_array($thumbs) && ! empty($thumbs[0])) {
            return (string) $thumbs[0];
        }

        return null;
    }

    /** Leaf category name from the TikTok category chain, if any. */
    private function categoryName(array $p): ?string
    {
        $chain = $p['category_chains'] ?? null;
        if (is_array($chain) && $chain !== []) {
            $leaf = end($chain);
            $name = is_array($leaf) ? ($leaf['local_display_name'] ?? $leaf['name'] ?? null) : null;

            return $name !== null && $name !== '' ? (string) $name : null;
        }

        return null;
    }

    /**
     * Map TikTok product status → our status enum. ACTIVATE = live; DELETED =
     * archived; everything else (DRAFT / PENDING / FAILED / *_DEACTIVATED /
     * FREEZE) is treated as draft (not sellable but kept for reference).
     */
    private function mapStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'ACTIVATE', 'ACTIVE'  => 'active',
            'DELETED'             => 'archived',
            default               => 'draft',
        };
    }

    /**
     * Persist a sync timestamp + refresh the products-tab display cards + stats
     * on the shop's meta_json, read straight from the persisted wa_products.
     */
    private function stampSyncState(TiktokShop $shop): void
    {
        try {
            $products = WaProduct::where('workspace_id', $shop->workspace_id)
                ->whereNotNull('tiktok_product_id')
                ->orderByDesc('id')
                ->limit(60)
                ->get();

            $cards = $products->map(fn (WaProduct $p) => [
                'name'   => $p->name,
                'img'    => $p->image_url,
                'price'  => $p->price_display,
                'sold'   => 0,
                'stock'  => $p->stock_qty ?? 0,
                'status' => ($p->in_stock ? 'In stock' : 'Out of stock'),
            ])->all();

            $meta = is_array($shop->meta_json) ? $shop->meta_json : [];
            $meta['products'] = $cards;
            $meta['stats'] = array_merge((array) ($meta['stats'] ?? []), [
                'products' => WaProduct::where('workspace_id', $shop->workspace_id)
                    ->whereNotNull('tiktok_product_id')->count(),
            ]);
            $meta['products_synced_at'] = now()->toIso8601String();

            $shop->forceFill(['meta_json' => $meta])->save();
        } catch (\Throwable $e) {
            Log::warning('[TiktokShopImporter] stamp sync state failed: ' . $e->getMessage());
        }
    }
}

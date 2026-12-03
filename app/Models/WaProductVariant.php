<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One option-combination (e.g. Size M / Colour Black) of a {@see WaProduct}.
 *
 * Per-variant SKU / price / stock live here; a NULL `price_minor` inherits the
 * parent product's price. Stock is tracked at the variant grain (available =
 * stock_qty − reserved_qty). Meta catalog treats each variant as its own item,
 * grouped under the parent product's item_group_id.
 *
 * Additive: single-variant products keep using the flat wa_products row and
 * never create rows here.
 */
class WaProductVariant extends Model
{
    use SoftDeletes;

    protected $table = 'wa_product_variants';

    protected $fillable = [
        'workspace_id', 'product_id',
        'shopify_variant_id', 'woo_variation_id', 'tiktok_sku_id',
        'options_json', 'variant_label',
        'sku', 'price_minor', 'compare_price_minor',
        'stock_qty', 'reserved_qty', 'in_stock',
        'image_url', 'weight_grams',
        'meta_retailer_id', 'meta_sync_status',
        'sort_order',
    ];

    protected $casts = [
        'options_json'        => 'array',
        'price_minor'         => 'integer',
        'compare_price_minor' => 'integer',
        'stock_qty'           => 'integer',
        'reserved_qty'        => 'integer',
        'in_stock'            => 'boolean',
        'weight_grams'        => 'integer',
        'sort_order'          => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(WaProduct::class, 'product_id');
    }

    /** Available units = stock − reserved (never negative). NULL stock = untracked/unlimited (returns null). */
    public function availableQty(): ?int
    {
        if ($this->stock_qty === null) return null; // untracked = unlimited
        return max(0, (int) $this->stock_qty - (int) $this->reserved_qty);
    }

    /**
     * Effective price in minor units — the variant's own price when set,
     * otherwise the parent product's price (the "inherit" behaviour).
     */
    public function effectivePriceMinor(): int
    {
        if ($this->price_minor !== null) {
            return (int) $this->price_minor;
        }
        return (int) ($this->product?->price_minor ?? 0);
    }

    /**
     * Human label for the option combination, e.g. "Black / M". Uses the stored
     * `variant_label` when present, else builds it from options_json values.
     */
    public function label(): string
    {
        $label = trim((string) $this->variant_label);
        if ($label !== '') return $label;
        $opts = is_array($this->options_json) ? $this->options_json : [];
        return implode(' / ', array_map('strval', array_values($opts)));
    }
}

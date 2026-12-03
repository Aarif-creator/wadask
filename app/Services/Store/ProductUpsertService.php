<?php

namespace App\Services\Store;

use App\Models\WaProduct;

/**
 * Single write-point for creating/updating a catalog product from a normalized
 * row. Used by the CSV/bulk importer (and available to any other importer).
 * Keyed by SKU within the workspace so re-importing updates in place; rows with
 * no SKU always create a new product.
 */
class ProductUpsertService
{
    /**
     * @param array $row normalized keys: name, sku, price, compare_price, stock,
     *   description, category, brand, image_url, currency, status.
     */
    public function upsertSimple(int $workspaceId, int $userId, array $row): WaProduct
    {
        $name = trim((string) ($row['name'] ?? ''));
        if ($name === '') $name = 'Untitled';
        $sku  = trim((string) ($row['sku'] ?? ''));

        $stockRaw = $row['stock'] ?? null;
        $tracked  = $stockRaw !== null && $stockRaw !== '';
        $stockQty = $tracked ? max(0, (int) $stockRaw) : null;   // blank = untracked
        $status   = strtolower(trim((string) ($row['status'] ?? 'active')));
        $status   = in_array($status, ['active', 'draft', 'archived'], true) ? $status : 'active';

        $attrs = [
            'user_id'             => $userId,
            'name'                => $name,
            'price_minor'         => $this->toMinor($row['price'] ?? 0),
            'compare_price_minor' => $this->toMinor($row['compare_price'] ?? null),
            'currency_code'       => trim((string) ($row['currency'] ?? '')) ?: 'USD',
            'description'         => trim((string) ($row['description'] ?? '')) ?: null,
            'category'            => trim((string) ($row['category'] ?? '')) ?: null,
            'brand'               => trim((string) ($row['brand'] ?? '')) ?: null,
            'image_url'           => trim((string) ($row['image_url'] ?? '')) ?: null,
            'in_stock'            => $tracked ? ($stockQty > 0) : true,
            'stock_qty'           => $stockQty,
            'status'              => $status,
        ];

        // Idempotent by SKU when present; otherwise a fresh product each import.
        if ($sku !== '') {
            $attrs['sku'] = $sku;
            return WaProduct::updateOrCreate(
                ['workspace_id' => $workspaceId, 'sku' => $sku],
                $attrs,
            );
        }

        $attrs['workspace_id'] = $workspaceId;
        return WaProduct::create($attrs);
    }

    private function toMinor($price): ?int
    {
        if ($price === null || $price === '') return null;
        // Strip currency symbols / thousands separators, keep the decimal.
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $price);
        if ($clean === '' || $clean === '-' || $clean === '.') return null;
        return (int) round(((float) $clean) * 100);
    }
}

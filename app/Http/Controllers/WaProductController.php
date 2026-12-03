<?php

namespace App\Http\Controllers;

use App\Models\WaProduct;
use App\Models\WaProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class WaProductController extends Controller
{
    public function index(Request $request): View
    {
        $wsId = Auth::user()->current_workspace_id;
        $q = trim((string) $request->string('q')->toString());
        $rows = WaProduct::forWorkspace($wsId)
            ->when($q !== '', fn ($qq) => $qq->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"))
            ->ordered()->paginate(25)->withQueryString();
        return view('user.store.products.index', compact('rows', 'q'));
    }

    public function create(): View
    {
        return view('user.store.products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $wsId = Auth::user()->current_workspace_id;
        $data = $this->validateProduct($request);
        $product = new WaProduct(array_merge($data, ['workspace_id' => $wsId, 'user_id' => Auth::id()]));
        $product->save();
        $this->handleImage($request, $product);
        $this->syncVariants($request, $product);
        return redirect()->route('user.store.products.index')->with('status', 'Product created.');
    }

    public function edit(int $id): View
    {
        $wsId = Auth::user()->current_workspace_id;
        $product = WaProduct::forWorkspace($wsId)->findOrFail($id);
        return view('user.store.products.edit', compact('product'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $wsId = Auth::user()->current_workspace_id;
        $product = WaProduct::forWorkspace($wsId)->findOrFail($id);
        $data = $this->validateProduct($request, $id);
        $product->fill($data);
        $product->save();
        $this->handleImage($request, $product);
        $this->syncVariants($request, $product);
        return redirect()->route('user.store.products.index')->with('status', 'Product updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $wsId = Auth::user()->current_workspace_id;
        WaProduct::forWorkspace($wsId)->findOrFail($id)->delete();
        return redirect()->route('user.store.products.index')->with('status', 'Product removed.');
    }

    /**
     * Lightweight JSON listing used by the team-inbox + chat catalog
     * picker modal. Optional `q=` filters by name/SKU. Only returns
     * active, in-stock products — disabled ones can't be sent.
     */
    public function apiList(Request $request): JsonResponse
    {
        $wsId = Auth::user()?->current_workspace_id;
        if (!$wsId) return response()->json(['ok' => false, 'products' => []]);

        $q = trim((string) $request->string('q')->toString());
        $rows = WaProduct::forWorkspace($wsId)
            ->where('status', 'active')
            ->where('in_stock', true)
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($q2) use ($q) {
                    $q2->where('name', 'like', '%' . $q . '%')
                       ->orWhere('sku', 'like', '%' . $q . '%');
                });
            })
            ->ordered()
            ->limit(120)
            ->get(['id', 'sku', 'name', 'image_url', 'price_minor', 'currency_code', 'category', 'meta_retailer_id', 'meta_sync_status']);

        return response()->json([
            'ok'       => true,
            'products' => $rows->map(fn ($p) => [
                'id'           => $p->id,
                'name'         => $p->name,
                'sku'          => $p->sku,
                'image_url'    => $p->image_url,
                'category'     => $p->category,
                'price_minor'  => $p->price_minor,
                'price_display'=> $p->price_display,
                'currency'     => $p->currency_code,
                'retailer_id'  => $p->meta_retailer_id ?: ($p->sku ?: 'wsn-' . $p->id),
                'synced'       => $p->meta_sync_status === 'synced',
            ])->values(),
        ]);
    }

    public function shareLinks(int $id): JsonResponse
    {
        $wsId = Auth::user()->current_workspace_id;
        $product = WaProduct::forWorkspace($wsId)->findOrFail($id);
        $sf = \App\Models\WaStorefront::where('workspace_id', $wsId)->first();
        $cfg = \App\Models\WaProviderConfig::query()->primaryForWorkspace($wsId)->first();
        $publicUrl = $sf ? rtrim($sf->public_url, '/') . '/p/' . $product->slug : null;
        $waNumber = $cfg?->phone_number ?: '';
        $waText   = "Hi! I want to order:\n\n*{$product->name}* — {$product->price_display}\n" . ($product->image_url ? $product->image_url . "\n" : '') . "\nQty: 1";
        $waLink = $waNumber ? 'https://wa.me/' . preg_replace('/\D+/', '', $waNumber) . '?text=' . rawurlencode($waText) : null;
        return response()->json([
            'ok' => true,
            'public_url' => $publicUrl,
            'wa_link'    => $waLink,
            'product'    => ['id' => $product->id, 'name' => $product->name, 'image' => $product->image_url],
        ]);
    }

    /**
     * Send ONE product straight to a customer's WhatsApp number — the "send it
     * to a customer" action the storefront share modal was missing (it only
     * copied links). Sends the product image + a caption (name, price, short
     * description, storefront link) as a normal WhatsApp message through the
     * workspace's connected device, so it works on BOTH engines (Unofficial +
     * WABA) with no dependency on a synced Meta catalog. The send is mirrored
     * into the Team Inbox thread for that number like every other outbound.
     */
    public function sendToNumber(Request $request, int $id): JsonResponse
    {
        $wsId = (int) (Auth::user()->current_workspace_id ?? 0);
        abort_unless($wsId, 403);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
        ]);
        $digits = preg_replace('/\D+/', '', (string) $data['phone']);
        if (strlen($digits) < 7) {
            return response()->json(['ok' => false, 'message' => 'Enter a valid WhatsApp number with country code.'], 422);
        }

        $product = WaProduct::forWorkspace($wsId)->findOrFail($id);

        // Connected sender — same rule the catalog send uses: the pinned/active
        // connected device for this workspace.
        $device = \App\Models\Device::query()->forCurrentWorkspace()
            ->where('status', 'connected')->orderByDesc('active')->first();
        if (! $device) {
            return response()->json(['ok' => false, 'message' => 'No connected WhatsApp device. Pair one at /devices first.'], 422);
        }
        $devicePhone = preg_replace('/\D+/', '', (string) ($device->country_code . $device->phone_number)) ?: null;

        // Caption — product name + price, optional short description, and the
        // storefront product link so the customer can open + order.
        $sf = \App\Models\WaStorefront::where('workspace_id', $wsId)->first();
        $link = ($sf && $sf->public_url) ? rtrim($sf->public_url, '/') . '/p/' . $product->slug : null;
        $caption = '*' . $product->name . '* — ' . $product->price_display;
        if (trim((string) $product->description) !== '') {
            $caption .= "\n\n" . mb_substr(trim((string) $product->description), 0, 300);
        }
        if ($link) $caption .= "\n\n" . $link;

        // Find-or-create the thread (ONE THREAD PER NUMBER) so it shows in the
        // Team Inbox, exactly like the catalog send.
        $conv = \App\Services\Inbox\ConversationResolver::findOrCreate($wsId, $digits, [
            'device_id'    => $device->id,
            'status'       => 'open',
            'inbox_status' => 'open',
            'origin'       => 'inbox',
        ]);
        if (! $conv) {
            return response()->json(['ok' => false, 'message' => 'Could not open a conversation for that number.'], 500);
        }

        // Image can be a stored path OR an external URL (R2/CDN) — the dispatcher
        // handles both (it passes an http(s) media_path straight through).
        $img = trim((string) $product->image_url);

        $message = \App\Models\InboxMessage::create([
            'conversation_id' => $conv->id,
            'user_id'         => Auth::id(),
            'direction'       => 'out',
            'from_number'     => $devicePhone,
            'to_number'       => $digits,
            'body'            => $caption,
            'media_path'      => $img !== '' ? $img : null,
            'media_type'      => $img !== '' ? 'image' : null,
            'status'          => 'pending',
            'meta'            => ['source' => 'product_share', 'product_id' => $product->id],
        ]);

        $platform = \App\Enums\WaProvider::tryFrom(\App\Services\WorkspaceEngine::ENGINE_BAILEYS)?->legacyCode() ?? 'W';
        try {
            $result = app(\App\Services\InboxDispatcher::class)->send($message, $platform);
        } catch (\Throwable $e) {
            $message->update(['status' => 'failed', 'failure_reason' => mb_substr($e->getMessage(), 0, 191)]);
            return response()->json(['ok' => false, 'message' => 'Send failed: ' . $e->getMessage()], 500);
        }

        if (($result['ok'] ?? false) === true) {
            $upd = ['status' => 'sent', 'sent_at' => now()];
            if (! empty($result['provider_id'])) {
                $upd['meta'] = array_merge($message->meta ?? [], ['wa_message_id' => (string) $result['provider_id']]);
            }
            $message->update($upd);
            return response()->json(['ok' => true, 'message' => 'Product sent to ' . $digits . '.']);
        }

        $message->update(['status' => 'failed', 'failure_reason' => mb_substr((string) ($result['error'] ?? 'unknown'), 0, 191)]);
        return response()->json(['ok' => false, 'message' => 'Could not deliver: ' . ($result['error'] ?? 'the engine rejected the send.')], 502);
    }

    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        $rules = [
            'name'                 => 'required|string|max:191',
            'sku'                  => 'nullable|string|max:96',
            'description'          => 'nullable|string|max:2000',
            'body_html'            => 'nullable|string|max:65535',
            'price_major'          => 'required|numeric|min:0|max:1000000',
            'compare_price_major'  => 'nullable|numeric|min:0|max:1000000',
            'currency_code'        => 'required|string|size:3|in:INR,USD,EUR,GBP,AED,KES,NGN,ZAR,BRL,MXN,CRC,PHP,IDR,SGD,MYR,THB,VND,EGP,PKR,BDT,LKR',
            'in_stock'             => 'sometimes|boolean',
            'stock_qty'            => 'nullable|integer|min:0|max:1000000',
            'sort_order'           => 'nullable|integer|min:0|max:9999',
            'status'               => 'nullable|string|in:active,draft,archived',
            'weight_grams'         => 'nullable|integer|min:0|max:1000000',
            'category'             => 'nullable|string|max:96',
            'tags'                 => 'nullable|string|max:1024',
            'image'                => 'nullable|image|max:4096',
            'image_url'            => 'nullable|url|max:1024',
            'gallery_urls'         => 'nullable|array|max:12',
            'gallery_urls.*'       => 'nullable|url|max:1024',
        ];
        $data = $request->validate($rules);
        $data['price_minor'] = (int) round(((float) $data['price_major']) * 100);
        $data['compare_price_minor'] = !empty($data['compare_price_major'])
            ? (int) round(((float) $data['compare_price_major']) * 100)
            : null;
        $data['in_stock'] = (bool) ($data['in_stock'] ?? true);
        $data['status']   = $data['status'] ?? 'active';

        // Tags arrive as a CSV string in the form; normalise to a
        // unique, trimmed array stored in tags_json.
        if (!empty($data['tags'])) {
            $tags = array_filter(array_map('trim', explode(',', $data['tags'])));
            $data['tags_json'] = array_values(array_unique($tags));
        } else {
            $data['tags_json'] = null;
        }

        // Normalise gallery_urls[] (drops empty rows, dedupes, caps at 12)
        // into the gallery_json field. NULL when there are no URLs so
        // the form's "empty" state is preserved.
        if (!empty($data['gallery_urls'])) {
            $gallery = array_values(array_unique(array_filter(array_map('trim', $data['gallery_urls']))));
            $data['gallery_json'] = array_slice($gallery, 0, 12) ?: null;
        } else {
            $data['gallery_json'] = null;
        }

        unset($data['price_major'], $data['compare_price_major'], $data['image'], $data['tags'], $data['gallery_urls']);
        return $data;
    }

    private function handleImage(Request $request, WaProduct $product): void
    {
        if (!$request->hasFile('image')) return;
        $path = $request->file('image')->store('store-products', media_disk());
        $product->update(['image_url' => media_url($path)]);
    }

    /**
     * Upsert the product's variant rows from the submitted `variants[]` array.
     *
     * Each row carries its option combination as a JSON string in
     * `variants[i][options]` (e.g. {"Color":"Black","Size":"M"}), plus an
     * optional per-variant SKU, price (MAJOR units, blank = inherit the parent),
     * stock qty and image URL. Rows with an `id` update the matching existing
     * variant; rows without one are created; any existing variant NOT present in
     * the submission is soft-deleted (the merchant removed it).
     *
     * Backward-compatible: the reconcile only runs when the variants editor was
     * actually rendered in the form (hidden `variants_present=1`). Any other
     * caller — the API, an old cached form — that doesn't send it leaves the
     * product's variants completely untouched, so a product saved with no
     * variants behaves exactly as before.
     *
     * The whole upsert runs inside CatalogSyncService::withoutAutoSync() so we
     * never fire a Meta catalog push per variant row — the parent product's own
     * save already performed the single sync, matching how the bulk importer
     * batches its pushes.
     */
    private function syncVariants(Request $request, WaProduct $product): void
    {
        // Only reconcile when the variants editor was present in the submission.
        if (! $request->boolean('variants_present')) {
            return;
        }

        $request->validate([
            'variants'             => 'nullable|array|max:300',
            'variants.*.id'        => 'nullable|integer',
            'variants.*.options'   => 'nullable|string|max:2000',
            'variants.*.sku'       => 'nullable|string|max:96',
            'variants.*.price'     => 'nullable|numeric|min:0|max:1000000',
            'variants.*.stock'     => 'nullable|integer|min:0|max:1000000',
            'variants.*.image_url' => 'nullable|string|max:1024',
        ]);

        $rows  = $request->input('variants', []);
        $rows  = is_array($rows) ? $rows : [];
        $wsId  = (int) $product->workspace_id;
        $keep  = [];

        \App\Services\WhatsAppCatalog\CatalogSyncService::withoutAutoSync(function () use ($rows, $product, $wsId, &$keep) {
            $sort = 0;
            foreach ($rows as $row) {
                if (! is_array($row)) continue;

                // Decode the option combination. Accepts a JSON string (what the
                // form posts) or an already-decoded array. Empty keys/values are
                // dropped; a row with no usable options is skipped entirely.
                $options = [];
                $raw = $row['options'] ?? null;
                if (is_string($raw) && trim($raw) !== '') {
                    $decoded = json_decode($raw, true);
                    $raw = is_array($decoded) ? $decoded : [];
                }
                if (is_array($raw)) {
                    foreach ($raw as $k => $v) {
                        $k = trim((string) $k);
                        $v = trim((string) $v);
                        if ($k !== '' && $v !== '') $options[$k] = $v;
                    }
                }
                if (empty($options)) continue;

                $label = implode(' / ', array_map('strval', array_values($options)));

                // Price: MAJOR → minor. Blank/null = inherit the parent (NULL).
                $priceRaw = $row['price'] ?? '';
                $priceMinor = ($priceRaw === '' || $priceRaw === null)
                    ? null
                    : (int) round(((float) $priceRaw) * 100);

                // Stock: blank = untracked (treated as available); explicit 0 =
                // sold out; >0 = in stock with that quantity.
                $stockRaw = $row['stock'] ?? '';
                $stockGiven = ($stockRaw !== '' && $stockRaw !== null);
                $stock  = $stockGiven ? (int) $stockRaw : 0;
                $inStock = $stockGiven ? ($stock > 0) : true;

                $sku = trim((string) ($row['sku'] ?? ''));
                $img = trim((string) ($row['image_url'] ?? ''));

                $attrs = [
                    'workspace_id'  => $wsId,
                    'product_id'    => $product->id,
                    'options_json'  => $options,
                    'variant_label' => $label,
                    'sku'           => $sku !== '' ? $sku : null,
                    'price_minor'   => $priceMinor,
                    'stock_qty'     => $stock,
                    'in_stock'      => $inStock,
                    'image_url'     => $img !== '' ? $img : null,
                    'sort_order'    => $sort++,
                ];

                $id = (int) ($row['id'] ?? 0);
                $variant = $id > 0
                    ? WaProductVariant::where('product_id', $product->id)->where('workspace_id', $wsId)->find($id)
                    : null;

                if ($variant) {
                    $variant->fill($attrs)->save();
                } else {
                    $variant = WaProductVariant::create($attrs);
                }
                $keep[] = $variant->id;
            }

            // Soft-delete the variants the merchant removed (everything not kept).
            WaProductVariant::where('product_id', $product->id)
                ->where('workspace_id', $wsId)
                ->when(! empty($keep), fn ($q) => $q->whereNotIn('id', $keep))
                ->get()
                ->each(fn ($v) => $v->delete());
        });
    }

    // -----------------------------------------------------------------
    // CSV / bulk import (2.3)
    // -----------------------------------------------------------------

    /** Column header → normalized field. Case/space/punctuation-insensitive. */
    private const CSV_ALIASES = [
        'name'          => ['name', 'title', 'productname', 'product'],
        'sku'           => ['sku', 'code', 'barcode', 'itemcode'],
        'price'         => ['price', 'sellingprice', 'saleprice', 'amount', 'rate'],
        'compare_price' => ['compareprice', 'compareatprice', 'mrp', 'listprice', 'regularprice', 'originalprice'],
        'stock'         => ['stock', 'stockqty', 'quantity', 'qty', 'inventory', 'stockquantity'],
        'description'   => ['description', 'desc', 'details'],
        'category'      => ['category', 'type', 'producttype'],
        'brand'         => ['brand', 'vendor', 'manufacturer'],
        'image_url'     => ['imageurl', 'image', 'imagelink', 'photo', 'picture'],
        'currency'      => ['currency', 'currencycode'],
        'status'        => ['status', 'state'],
    ];

    /** Download a ready-to-fill CSV template. */
    public function sampleCsv(): \Symfony\Component\HttpFoundation\Response
    {
        $headers = ['name', 'sku', 'price', 'compare_price', 'stock', 'description', 'category', 'brand', 'image_url', 'currency', 'status'];
        $rows = [
            $headers,
            ['Blue T-Shirt', 'TS-BLUE', '19.99', '24.99', '50', 'Soft cotton tee', 'Apparel', 'Acme', 'https://example.com/tee.jpg', 'USD', 'active'],
            ['Coffee Mug', 'MUG-01', '9.50', '', '', 'Ceramic 300ml', 'Home', 'Acme', '', 'USD', 'active'],
        ];
        $csv = '';
        foreach ($rows as $r) {
            $csv .= implode(',', array_map(fn ($c) => '"' . str_replace('"', '""', (string) $c) . '"', $r)) . "\n";
        }
        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products-sample.csv"',
        ]);
    }

    /** Import products from an uploaded CSV. Idempotent by SKU. */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel|max:10240',
        ]);

        $wsId   = (int) (Auth::user()->current_workspace_id ?? 0);
        $userId = (int) Auth::id();

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (!$handle) return back()->with('error', __('Could not read the file.'));

        $headerRow = fgetcsv($handle);
        if (!$headerRow) { fclose($handle); return back()->with('error', __('The file is empty.')); }
        $map = $this->mapCsvColumns($headerRow);
        if (!isset($map['name']) && !isset($map['sku'])) {
            fclose($handle);
            return back()->with('error', __('The CSV needs at least a name or sku column.'));
        }

        $svc = app(\App\Services\Store\ProductUpsertService::class);
        $created = 0; $failed = 0;

        // One batched Meta resync instead of a push per row.
        \App\Services\WhatsAppCatalog\CatalogSyncService::withoutAutoSync(function () use ($handle, $map, $svc, $wsId, $userId, &$created, &$failed) {
            $line = 1;
            while (($cols = fgetcsv($handle)) !== false) {
                $line++;
                // Skip fully blank lines.
                if (count(array_filter($cols, fn ($c) => trim((string) $c) !== '')) === 0) continue;
                $row = [];
                foreach ($map as $field => $idx) {
                    $row[$field] = $cols[$idx] ?? null;
                }
                if (trim((string) ($row['name'] ?? '')) === '' && trim((string) ($row['sku'] ?? '')) === '') { continue; }
                try {
                    $svc->upsertSimple($wsId, $userId, $row);
                    $created++;
                } catch (\Throwable $e) {
                    $failed++;
                    \Log::warning('[ProductImport] row ' . $line . ' failed: ' . $e->getMessage());
                }
            }
        });
        fclose($handle);

        // Push the freshly imported catalog to Meta in one batch (if linked).
        try { app(\App\Services\WhatsAppCatalog\CatalogSyncService::class)->flushWorkspace($wsId); } catch (\Throwable $e) {}

        $msg = __(':n products imported.', ['n' => $created]) . ($failed ? ' ' . __(':f rows skipped.', ['f' => $failed]) : '');
        return redirect()->route('user.store.products.index')->with('status', $msg);
    }

    /** Match CSV header labels to normalized fields via CSV_ALIASES. */
    private function mapCsvColumns(array $headers): array
    {
        $norm = fn ($h) => preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $h)));
        $map = [];
        foreach ($headers as $i => $h) {
            $key = $norm($h);
            foreach (self::CSV_ALIASES as $field => $aliases) {
                if (isset($map[$field])) continue;
                if (in_array($key, $aliases, true)) { $map[$field] = $i; break; }
            }
        }
        return $map;
    }
}

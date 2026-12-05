<?php

namespace App\Services\Ai;

use App\Models\AiKnowledgeChunk;
use App\Models\AiTrainingSource;
use App\Support\UrlSafety;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Pure-MySQL RAG service — chunks text/Q&A/files/sitemaps/captioned-images,
 * stores normalized embeddings in `ai_knowledge_chunks`, and retrieves top-k
 * passages by cosine similarity without an external vector database.
 */
class RagService
{
    private const DIMS = 128;

    /**
     * Chunk and index a training source into `ai_knowledge_chunks`.
     */
    public function indexSource(AiTrainingSource $source, ?string $imagePath = null, ?string $imageCaption = null): int
    {
        if (!Schema::hasTable('ai_knowledge_chunks')) {
            return 0;
        }

        AiKnowledgeChunk::where('source_id', $source->id)->delete();

        $raw = match ($source->kind) {
            'qa'    => "Q: " . trim((string) $source->question) . "\nA: " . trim((string) $source->answer),
            'image' => trim((string) ($imageCaption ?: $source->content ?: $source->label)),
            default => trim((string) $source->content),
        };

        if ($raw === '') {
            return 0;
        }

        $chunks = $this->chunkText($raw, 800, 150);
        $priority = $source->kind === 'qa' ? 5 : 1;

        $count = 0;
        foreach ($chunks as $idx => $chunk) {
            AiKnowledgeChunk::create([
                'workspace_id'    => $source->workspace_id,
                'assistant_id'    => $source->assistant_id,
                'source_id'       => $source->id,
                'kind'            => $source->kind,
                'chunk_index'     => $idx,
                'priority'        => $priority,
                'content'         => $chunk,
                'image_path'      => $imagePath,
                'image_caption'   => $imageCaption,
                'tokens_estimate' => (int) ceil(mb_strlen($chunk) / 4),
                'embedding_json'  => $this->embed($chunk),
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Index a high-priority corrected-answer override from the Review Queue.
     */
    public function indexOverride(int $workspaceId, ?int $assistantId, string $question, string $answer): AiKnowledgeChunk
    {
        $text = "Q: " . trim($question) . "\nA: " . trim($answer);
        return AiKnowledgeChunk::create([
            'workspace_id'    => $workspaceId,
            'assistant_id'    => $assistantId,
            'source_id'       => null,
            'kind'            => 'override',
            'chunk_index'     => 0,
            'priority'        => 10,
            'content'         => $text,
            'tokens_estimate' => (int) ceil(mb_strlen($text) / 4),
            'embedding_json'  => $this->embed($text),
        ]);
    }

    /**
     * Retrieve top-k passages for a query with cosine similarity scores.
     *
     * @return array<int, array{id:int, kind:string, content:string, score:float, tokens:int, image_path:?string, image_caption:?string}>
     */
    public function search(int $workspaceId, ?int $assistantId, string $query, int $topK = 5, float $threshold = 0.05): array
    {
        if (!Schema::hasTable('ai_knowledge_chunks') || trim($query) === '') {
            return [];
        }

        $qVec = $this->embed($query);
        $rows = AiKnowledgeChunk::where('workspace_id', $workspaceId)
            ->where(function ($q) use ($assistantId) {
                $q->whereNull('assistant_id');
                if ($assistantId) {
                    $q->orWhere('assistant_id', $assistantId);
                }
            })
            ->orderByDesc('priority')
            ->limit(500)
            ->get();

        $scored = [];
        foreach ($rows as $row) {
            $vec = is_array($row->embedding_json) ? $row->embedding_json : [];
            $sim = $this->cosine($qVec, $vec);
            // Boost high-priority overrides slightly on tie/near-tie
            $boosted = $sim + (($row->priority > 1) ? 0.05 * min($row->priority, 10) / 10 : 0.0);
            if ($sim >= $threshold || $row->priority >= 10 && $sim >= 0.02) {
                $scored[] = [
                    'id'            => $row->id,
                    'kind'          => $row->kind,
                    'content'       => $row->content,
                    'score'         => round($sim, 4),
                    'sort_score'    => $boosted,
                    'tokens'        => (int) $row->tokens_estimate,
                    'image_path'    => $row->image_path,
                    'image_caption' => $row->image_caption,
                ];
            }
        }

        usort($scored, fn ($a, $b) => $b['sort_score'] <=> $a['sort_score']);
        $top = array_slice($scored, 0, max(1, $topK));
        foreach ($top as &$item) {
            unset($item['sort_score']);
        }
        return $top;
    }

    /**
     * Crawl a sitemap.xml URL (SSRF-guarded) and extract plain text from up to 20 pages.
     *
     * @return array{0:bool, 1:?string, 2:?string, 3:int} [ok, combinedText, error, pageCount]
     */
    public function crawlSitemap(string $sitemapUrl, int $maxPages = 20): array
    {
        if (!UrlSafety::isPublicHttpUrl($sitemapUrl)) {
            return [false, null, 'Blocked: sitemap URL must be a public HTTP(S) address.', 0];
        }

        try {
            $resp = Http::withoutRedirecting()->timeout(15)->get($sitemapUrl);
            if (!$resp->successful()) {
                return [false, null, 'Sitemap fetch returned HTTP ' . $resp->status(), 0];
            }
            $xml = (string) $resp->body();
        } catch (\Throwable $e) {
            return [false, null, 'Could not fetch sitemap: ' . $e->getMessage(), 0];
        }

        preg_match_all('/<loc>\s*(https?:\/\/[^<\s]+)\s*<\/loc>/i', $xml, $m);
        $urls = array_slice(array_values(array_unique($m[1] ?? [])), 0, $maxPages);
        if (empty($urls)) {
            return [false, null, 'No <loc> URLs found in sitemap.xml.', 0];
        }

        $parts = [];
        $crawled = 0;
        foreach ($urls as $u) {
            if (!UrlSafety::isPublicHttpUrl($u)) {
                continue;
            }
            try {
                $r = Http::withoutRedirecting()->timeout(10)->get($u);
                if (!$r->successful()) {
                    continue;
                }
                $html = (string) $r->body();
                $clean = preg_replace('/<(script|style|noscript)[^>]*>.*?<\/\1>/is', ' ', $html);
                $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $clean)));
                if ($text !== '') {
                    $parts[] = "[Source: {$u}]\n" . mb_substr($text, 0, 8000);
                    $crawled++;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        if ($crawled === 0) {
            return [false, null, 'Could not extract readable text from any sitemap URL.', 0];
        }

        return [true, mb_substr(implode("\n\n", $parts), 0, 200000), null, $crawled];
    }

    /**
     * Split text into overlapping character chunks.
     *
     * @return array<int, string>
     */
    public function chunkText(string $text, int $size = 800, int $overlap = 150): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return [];
        }
        $len = mb_strlen($text);
        if ($len <= $size) {
            return [$text];
        }

        $chunks = [];
        $pos = 0;
        $step = max(100, $size - $overlap);
        while ($pos < $len) {
            $slice = trim(mb_substr($text, $pos, $size));
            if ($slice !== '') {
                $chunks[] = $slice;
            }
            $pos += $step;
        }
        return $chunks;
    }

    /**
     * Deterministic L2-normalized hashed character-trigram + word embedding (128-dim).
     * Works offline in pure PHP with zero external vector DB or API dependency.
     *
     * @return array<int, float>
     */
    public function embed(string $text): array
    {
        $vec = array_fill(0, self::DIMS, 0.0);
        $norm = mb_strtolower(trim($text));
        if ($norm === '') {
            return $vec;
        }

        $words = preg_split('/[^\p{L}\p{N}]+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($words as $w) {
            $h = abs(crc32($w)) % self::DIMS;
            $vec[$h] += 1.5;
            $wLen = mb_strlen($w);
            for ($i = 0; $i <= $wLen - 3; $i++) {
                $tri = mb_substr($w, $i, 3);
                $th = abs(crc32($tri)) % self::DIMS;
                $vec[$th] += 0.5;
            }
        }

        $mag = 0.0;
        foreach ($vec as $v) {
            $mag += $v * $v;
        }
        $mag = sqrt($mag);
        if ($mag > 0) {
            foreach ($vec as $i => $v) {
                $vec[$i] = round($v / $mag, 5);
            }
        }
        return $vec;
    }

    private function cosine(array $a, array $b): float
    {
        if (empty($a) || empty($b)) {
            return 0.0;
        }
        $dot = 0.0;
        $n = min(count($a), count($b));
        for ($i = 0; $i < $n; $i++) {
            $dot += ((float) $a[$i]) * ((float) $b[$i]);
        }
        return max(0.0, min(1.0, $dot));
    }
}

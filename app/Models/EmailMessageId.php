<?php

namespace App\Models;

use App\Services\Email\Support\MessageId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * Every Message-ID this workspace has seen, in either direction. Does the two
 * jobs threading needs: deduplicating inbound mail, and resolving which thread a
 * reply belongs to. Both are keyed on (workspace_id, message_hash).
 */
class EmailMessageId extends Model
{
    protected $table = 'email_message_ids';

    protected $fillable = [
        'workspace_id', 'mailbox_id', 'conversation_id', 'inbox_message_id',
        'message_hash', 'message_id', 'direction',
    ];

    /**
     * Claim a Message-ID for this workspace. False means we already have it.
     *
     * DEDUPE BY INSERT, NOT BY LOOKUP. "Does this id exist? no? store it" is a
     * read-then-write with no lock, so two concurrent polls can both pass the
     * check and both insert. Here the unique index IS the check: the database
     * rejects the loser, with no window between deciding and acting. Scoped to
     * the workspace, because a mailing list or CC'd thread legitimately reaches
     * two tenants and each must dedupe only against itself.
     */
    public static function claim(
        int $workspaceId,
        string $rawMessageId,
        ?int $mailboxId = null,
        ?int $conversationId = null,
        string $direction = 'in'
    ): bool {
        $normalised = MessageId::normalise($rawMessageId);

        if ($workspaceId <= 0 || $normalised === '') {
            return false;
        }

        try {
            static::query()->create([
                'workspace_id'    => $workspaceId,
                'mailbox_id'      => $mailboxId,
                'conversation_id' => $conversationId,
                'message_hash'    => MessageId::hash($rawMessageId),
                'message_id'      => mb_substr($rawMessageId, 0, 255),
                'direction'       => $direction,
            ]);

            return true;
        } catch (UniqueConstraintViolationException $e) {
            return false;
        }
    }

    /**
     * The conversation an inbound reply belongs to, resolved from its threading
     * headers.
     *
     * SECURITY: the workspace scope here is load-bearing. References and
     * In-Reply-To are attacker-controlled and Message-IDs are not secret — they
     * appear in the headers of every mail we send. An unscoped match would let
     * anyone who has ever received our mail post themselves into another
     * workspace's thread by quoting its id.
     */
    public static function conversationFor(int $workspaceId, array $parentIds): ?int
    {
        if ($workspaceId <= 0 || ! $parentIds) {
            return null;
        }

        $hashes = array_map([MessageId::class, 'hash'], $parentIds);

        $rows = static::query()
            ->where('workspace_id', $workspaceId)
            ->whereIn('message_hash', $hashes)
            ->whereNotNull('conversation_id')
            ->pluck('conversation_id', 'message_hash');

        // Honour the caller's ordering: In-Reply-To (direct parent) first, then
        // the References chain nearest-ancestor-first — the closest match is the
        // most specific thread.
        foreach ($hashes as $hash) {
            if (isset($rows[$hash])) {
                return (int) $rows[$hash];
            }
        }

        return null;
    }

    /**
     * Give back a claim whose message could not be stored, so the next pass can
     * retry it. Only a claim that never got attached to a thread — if it HAS a
     * conversation the message did land, and deleting would let a duplicate in.
     */
    public static function release(int $workspaceId, string $rawMessageId): void
    {
        static::query()
            ->where('workspace_id', $workspaceId)
            ->where('message_hash', MessageId::hash($rawMessageId))
            ->whereNull('conversation_id')
            ->delete();
    }

    /**
     * Attach a conversation to an id we recorded before the thread existed.
     * Inbound ingest claims the id first (to win the dedupe race) and only then
     * finds or creates the conversation, so the row is briefly unattached.
     */
    public static function attach(int $workspaceId, string $rawMessageId, int $conversationId, ?int $inboxMessageId = null): void
    {
        static::query()
            ->where('workspace_id', $workspaceId)
            ->where('message_hash', MessageId::hash($rawMessageId))
            ->update([
                'conversation_id'  => $conversationId,
                'inbox_message_id' => $inboxMessageId,
                'updated_at'       => Carbon::now(),
            ]);
    }
}

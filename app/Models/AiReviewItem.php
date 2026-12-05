<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiReviewItem extends Model
{
    protected $table = 'ai_review_queue';

    protected $fillable = [
        'workspace_id',
        'assistant_id',
        'user_id',
        'source',
        'question',
        'original_answer',
        'corrected_answer',
        'status',
    ];

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(AiChatAssistant::class, 'assistant_id');
    }
}

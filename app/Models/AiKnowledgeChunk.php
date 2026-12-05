<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeChunk extends Model
{
    protected $table = 'ai_knowledge_chunks';

    protected $fillable = [
        'workspace_id',
        'assistant_id',
        'source_id',
        'kind',
        'chunk_index',
        'priority',
        'content',
        'image_path',
        'image_caption',
        'tokens_estimate',
        'embedding_json',
    ];

    protected $casts = [
        'embedding_json' => 'array',
    ];
}

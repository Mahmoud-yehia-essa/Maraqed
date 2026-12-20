<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiChatLog extends Model
{
    protected $table = 'ai_chat_logs';

    protected $fillable = [
        'source',
        'session_id',
        'user_identifier',
        'question',
        'answer',
        'engine_used',
        'tools_called',
        'cards_count',
        'found_data',
        'latency_ms',
    ];

    protected $casts = [
        'tools_called' => 'array',
        'cards_count' => 'integer',
        'found_data' => 'boolean',
        'latency_ms' => 'integer',
    ];
}

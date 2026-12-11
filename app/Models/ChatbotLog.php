<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotLog extends Model
{
    protected $fillable = [
        'session_id',
        'user_message_masked',
        'bot_reply',
        'is_matched',
        'matched_knowledge_ids',
        'is_helpful',
    ];

    protected $casts = [
        'is_matched' => 'boolean',
        'matched_knowledge_ids' => 'array',
        'is_helpful' => 'boolean',
    ];
}
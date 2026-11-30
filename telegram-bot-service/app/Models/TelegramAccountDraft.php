<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramAccountDraft extends Model
{
    protected $fillable = [
        'external_id',
        'telegram_user_id',
        'chat_id',
        'status',
        'step',
        'data',
        'images',
        'processed_message_ids',
        'last_update_id',
        'channel_media_offset',
        'channel_text_sent',
        'product_id',
        'product_url',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'images' => 'array',
            'processed_message_ids' => 'array',
            'channel_text_sent' => 'boolean',
        ];
    }
}

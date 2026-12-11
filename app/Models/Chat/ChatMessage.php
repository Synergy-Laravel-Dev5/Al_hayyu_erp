<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected $table = 'chat_messages';

    protected $fillable = [
        'conversation_id',
        'reply_to_id',
        'sender_type', // 'user', 'company', 'client', 'bot'
        'sender_id',
        'sender_name',
        'message_type', // 'text', 'image', 'file', 'audio'
        'message',
        'attachment_path',
        'attachment_name',
        'attachment_size',
        'is_read',
        'read_at',
        'is_deleted',
        'deleted_by_type',
        'deleted_by_id',
        'is_broadcast',
    ];

    protected $casts = [
        'is_read'         => 'boolean',
        'read_at'         => 'datetime',
        'is_deleted'      => 'boolean',
        'is_broadcast'    => 'boolean',
        'attachment_size' => 'integer',
    ];

    protected $appends = [
        'attachment_url',
        'human_time',
    ];

    public function conversation()
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function replyTo()
    {
        return $this->belongsTo(ChatMessage::class, 'reply_to_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        if (empty($this->attachment_path) || $this->is_deleted) {
            return null;
        }

        if (str_starts_with($this->attachment_path, 'http://') || str_starts_with($this->attachment_path, 'https://')) {
            return $this->attachment_path;
        }

        return asset($this->attachment_path);
    }

    public function getHumanTimeAttribute(): string
    {
        if (!$this->created_at) {
            return '';
        }
        return $this->created_at->timezone(config('app.timezone', 'Asia/Karachi'))->format('h:i A');
    }
}

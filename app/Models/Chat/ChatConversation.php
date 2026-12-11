<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ChatConversation extends Model
{
    use HasFactory;

    protected $table = 'chat_conversations';

    protected $fillable = [
        'uuid',
        'type', // 'direct', 'group', 'broadcast', 'bot'
        'title',
        'created_by_type',
        'created_by_id',
        'description',
        'last_message_id',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($conv) {
            if (empty($conv->uuid)) {
                $conv->uuid = (string) Str::uuid();
            }
        });
    }

    public function participants()
    {
        return $this->hasMany(ChatParticipant::class, 'conversation_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function lastMessage()
    {
        return $this->belongsTo(ChatMessage::class, 'last_message_id');
    }

    /**
     * Get the other participant in a direct 2-person chat.
     */
    public function getOtherParticipant($myType, $myId)
    {
        return $this->participants
            ->filter(function ($p) use ($myType, $myId) {
                return !($p->participant_type === $myType && (int)$p->participant_id === (int)$myId);
            })
            ->first();
    }
}

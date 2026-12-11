<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Company;
use App\Models\Client;
use App\Models\AppPanel\User as AppUser;

class ChatParticipant extends Model
{
    use HasFactory;

    protected $table = 'chat_participants';

    protected $fillable = [
        'conversation_id',
        'participant_type', // 'user', 'company', 'client', 'bot'
        'participant_id',
        'display_name',
        'avatar',
        'is_admin',
        'is_typing',
        'last_typing_at',
        'last_seen_at',
        'deleted_conversation',
        'cleared_at',
        'unread_count',
        'last_read_message_id',
        'last_read_at',
    ];

    protected $casts = [
        'is_admin'             => 'boolean',
        'is_typing'            => 'boolean',
        'last_typing_at'       => 'datetime',
        'last_seen_at'         => 'datetime',
        'deleted_conversation' => 'boolean',
        'cleared_at'           => 'datetime',
        'unread_count'         => 'integer',
        'last_read_at'         => 'datetime',
    ];

    public function conversation()
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    /**
     * Resolve the underlying model instance.
     */
    public function getEntityModel()
    {
        return match ($this->participant_type) {
            'user'    => User::find($this->participant_id),
            'company' => Company::find($this->participant_id),
            'client'  => Client::find($this->participant_id) ?? AppUser::find($this->participant_id),
            default   => null,
        };
    }
}

<?php

namespace App\Events;

use App\Models\Chat\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow; // <-- MUST BE ShouldBroadcastNow
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public $message;
    public $conversationUuid;

    public function __construct(ChatMessage $message, string $conversationUuid)
    {
        $this->message = $message;
        $this->conversationUuid = $conversationUuid;
    }

    public function broadcastOn(): array
    {
        // Reverb wire protocol matches private-chat.conversation.{uuid}
        return [
            new PrivateChannel('chat.conversation.' . $this->conversationUuid),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id'              => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
                'reply_to_id'     => $this->message->reply_to_id,
                'sender_type'     => $this->message->sender_type,
                'sender_id'       => $this->message->sender_id,
                'sender_name'     => $this->message->sender_name,
                'message_type'    => $this->message->message_type,
                'message'         => $this->message->message,
                'attachment_url'  => $this->message->attachment_url,
                'attachment_name' => $this->message->attachment_name,
                'attachment_size' => $this->message->attachment_size,
                'is_read'         => (bool) $this->message->is_read,
                'time'            => $this->message->human_time ?? now()->format('h:i A'),
                'created_at'      => $this->message->created_at ? $this->message->created_at->toIso8601String() : now()->toIso8601String(),
            ],
        ];
    }
}

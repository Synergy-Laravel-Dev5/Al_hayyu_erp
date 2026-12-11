<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Chat\ChatConversation;

Broadcast::channel('chat.conversation.{uuid}', function ($user, $uuid) {
    if (!$user) {
        return false;
    }

    $conversation = ChatConversation::where('uuid', $uuid)->first();
    if (!$conversation) {
        return false;
    }

    return $conversation->participants()
        ->where('participant_id', $user->id)
        ->exists();
}, ['guards' => ['app_user', 'web']]);

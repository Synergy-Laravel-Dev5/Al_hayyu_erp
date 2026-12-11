<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Chat\ChatAuthService;
use App\Services\Chat\ChatContactService;
use App\Services\Chat\ChatService;

class ChatApiController extends Controller
{
    /**
     * Helper to get authenticated actor from API token or request.
     */
    protected function getApiActor(Request $request): ?array
    {
        // 1. Resolve user from Sanctum or the specific guard
        $user = $request->user('sanctum')
            ?? $request->user()
            ?? \Illuminate\Support\Facades\Auth::guard('app_user')->user();

        if (!$user) {
            return null;
        }

        // 2. Identify if this is a Client / App User
        if ($user instanceof \App\Models\AppPanel\User || $user instanceof \App\Models\Client || ($user->user_type ?? '') === 'client') {
            $compId = ChatAuthService::resolveCompanyIdForClient($user->id, 'app_user') ?? ($user->hgo_id ?? null);

            return [
                'type'       => 'client',
                'id'         => (int) $user->id,
                'name'       => $user->name,
                'company_id' => $compId,
                'email'      => $user->email,
                'avatar'     => $user->profile_picture ? asset($user->profile_picture) : null,
                'role_label' => 'Client',
            ];
        }

        // 3. Fallback to general ChatAuthService actor resolution
        return ChatAuthService::getCurrentActor($request);
    }

    /**
     * Get current user chat profile.
     */
    public function me(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'success'      => true,
            'actor'        => $actor,
            'unread_total' => ChatService::getUnreadCount($actor),
        ]);
    }

    /**
     * Get eligible contacts list for mobile app.
     */
    public function contacts(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $search = $request->query('search');
        $contacts = ChatContactService::getEligibleContacts($actor, $search);

        return response()->json([
            'success'  => true,
            'actor'    => $actor,
            'contacts' => $contacts,
        ]);
    }

    /**
     * Get eligible members for Group or Broadcast creation.
     */
    public function groupMembers(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $search = $request->query('search');
        $members = ChatContactService::getEligibleMembersForGroup($actor, $search);

        return response()->json([
            'success' => true,
            'actor'   => $actor,
            'members' => $members,
        ]);
    }

    /**
     * Get active conversations for mobile app.
     */
    public function conversations(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $conversations = ChatService::getConversations($actor);

        return response()->json([
            'success'       => true,
            'conversations' => $conversations,
            'unread_total'  => ChatService::getUnreadCount($actor),
        ]);
    }

    /**
     * Start conversation with a participant.
     */
    public function start(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'target_type' => 'required|in:user,company,client,bot',
            'target_id'   => 'required',
        ]);

        $targetType = $request->input('target_type');
        $targetId   = (int) $request->input('target_id');

        $target = ChatAuthService::getActorByTypeAndId($targetType, $targetId);
        if (!$target && $targetType !== 'bot') {
            return response()->json([
                'success' => false,
                'message' => 'Target contact could not be found.'
            ], 404);
        }

        if ($targetType === 'bot') {
            $target = [
                'type'       => 'bot',
                'id'         => 0,
                'name'       => 'Al-Afuw AI Assistant',
                'company_id' => null,
            ];
        }

        try {
            $conversation = ChatService::getOrCreateConversation($actor, $target);

            return response()->json([
                'success'         => true,
                'conversation_id' => $conversation->id,
                'uuid'            => $conversation->uuid,
                'target'          => $target,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * Create Group (Rule 7 for User, Rule 8 for Company).
     */
    public function createGroup(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'title'   => 'required|string|max:100',
            'members' => 'required|array|min:1',
        ]);

        try {
            $conv = ChatService::createGroup(
                $actor,
                $request->input('title'),
                $request->input('members'),
                $request->input('description')
            );

            return response()->json([
                'success'         => true,
                'conversation_id' => $conv->id,
                'title'           => $conv->title,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Create Broadcast List (Rule 9 for User, Rule 10 for Company).
     */
    public function createBroadcast(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'title'      => 'required|string|max:100',
            'recipients' => 'required|array|min:1',
        ]);

        try {
            $conv = ChatService::createBroadcast(
                $actor,
                $request->input('title'),
                $request->input('recipients')
            );

            return response()->json([
                'success'         => true,
                'conversation_id' => $conv->id,
                'title'           => $conv->title,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Get message thread (with differential sync after_id).
     */
    public function messages($id, Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $afterId = $request->query('after_id') ? (int) $request->query('after_id') : null;

        try {
            $data = ChatService::getMessages((int)$id, $actor, $afterId);

            ChatService::markAsRead((int)$id, $actor);

            return response()->json([
                'success'      => true,
                'count'        => count($data['messages']),
                'messages'     => $data['messages'],
                'typing_users' => $data['typing_users'],
                'other_online' => $data['other_online'],
                'other_status' => $data['other_status'],
                'unread_total' => ChatService::getUnreadCount($actor),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * Send message (with Reply & File upload support).
     */
    public function send(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'conversation_id' => 'required|integer',
            'message'         => 'nullable|string|max:5000',
            'reply_to_id'     => 'nullable|integer',
            'file'            => 'nullable|file|max:20480',
        ]);

        $conversationId = (int) $request->input('conversation_id');
        $messageText    = $request->input('message');
        $replyToId      = $request->input('reply_to_id') ? (int) $request->input('reply_to_id') : null;
        $file           = $request->file('file');

        try {
            $msg = ChatService::sendMessage($conversationId, $actor, $messageText, $file, $replyToId);

            $replyData = null;
            if ($msg->replyTo) {
                $replyData = [
                    'id'          => $msg->replyTo->id,
                    'sender_name' => $msg->replyTo->sender_name,
                    'text'        => \Illuminate\Support\Str::limit($msg->replyTo->message, 60),
                ];
            }

            return response()->json([
                'success' => true,
                'message' => [
                    'id'              => $msg->id,
                    'conversation_id' => $msg->conversation_id,
                    'reply_to_id'     => $msg->reply_to_id,
                    'reply_to'        => $replyData,
                    'sender_type'     => $msg->sender_type,
                    'sender_id'       => $msg->sender_id,
                    'sender_name'     => $msg->sender_name,
                    'is_mine'         => true,
                    'message_type'    => $msg->message_type,
                    'message'         => $msg->message,
                    'is_deleted'      => false,
                    'is_broadcast'    => (bool) $msg->is_broadcast,
                    'attachment_url'  => $msg->attachment_url,
                    'attachment_name' => $msg->attachment_name,
                    'attachment_size' => $msg->attachment_size,
                    'is_read'         => false,
                    'time'            => $msg->human_time,
                    'created_at'      => $msg->created_at ? $msg->created_at->toIso8601String() : null,
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Typing status ping.
     */
    public function typing(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false], 401);
        }

        $convId = (int) $request->input('conversation_id');
        $isTyping = (bool) $request->input('is_typing');

        if ($convId) {
            ChatService::setTyping($convId, $actor, $isTyping);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Delete an individual message.
     */
    public function deleteMessage(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false], 401);
        }

        $id = (int) $request->input('message_id');
        try {
            $msg = ChatService::deleteMessage($id, $actor);
            return response()->json([
                'success' => true,
                'message_id' => $msg->id,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Delete entire conversation.
     */
    public function deleteConversation(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false], 401);
        }

        $id = (int) $request->input('conversation_id');
        try {
            ChatService::deleteConversation($id, $actor);
            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Mark conversation as read.
     */
    public function read(Request $request)
    {
        $actor = $this->getApiActor($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $convId = (int) $request->input('conversation_id');
        if (!$convId) {
            return response()->json(['success' => false, 'message' => 'conversation_id required'], 422);
        }

        try {
            ChatService::markAsRead($convId, $actor);
            return response()->json([
                'success'      => true,
                'unread_total' => ChatService::getUnreadCount($actor),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Get unread badge count for mobile notification.
     */
    public function unreadCount(Request $request)
    {
        $actor = $this->getApiActor($request);
        $count = $actor ? ChatService::getUnreadCount($actor) : 0;

        return response()->json([
            'success' => true,
            'count'   => $count,
        ]);
    }
}

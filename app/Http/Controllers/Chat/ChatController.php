<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Chat\ChatAuthService;
use App\Services\Chat\ChatContactService;
use App\Services\Chat\ChatService;
use App\Services\Chat\ChatPermissionService;

class ChatController extends Controller
{
    /**
     * Show the main standalone chat application page.
     */
    public function index()
    {
        $actor = ChatAuthService::getCurrentActor();

        if (!$actor) {
            if (request()->is('account*')) {
                return redirect()->route('account.login');
            } elseif (request()->is('app*')) {
                return redirect()->route('app.login');
            }
            return redirect()->route('login')->with('error', 'Please log in to access the Chat System.');
        }

        $conversations = ChatService::getConversations($actor);
        $contacts      = ChatContactService::getEligibleContacts($actor);
        $groupMembers  = ChatContactService::getEligibleMembersForGroup($actor);
        $unreadTotal   = ChatService::getUnreadCount($actor);

        return view('chat.index', compact('actor', 'conversations', 'contacts', 'groupMembers', 'unreadTotal'));
    }

    /**
     * Get eligible contacts list (JSON).
     */
    public function contacts(Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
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
     * Get eligible members for Group or Broadcast creation (JSON).
     */
    public function groupMembers(Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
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
     * Get user active conversations (JSON).
     */
    public function conversations()
    {
        $actor = ChatAuthService::getCurrentActor();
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
     * Start or open a direct conversation.
     */
    public function start(Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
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
        $actor = ChatAuthService::getCurrentActor();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'title'   => 'required|string|max:100',
            'members' => 'required|array|min:1',
        ]);

        $title = $request->input('title');
        $members = $request->input('members');
        $desc = $request->input('description');

        try {
            $conv = ChatService::createGroup($actor, $title, $members, $desc);

            return response()->json([
                'success'         => true,
                'conversation_id' => $conv->id,
                'title'           => $conv->title,
                'message'         => 'Group created successfully!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Create Broadcast List (Rule 9 for User, Rule 10 for Company).
     */
    public function createBroadcast(Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'title'      => 'required|string|max:100',
            'recipients' => 'required|array|min:1',
        ]);

        $title = $request->input('title');
        $recipients = $request->input('recipients');

        try {
            $conv = ChatService::createBroadcast($actor, $title, $recipients);

            return response()->json([
                'success'         => true,
                'conversation_id' => $conv->id,
                'title'           => $conv->title,
                'message'         => 'Broadcast list created successfully!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get messages in a conversation.
     */
    public function messages(int $id, Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $afterId = $request->query('after_id') ? (int) $request->query('after_id') : null;

        try {
            $data = ChatService::getMessages($id, $actor, $afterId);

            // Always mark as read when fetching messages
            ChatService::markAsRead($id, $actor);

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
     * Send a message (with Reply & File support).
     */
    public function send(Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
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
                    'is_read'         => (bool) $msg->is_read,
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
     * Ping typing indicator status.
     */
    public function typing(Request $request)
    {
        $actor = ChatAuthService::getCurrentActor();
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
    public function deleteMessage(int $id)
    {
        $actor = ChatAuthService::getCurrentActor();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        try {
            $msg = ChatService::deleteMessage($id, $actor);
            return response()->json([
                'success' => true,
                'message_id' => $msg->id,
                'deleted_text' => '🚫 This message was deleted'
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Delete entire conversation for current actor.
     */
    public function deleteConversation(int $id)
    {
        $actor = ChatAuthService::getCurrentActor();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        try {
            ChatService::deleteConversation($id, $actor);
            return response()->json([
                'success'      => true,
                'unread_total' => ChatService::getUnreadCount($actor)
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Mark a conversation as read.
     */
    public function read(int $id)
    {
        $actor = ChatAuthService::getCurrentActor();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        try {
            ChatService::markAsRead($id, $actor);
            return response()->json([
                'success'      => true,
                'unread_total' => ChatService::getUnreadCount($actor),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Get unread badge count for header.
     */
    public function unreadCount()
    {
        $actor = ChatAuthService::getCurrentActor();
        $count = $actor ? ChatService::getUnreadCount($actor) : 0;

        return response()->json([
            'success' => true,
            'count'   => $count,
        ]);
    }
}

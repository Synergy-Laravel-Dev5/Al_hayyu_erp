<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatParticipant;
use App\Models\Chat\ChatMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatService
{
    /**
     * Update actor's online presence (heartbeat).
     */
    public static function updatePresence(array $actor): void
    {
        try {
            $actorType = strtolower($actor['type']);
            $actorId   = (int) $actor['id'];

            ChatParticipant::where('participant_type', $actorType)
                ->where('participant_id', $actorId)
                ->update(['last_seen_at' => now()]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Set participant typing status.
     */
    public static function setTyping(int $conversationId, array $actor, bool $isTyping): void
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        ChatParticipant::where('conversation_id', $conversationId)
            ->where('participant_type', $actorType)
            ->where('participant_id', $actorId)
            ->update([
                'is_typing'      => $isTyping,
                'last_typing_at' => $isTyping ? now() : null,
                'last_seen_at'   => now(),
            ]);
    }

    /**
     * Get or create a direct conversation between $actor and $target.
     */
    public static function getOrCreateConversation(array $actor, array $target): ChatConversation
    {
        $perm = ChatPermissionService::canChat($actor, $target);
        if (!$perm['allowed']) {
            throw new \Exception($perm['reason'] ?? 'Unauthorized chat initiation.');
        }

        $actorType  = strtolower($actor['type']);
        $actorId    = (int) $actor['id'];
        $targetType = strtolower($target['type']);
        $targetId   = (int) $target['id'];

        $existing = ChatConversation::where('type', $targetType === 'bot' ? 'bot' : 'direct')
            ->whereHas('participants', function ($q) use ($actorType, $actorId) {
                $q->where('participant_type', $actorType)->where('participant_id', $actorId);
            })
            ->whereHas('participants', function ($q) use ($targetType, $targetId) {
                $q->where('participant_type', $targetType)->where('participant_id', $targetId);
            })
            ->with(['participants', 'lastMessage'])
            ->first();

        if ($existing) {
            ChatParticipant::where('conversation_id', $existing->id)
                ->where('participant_type', $actorType)
                ->where('participant_id', $actorId)
                ->update(['deleted_conversation' => false]);

            return $existing;
        }

        return DB::transaction(function () use ($actor, $target, $actorType, $actorId, $targetType, $targetId) {
            $isBot = ($targetType === 'bot');

            $conv = ChatConversation::create([
                'uuid'  => (string) Str::uuid(),
                'type'  => $isBot ? 'bot' : 'direct',
                'title' => $target['name'] ?? null,
            ]);

            ChatParticipant::create([
                'conversation_id'  => $conv->id,
                'participant_type' => $actorType,
                'participant_id'   => $actorId,
                'display_name'     => $actor['name'] ?? 'User',
                'avatar'           => $actor['avatar'] ?? null,
                'unread_count'     => 0,
                'last_seen_at'     => now(),
            ]);

            ChatParticipant::create([
                'conversation_id'  => $conv->id,
                'participant_type' => $targetType,
                'participant_id'   => $targetId,
                'display_name'     => $target['name'] ?? 'Recipient',
                'avatar'           => $target['avatar'] ?? null,
                'unread_count'     => 0,
            ]);

            if ($isBot) {
                $welcome = ChatMessage::create([
                    'conversation_id' => $conv->id,
                    'sender_type'     => 'bot',
                    'sender_id'       => 0,
                    'sender_name'     => 'Al-Afuw AI Assistant',
                    'message_type'    => 'text',
                    'message'         => "Hello {$actor['name']}! 👋 I'm your Al-Afuw Munazzam assistant. How can I help you today?",
                    'is_read'         => true,
                ]);

                $conv->update([
                    'last_message_id' => $welcome->id,
                    'last_message_at' => now(),
                ]);
            }

            return $conv->load('participants');
        });
    }

    /**
     * Create a Group Conversation.
     */
    public static function createGroup(array $creator, string $title, array $memberTargets, ?string $description = null): ChatConversation
    {
        $perm = ChatPermissionService::canCreateGroup($creator, $memberTargets);
        if (!$perm['allowed']) {
            throw new \Exception($perm['reason']);
        }

        $creatorType = strtolower($creator['type']);
        $creatorId   = (int) $creator['id'];

        return DB::transaction(function () use ($creator, $creatorType, $creatorId, $title, $memberTargets, $description) {
            $conv = ChatConversation::create([
                'uuid'            => (string) Str::uuid(),
                'type'            => 'group',
                'title'           => trim($title),
                'created_by_type' => $creatorType,
                'created_by_id'   => $creatorId,
                'description'     => $description,
            ]);

            ChatParticipant::create([
                'conversation_id'  => $conv->id,
                'participant_type' => $creatorType,
                'participant_id'   => $creatorId,
                'display_name'     => $creator['name'] ?? 'User',
                'avatar'           => $creator['avatar'] ?? null,
                'is_admin'         => true,
                'unread_count'     => 0,
                'last_seen_at'     => now(),
            ]);

            foreach ($memberTargets as $target) {
                ChatParticipant::create([
                    'conversation_id'  => $conv->id,
                    'participant_type' => strtolower($target['type']),
                    'participant_id'   => (int) $target['id'],
                    'display_name'     => $target['name'] ?? 'Member',
                    'avatar'           => $target['avatar'] ?? null,
                    'is_admin'         => false,
                    'unread_count'     => 0,
                ]);
            }

            $msg = ChatMessage::create([
                'conversation_id' => $conv->id,
                'sender_type'     => $creatorType,
                'sender_id'       => $creatorId,
                'sender_name'     => $creator['name'] ?? 'Admin',
                'message_type'    => 'text',
                'message'         => "📢 Group \"{$title}\" was created by {$creator['name']}.",
                'is_read'         => true,
            ]);

            $conv->update([
                'last_message_id' => $msg->id,
                'last_message_at' => now(),
            ]);
            broadcast(new \App\Events\MessageSent($msg, $conv->uuid));
            return $conv->load('participants');
        });
    }

    /**
     * Create a Broadcast List.
     */
    public static function createBroadcast(array $creator, string $title, array $recipientTargets): ChatConversation
    {
        $perm = ChatPermissionService::canCreateBroadcast($creator, $recipientTargets);
        if (!$perm['allowed']) {
            throw new \Exception($perm['reason']);
        }

        $creatorType = strtolower($creator['type']);
        $creatorId   = (int) $creator['id'];

        return DB::transaction(function () use ($creator, $creatorType, $creatorId, $title, $recipientTargets) {
            $conv = ChatConversation::create([
                'uuid'            => (string) Str::uuid(),
                'type'            => 'broadcast',
                'title'           => trim($title),
                'created_by_type' => $creatorType,
                'created_by_id'   => $creatorId,
            ]);

            // Add Creator as Broadcast Admin
            ChatParticipant::create([
                'conversation_id'  => $conv->id,
                'participant_type' => $creatorType,
                'participant_id'   => $creatorId,
                'display_name'     => $creator['name'] ?? 'User',
                'avatar'           => $creator['avatar'] ?? null,
                'is_admin'         => true,
                'unread_count'     => 0,
                'last_seen_at'     => now(),
            ]);

            // Add Recipients to broadcast list
            foreach ($recipientTargets as $target) {
                ChatParticipant::create([
                    'conversation_id'      => $conv->id,
                    'participant_type'     => strtolower($target['type']),
                    'participant_id'       => (int) $target['id'],
                    'display_name'         => $target['name'] ?? 'Recipient',
                    'avatar'               => $target['avatar'] ?? null,
                    'is_admin'             => false,
                    'unread_count'         => 0,
                    'deleted_conversation' => true, // Marked hidden for recipients
                ]);
            }

            return $conv->load('participants');
        });
    }

    /**
     * Get all conversations for current actor.
     */
    public static function getConversations(array $actor): array
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        self::updatePresence($actor);

        $convs = ChatConversation::whereHas('participants', function ($q) use ($actorType, $actorId) {
            $q->where('participant_type', $actorType)
                ->where('participant_id', $actorId)
                ->where('deleted_conversation', false);
        })
            // 1. Broadcasts are only visible to the creator
            ->where(function ($query) use ($actorType, $actorId) {
                $query->where('type', '!=', 'broadcast')
                    ->orWhere(function ($sub) use ($actorType, $actorId) {
                        $sub->where('type', 'broadcast')
                            ->where('created_by_type', $actorType)
                            ->where('created_by_id', $actorId);
                    });
            })
            // 2. Hide direct conversations where ALL messages are broadcasts sent by this sender
            ->where(function ($query) use ($actorType, $actorId) {
                $query->where('type', '!=', 'direct')
                    ->orWhereHas('messages', function ($m) use ($actorType, $actorId) {
                        $m->where('is_broadcast', false)
                            ->orWhere(function ($sub) use ($actorType, $actorId) {
                                $sub->where('is_broadcast', true)
                                    ->where(function ($inner) use ($actorType, $actorId) {
                                        $inner->where('sender_type', '!=', $actorType)
                                            ->orWhere('sender_id', '!=', $actorId);
                                    });
                            });
                    });
            })
            ->with(['participants', 'lastMessage'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at')
            ->get();

        return $convs->map(function ($c) use ($actorType, $actorId) {
            $myPart = $c->participants->first(function ($p) use ($actorType, $actorId) {
                return $p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId;
            });

            $isGroup     = ($c->type === 'group');
            $isBroadcast = ($c->type === 'broadcast');

            $otherOnline = false;
            $typingText  = null;
            $otherAvatar = null;
            $otherType   = 'user';
            $otherId     = 0;

            if ($isGroup) {
                $displayName = $c->title ?? 'Group Chat';
                $badge = 'GROUP';
                $badgeClass = 'bg-info text-white';

                $typers = $c->participants->filter(function ($p) use ($actorType, $actorId) {
                    return !($p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId)
                        && $p->is_typing
                        && $p->last_typing_at
                        && $p->last_typing_at->gt(now()->subSeconds(4));
                });
                if ($typers->isNotEmpty()) {
                    $typingText = $typers->first()->display_name . ' is typing...';
                }
            } elseif ($isBroadcast) {
                $displayName = '📢 ' . ($c->title ?? 'Broadcast List');
                $badge = 'BROADCAST';
                $badgeClass = 'bg-warning text-dark';
            } else {
                $otherPart = $c->participants->first(function ($p) use ($actorType, $actorId) {
                    return !($p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId);
                });

                $displayName = $otherPart ? $otherPart->display_name : ($c->title ?? 'Chat');
                $otherType   = $otherPart ? $otherPart->participant_type : 'user';
                $otherId     = $otherPart ? $otherPart->participant_id : 0;
                $otherAvatar = $otherPart ? $otherPart->avatar : null;

                $badge = match ($otherType) {
                    'company' => 'COMPANY',
                    'client'  => 'CLIENT',
                    'bot'     => 'AI BOT',
                    default   => 'USER',
                };
                $badgeClass = match ($otherType) {
                    'company' => 'bg-success',
                    'client'  => 'bg-warning text-dark',
                    'bot'     => 'bg-purple',
                    default   => 'bg-primary',
                };

                if ($otherPart) {
                    if ($otherType === 'bot') {
                        $otherOnline = true;
                    } elseif ($otherPart->last_seen_at && $otherPart->last_seen_at->gt(now()->subSeconds(45))) {
                        $otherOnline = true;
                    }

                    if ($otherPart->is_typing && $otherPart->last_typing_at && $otherPart->last_typing_at->gt(now()->subSeconds(4))) {
                        $typingText = 'Typing...';
                    }
                }
            }

            // FIX 2: For conversation list preview, if it's direct chat and the last message
            // is a broadcast sent by the current actor, show the previous regular message instead.
            $lastMsg = $c->lastMessage;
            if ($c->type === 'direct' && $lastMsg && $lastMsg->is_broadcast && $lastMsg->sender_type === $actorType && (int)$lastMsg->sender_id === (int)$actorId) {
                $lastMsg = ChatMessage::where('conversation_id', $c->id)
                    ->where(function ($q) use ($actorType, $actorId) {
                        $q->where('is_broadcast', false)
                            ->orWhere(function ($sub) use ($actorType, $actorId) {
                                $sub->where('is_broadcast', true)
                                    ->where(function ($inner) use ($actorType, $actorId) {
                                        $inner->where('sender_type', '!=', $actorType)
                                            ->orWhere('sender_id', '!=', $actorId);
                                    });
                            });
                    })
                    ->latest('id')
                    ->first();
            }

            $preview  = 'No messages yet';
            $lastTime = '';

            if ($lastMsg) {
                if ($lastMsg->is_deleted) {
                    $preview = '🚫 Message deleted';
                } elseif ($lastMsg->message_type === 'image') {
                    $preview = '📷 Image';
                } elseif ($lastMsg->message_type === 'file') {
                    $preview = '📎 ' . ($lastMsg->attachment_name ?: 'Attachment');
                } else {
                    $preview = Str::limit($lastMsg->message, 45);
                }
                $tz = config('app.timezone', 'Asia/Karachi');
                $msgDate = $lastMsg->created_at ? $lastMsg->created_at->timezone($tz) : null;
                if ($msgDate) {
                    if ($msgDate->isToday()) {
                        $lastTime = $msgDate->format('h:i A');
                    } elseif ($msgDate->isYesterday()) {
                        $lastTime = 'Yesterday';
                    } else {
                        $lastTime = $msgDate->format('d M');
                    }
                }
            }

            return [
                'id'            => $c->id,
                'uuid'          => $c->uuid,
                'type'          => $c->type,
                'name'          => $displayName,
                'other_type'    => $otherType,
                'other_id'      => $otherId,
                'avatar'        => $otherAvatar,
                'badge'         => $badge,
                'badge_class'   => $badgeClass,
                'is_online'     => $otherOnline,
                'is_group'      => $isGroup,
                'is_broadcast'  => $isBroadcast,
                'typing_text'   => $typingText,
                'unread_count'  => $myPart ? (int)$myPart->unread_count : 0,
                'last_message'  => $preview,
                'last_time'     => $lastTime,
                'last_at'       => $lastMsg && $lastMsg->created_at ? $lastMsg->created_at->toIso8601String() : ($c->last_message_at ? $c->last_message_at->toIso8601String() : null),
            ];
        })->toArray();
    }

    /**
     * Get messages in conversation with reply quotes and real-time metadata.
     */
    public static function getMessages(int $conversationId, array $actor, ?int $afterId = null, int $limit = 100): array
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        self::updatePresence($actor);

        $conv = ChatConversation::with('participants')->findOrFail($conversationId);

        // Verify participation
        $myPart = $conv->participants->first(function ($p) use ($actorType, $actorId) {
            return $p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId;
        });

        // Block recipients from accessing the broadcast conversation directly
        if ($conv->type === 'broadcast' && !($conv->created_by_type === $actorType && (int)$conv->created_by_id === $actorId)) {
            throw new \Exception('Unauthorized access to this broadcast thread.');
        }

        if (!$myPart) {
            throw new \Exception('Unauthorized access to this conversation.');
        }

        if ($myPart->deleted_conversation) {
            $myPart->update(['deleted_conversation' => false]);
        }

        $query = ChatMessage::where('conversation_id', $conversationId)->with('replyTo');

        // FIX 3: In direct 1-to-1 conversations, if the current actor was the sender of a broadcast,
        // hide that broadcast message from the sender's 1-to-1 view (it is only kept in their broadcast room).
        if ($conv->type === 'direct') {
            $query->where(function ($q) use ($actorType, $actorId) {
                $q->where('is_broadcast', false)
                    ->orWhere(function ($sub) use ($actorType, $actorId) {
                        // Recipient can see it, but sender does not see it here
                        $sub->where('is_broadcast', true)
                            ->where(function ($inner) use ($actorType, $actorId) {
                                $inner->where('sender_type', '!=', $actorType)
                                    ->orWhere('sender_id', '!=', $actorId);
                            });
                    });
            });
        }

        // If user cleared conversation, only show messages after cleared_at
        if ($myPart->cleared_at) {
            $query->where('created_at', '>=', $myPart->cleared_at);
        }

        if ($afterId && $afterId > 0) {
            $query->where('id', '>', $afterId)->orderBy('id', 'asc');
        } else {
            $query->orderBy('id', 'asc')->take($limit);
        }

        $messages = $query->get();

        $formattedMessages = $messages->map(function ($m) use ($actorType, $actorId) {
            $isMine = ($m->sender_type === $actorType && (int)$m->sender_id === (int)$actorId);

            $replyData = null;
            if ($m->replyTo) {
                $quotedText = $m->replyTo->is_deleted ? '🚫 This message was deleted' : ($m->replyTo->message_type === 'image' ? '📷 Image' : ($m->replyTo->message_type === 'file' ? '📎 ' . $m->replyTo->attachment_name : Str::limit($m->replyTo->message, 60)));
                $replyData = [
                    'id'          => $m->replyTo->id,
                    'sender_name' => $m->replyTo->sender_name,
                    'text'        => $quotedText,
                ];
            }

            return [
                'id'              => $m->id,
                'conversation_id' => $m->conversation_id,
                'reply_to_id'     => $m->reply_to_id,
                'reply_to'        => $replyData,
                'sender_type'     => $m->sender_type,
                'sender_id'       => $m->sender_id,
                'sender_name'     => $m->sender_name,
                'is_mine'         => $isMine,
                'message_type'    => $m->message_type,
                'message'         => $m->is_deleted ? '🚫 This message was deleted' : $m->message,
                'is_deleted'      => (bool) $m->is_deleted,
                'is_broadcast'    => (bool) $m->is_broadcast,
                'attachment_url'  => $m->is_deleted ? null : $m->attachment_url,
                'attachment_name' => $m->attachment_name,
                'attachment_size' => $m->attachment_size,
                'is_read'         => (bool) $m->is_read,
                'time'            => $m->created_at ? $m->created_at->timezone(config('app.timezone', 'Asia/Karachi'))->format('h:i A') : '',
                'date'            => $m->created_at ? $m->created_at->timezone(config('app.timezone', 'Asia/Karachi'))->format('d M Y') : '',
                'created_at'      => $m->created_at ? $m->created_at->toIso8601String() : null,
            ];
        })->toArray();

        // Check who is typing
        $typers = $conv->participants->filter(function ($p) use ($actorType, $actorId) {
            return !($p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId)
                && $p->is_typing
                && $p->last_typing_at
                && $p->last_typing_at->gt(now()->subSeconds(4));
        })->pluck('display_name')->values()->toArray();

        // Check other participant online status
        $otherOnline = false;
        $otherStatus = 'Offline';
        if ($conv->type === 'direct') {
            $other = $conv->participants->first(function ($p) use ($actorType, $actorId) {
                return !($p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId);
            });
            if ($other) {
                if ($other->participant_type === 'bot') {
                    $otherOnline = true;
                    $otherStatus = 'Active Automated Bot';
                } elseif ($other->last_seen_at && $other->last_seen_at->gt(now()->subSeconds(45))) {
                    $otherOnline = true;
                    $otherStatus = 'Online';
                } elseif ($other->last_seen_at) {
                    $otherStatus = 'Last seen ' . $other->last_seen_at->diffForHumans();
                }
            }
        } elseif ($conv->type === 'group') {
            $otherStatus = $conv->participants->count() . ' members';
        } elseif ($conv->type === 'broadcast') {
            $otherStatus = 'Broadcast list (' . ($conv->participants->count() - 1) . ' recipients)';
        }

        return [
            'messages'     => $formattedMessages,
            'typing_users' => $typers,
            'other_online' => $otherOnline,
            'other_status' => $otherStatus,
        ];
    }

    /**
     * Send a new message in a conversation.
     */
    public static function sendMessage(int $conversationId, array $actor, ?string $messageText, $file = null, ?int $replyToId = null): ChatMessage
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        self::updatePresence($actor);

        $conv = ChatConversation::with('participants')->findOrFail($conversationId);

        $myPart = $conv->participants->first(function ($p) use ($actorType, $actorId) {
            return $p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId;
        });

        if (!$myPart) {
            throw new \Exception('You are not a participant in this conversation.');
        }

        $myPart->update(['is_typing' => false]);

        $messageType = 'text';
        $attachmentPath = null;
        $attachmentName = null;
        $attachmentSize = null;

        if ($file && $file->isValid()) {
            $originalName = $file->getClientOriginalName();
            $extension    = strtolower($file->getClientOriginalExtension());
            $attachmentSize = $file->getSize();
            $attachmentName = $originalName;

            $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            if (in_array($extension, $imageExts)) {
                $messageType = 'image';
            } else {
                $messageType = 'file';
            }

            $fileName = time() . '_' . Str::random(10) . '.' . $extension;
            $uploadDir = public_path('uploads/chat');
            if (!file_exists($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $file->move($uploadDir, $fileName);
            $attachmentPath = 'uploads/chat/' . $fileName;
        }

        if (empty(trim($messageText ?? '')) && empty($attachmentPath)) {
            throw new \Exception('Message cannot be empty.');
        }

        // ----------------------------------------------------
        // BROADCAST HANDLING (Rules 9 & 10)
        // ----------------------------------------------------
        if ($conv->type === 'broadcast') {
            $broadcastMsg = ChatMessage::create([
                'conversation_id' => $conv->id,
                'reply_to_id'     => $replyToId,
                'sender_type'     => $actorType,
                'sender_id'       => $actorId,
                'sender_name'     => $actor['name'] ?? 'User',
                'message_type'    => $messageType,
                'message'         => trim($messageText ?? ''),
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'attachment_size' => $attachmentSize,
                'is_read'         => true,
                'is_broadcast'    => true,
            ]);

            $conv->update([
                'last_message_id' => $broadcastMsg->id,
                'last_message_at' => now(),
            ]);

            // Replicate message into each recipient's private 1-to-1 chat
            // Replicate message into each recipient's private 1-to-1 chat
            $recipients = $conv->participants->filter(function ($p) use ($actorType, $actorId) {
                return !($p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId);
            });

            foreach ($recipients as $recipient) {
                try {
                    $targetArray = [
                        'type' => $recipient->participant_type,
                        'id'   => $recipient->participant_id,
                        'name' => $recipient->display_name,
                    ];

                    // Check whether a direct conversation already existed and has real messages
                    $existingConv = ChatConversation::where('type', 'direct')
                        ->whereHas('participants', function ($q) use ($actorType, $actorId) {
                            $q->where('participant_type', $actorType)->where('participant_id', $actorId);
                        })
                        ->whereHas('participants', function ($q) use ($recipient) {
                            $q->where('participant_type', $recipient->participant_type)->where('participant_id', $recipient->participant_id);
                        })
                        ->first();

                    $hadPriorNormalMessages = false;
                    if ($existingConv) {
                        $hadPriorNormalMessages = ChatMessage::where('conversation_id', $existingConv->id)
                            ->where('is_broadcast', false)
                            ->exists();
                    }

                    $directConv = self::getOrCreateConversation($actor, $targetArray);

                    $individualMsg = ChatMessage::create([
                        'conversation_id' => $directConv->id,
                        'sender_type'     => $actorType,
                        'sender_id'       => $actorId,
                        'sender_name'     => $actor['name'] ?? 'User',
                        'message_type'    => $messageType,
                        'message'         => trim($messageText ?? ''),
                        'attachment_path' => $attachmentPath,
                        'attachment_name' => $attachmentName,
                        'attachment_size' => $attachmentSize,
                        'is_read'         => false,
                        'is_broadcast'    => true,
                    ]);

                    $directConv->update([
                        'last_message_id' => $individualMsg->id,
                        'last_message_at' => now(),
                    ]);

                    // Recipient: activate chat, increment unread count
                    ChatParticipant::where('conversation_id', $directConv->id)
                        ->where('participant_type', $recipient->participant_type)
                        ->where('participant_id', $recipient->participant_id)
                        ->update([
                            'deleted_conversation' => false,
                            'unread_count'         => DB::raw('unread_count + 1'),
                        ]);
                    broadcast(new \App\Events\MessageSent($individualMsg, $directConv->uuid))->toOthers();
                    // Sender: If there was no prior direct chat with normal messages,
                    // keep this direct conversation HIDDEN for the sender!
                    if (!$hadPriorNormalMessages) {
                        ChatParticipant::where('conversation_id', $directConv->id)
                            ->where('participant_type', $actorType)
                            ->where('participant_id', $actorId)
                            ->update([
                                'deleted_conversation' => true,
                            ]);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Broadcast delivery error: ' . $e->getMessage());
                }
            }

            return $broadcastMsg;
        }

        // ----------------------------------------------------
        // NORMAL DIRECT OR GROUP MESSAGE
        // ----------------------------------------------------
        $msg = ChatMessage::create([
            'conversation_id' => $conv->id,
            'reply_to_id'     => $replyToId,
            'sender_type'     => $actorType,
            'sender_id'       => $actorId,
            'sender_name'     => $actor['name'] ?? 'User',
            'message_type'    => $messageType,
            'message'         => trim($messageText ?? ''),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_size' => $attachmentSize,
            'is_read'         => false,
        ]);

        $conv->update([
            'last_message_id' => $msg->id,
            'last_message_at' => now(),
        ]);

        foreach ($conv->participants as $part) {
            if (!($part->participant_type === $actorType && (int)$part->participant_id === (int)$actorId)) {
                $part->increment('unread_count');
                if ($part->deleted_conversation) {
                    $part->update(['deleted_conversation' => false]);
                }
            }
        }

        // Check if other participant is Bot
        $otherPart = $conv->participants->first(function ($p) use ($actorType, $actorId) {
            return !($p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId);
        });

        if ($otherPart && $otherPart->participant_type === 'bot') {
            $botReply = ChatBotService::generateResponse($msg->message, $actor);
            $botMsg = ChatMessage::create([
                'conversation_id' => $conv->id,
                'reply_to_id'     => $msg->id,
                'sender_type'     => 'bot',
                'sender_id'       => 0,
                'sender_name'     => 'Al-Afuw AI Assistant',
                'message_type'    => 'text',
                'message'         => $botReply,
                'is_read'         => true,
            ]);

            $conv->update([
                'last_message_id' => $botMsg->id,
                'last_message_at' => now(),
            ]);
        }
        broadcast(new \App\Events\MessageSent($msg, $conv->uuid));
        return $msg->load('replyTo');
    }

    /**
     * Delete an individual message.
     */
    public static function deleteMessage(int $messageId, array $actor): ChatMessage
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        $msg = ChatMessage::with('conversation.participants')->findOrFail($messageId);

        $isSender = ($msg->sender_type === $actorType && (int)$msg->sender_id === (int)$actorId);
        $isAdmin = false;
        if ($msg->conversation) {
            $participant = $msg->conversation->participants->first(function ($p) use ($actorType, $actorId) {
                return $p->participant_type === $actorType && (int)$p->participant_id === (int)$actorId;
            });
            $isAdmin = $participant && $participant->is_admin;
        }

        if (!$isSender && !$isAdmin && $actorType !== 'user') {
            throw new \Exception('You do not have permission to delete this message.');
        }

        $msg->update([
            'is_deleted'      => true,
            'deleted_by_type' => $actorType,
            'deleted_by_id'   => $actorId,
            'message'         => '🚫 This message was deleted',
        ]);

        return $msg;
    }

    /**
     * Delete / Clear Conversation for the current actor.
     */
    public static function deleteConversation(int $conversationId, array $actor): void
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        ChatParticipant::where('conversation_id', $conversationId)
            ->where('participant_type', $actorType)
            ->where('participant_id', $actorId)
            ->update([
                'deleted_conversation' => true,
                'cleared_at'           => now(),
                'unread_count'         => 0,
            ]);
    }

    /**
     * Mark all messages in conversation as read for the current actor.
     */
    public static function markAsRead(int $conversationId, array $actor): void
    {
        $actorType = strtolower($actor['type']);
        $actorId   = (int) $actor['id'];

        ChatParticipant::where('conversation_id', $conversationId)
            ->where('participant_type', $actorType)
            ->where('participant_id', $actorId)
            ->update([
                'unread_count' => 0,
                'last_read_at' => now(),
            ]);

        ChatMessage::where('conversation_id', $conversationId)
            ->where(function ($q) use ($actorType, $actorId) {
                $q->where('sender_type', '!=', $actorType)
                    ->orWhere('sender_id', '!=', $actorId);
            })
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Get total unread count for current actor.
     */
    public static function getUnreadCount(?array $actor = null): int
    {
        $actor = $actor ?: ChatAuthService::getCurrentActor();
        if (!$actor) {
            return 0;
        }

        return (int) ChatParticipant::where('participant_type', strtolower($actor['type']))
            ->where('participant_id', (int) $actor['id'])
            ->where('deleted_conversation', false)
            ->sum('unread_count');
    }
}

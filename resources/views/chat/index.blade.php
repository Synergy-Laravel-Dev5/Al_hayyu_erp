<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Munazzam Chat & Chatbot System | Al-Afuw</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="shortcut icon" href="{{ asset('assets/images/logo/logo.png') }}">
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/MaterialDesign-Webfont/7.2.96/css/materialdesignicons.min.css">

    <style>
        :root {
            --chat-primary: #142132;
            --chat-accent: #4f46e5;
            --chat-accent-hover: #4338ca;
            --chat-bg: #f8fafc;
            --chat-bubble-out: #142132;
            --chat-bubble-in: #ffffff;
            --sidebar-width: 390px;
        }

        body, html {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--chat-bg);
        }

        .chat-app-wrapper {
            display: flex;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
        }

        /* ══ Sidebar ══ */
        .chat-sidebar {
            width: var(--sidebar-width);
            min-width: 340px;
            max-width: 440px;
            height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            z-index: 20;
        }

        .sidebar-header {
            background-color: var(--chat-primary);
            color: #ffffff;
            padding: 16px;
        }

        .actor-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .search-box-wrapper {
            padding: 10px 14px;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
        }

        .search-input-group {
            position: relative;
        }

        .search-input-group i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
        }

        .search-input-group input {
            padding-left: 36px;
            border-radius: 20px;
            background: #f1f5f9;
            border: 1px solid transparent;
            font-size: 13px;
        }

        .search-input-group input:focus {
            background: #ffffff;
            border-color: #cbd5e1;
            box-shadow: none;
        }

        /* ══ Sidebar Action Buttons (Group / Broadcast) ══ */
        .sidebar-quick-actions {
            display: flex;
            gap: 6px;
            padding: 8px 14px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .btn-quick-action {
            flex: 1;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            transition: all 0.15s ease;
        }

        .btn-quick-action:hover {
            background: #e2e8f0;
            color: var(--chat-primary);
        }

        /* ══ Nav Tabs in Sidebar ══ */
        .chat-nav-tabs {
            border-bottom: 1px solid #e2e8f0;
            padding: 0 14px;
            background: #ffffff;
        }

        .chat-nav-tabs .nav-link {
            border: none;
            color: #64748b;
            font-weight: 600;
            font-size: 13px;
            padding: 10px 8px;
            background: transparent;
        }

        .chat-nav-tabs .nav-link.active {
            color: var(--chat-accent);
            border-bottom: 2px solid var(--chat-accent);
        }

        .chat-list-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 6px 0;
        }

        .conversation-item {
            display: flex;
            align-items: center;
            padding: 11px 14px;
            cursor: pointer;
            transition: all 0.15s ease;
            border-left: 3px solid transparent;
            text-decoration: none;
            color: inherit;
            position: relative;
        }

        .conversation-item:hover {
            background-color: #f8fafc;
        }

        .conversation-item.active {
            background-color: #f1f5f9;
            border-left-color: var(--chat-accent);
        }

        .avatar-box {
            position: relative;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #475569;
            font-size: 16px;
            flex-shrink: 0;
            margin-right: 12px;
        }

        .avatar-box img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .avatar-box.bot-avatar {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            color: #ffffff;
        }

        .avatar-box.group-avatar {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
        }

        .avatar-box.broadcast-avatar {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #ffffff;
        }

        /* Online indicator dot */
        .online-dot {
            position: absolute;
            bottom: 1px;
            right: 1px;
            width: 11px;
            height: 11px;
            background-color: #10b981;
            border: 2px solid #ffffff;
            border-radius: 50%;
            display: none;
        }

        .online-dot.is-online {
            display: block;
        }

        .conv-info {
            flex: 1;
            min-width: 0;
        }

        .conv-name-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .conv-name {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conv-time {
            font-size: 11px;
            color: #94a3b8;
            margin-left: 6px;
            white-space: nowrap;
        }

        .conv-msg-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .conv-preview {
            font-size: 12.5px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 220px;
            margin-bottom: 0;
        }

        .conv-typing {
            color: #10b981 !important;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .unread-pill {
            background-color: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }

        /* ══ Main Chat Pane ══ */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            max-height: 100vh;
            min-height: 0;
            min-width: 0;
            overflow: hidden;
            background: #f8fafc;
            position: relative;
        }

        #activeChatView {
            display: none;
            flex-direction: column;
            height: 100%;
            max-height: 100%;
            min-height: 0;
            overflow: hidden;
            flex: 1 1 0%;
        }

        #activeChatView.active {
            display: flex !important;
        }

        .chat-header {
            height: 70px;
            flex-shrink: 0;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 10;
        }

        .chat-status-pulse {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            margin-right: 5px;
            animation: pulse-green 1.8s infinite;
        }

        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .chat-messages-area {
            flex: 1 1 0%;
            min-height: 0;
            max-height: 100%;
            overflow-y: auto !important;
            overflow-x: hidden;
            padding: 16px 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: #f8fafc;
            background-image: radial-gradient(#e2e8f0 0.8px, transparent 0.8px);
            background-size: 20px 20px;
        }

        /* Smooth internal scrollbar for chat messages */
        .chat-messages-area::-webkit-scrollbar {
            width: 6px;
        }
        .chat-messages-area::-webkit-scrollbar-track {
            background: transparent;
        }
        .chat-messages-area::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.4);
            border-radius: 4px;
        }
        .chat-messages-area::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.7);
        }

        .message-row {
            display: flex;
            width: 100%;
            margin-bottom: 2px;
            position: relative;
        }

        .message-row.mine {
            justify-content: flex-end;
        }

        .message-row.theirs {
            justify-content: flex-start;
        }

        .message-bubble-wrapper {
            max-width: 70%;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .message-bubble {
            min-width: 120px;
            padding: 9px 13px;
            border-radius: 14px;
            position: relative;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
            font-size: 13.5px;
            line-height: 1.5;
            word-wrap: break-word;
            word-break: break-word;
        }

        .message-row.mine .message-bubble {
            background-color: var(--chat-bubble-out);
            color: #ffffff;
            border-bottom-right-radius: 2px;
        }

        .message-row.theirs .message-bubble {
            background-color: var(--chat-bubble-in);
            color: #1e293b;
            border-bottom-left-radius: 2px;
            border: 1px solid #f1f5f9;
        }

        .message-row.deleted .message-bubble {
            background-color: #f1f5f9 !important;
            color: #94a3b8 !important;
            font-style: italic;
            border: 1px dashed #cbd5e1 !important;
        }

        .message-sender {
            font-size: 11px;
            font-weight: 700;
            color: #6366f1;
            margin-bottom: 3px;
        }

        /* ══ Quoted Reply Preview Inside Bubble (WhatsApp style) ══ */
        .quoted-reply-card {
            background: rgba(0, 0, 0, 0.08);
            border-left: 3px solid #6366f1;
            padding: 5px 9px;
            border-radius: 6px;
            margin-bottom: 6px;
            font-size: 11.5px;
            cursor: pointer;
            transition: background 0.15s;
        }

        .message-row.mine .quoted-reply-card {
            background: rgba(255, 255, 255, 0.15);
            border-left-color: #38bdf8;
            color: #f8fafc;
        }

        .quoted-reply-sender {
            font-weight: 700;
            font-size: 11px;
            margin-bottom: 1px;
            color: inherit;
        }

        .quoted-reply-snippet {
            color: inherit;
            opacity: 0.85;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ══ Message Hover Actions Menu ══ */
        .message-actions-trigger {
            display: none;
            position: absolute;
            top: 4px;
            background: rgba(255,255,255,0.9);
            border-radius: 12px;
            padding: 2px 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            gap: 4px;
            z-index: 5;
        }

        .message-row.mine .message-actions-trigger {
            left: -65px;
        }

        .message-row.theirs .message-actions-trigger {
            right: -65px;
        }

        .message-row:hover .message-actions-trigger {
            display: flex;
        }

        .btn-msg-action {
            background: transparent;
            border: none;
            padding: 2px 4px;
            font-size: 14px;
            color: #64748b;
            cursor: pointer;
            border-radius: 4px;
        }

        .btn-msg-action:hover {
            color: #1e293b;
            background: #f1f5f9;
        }

        .message-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            font-size: 10px;
            margin-top: 4px;
            opacity: 0.8;
        }

        .message-row.mine .message-meta {
            color: #cbd5e1;
        }

        .message-row.theirs .message-meta {
            color: #94a3b8;
        }

        /* Double tick styles */
        .tick-icon {
            font-size: 13px;
        }

        .tick-blue {
            color: #38bdf8 !important;
            font-weight: 700;
        }

        .message-attachment-img {
            max-width: 280px;
            max-height: 220px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 6px;
            display: block;
        }

        .file-attachment-card {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0,0,0,0.06);
            padding: 8px 12px;
            border-radius: 8px;
            margin-top: 6px;
            text-decoration: none;
            color: inherit;
        }

        /* ══ Reply Box Above Input Bar ══ */
        .reply-preview-bar {
            display: none;
            flex-shrink: 0;
            padding: 8px 16px;
            background: #f1f5f9;
            border-top: 1px solid #e2e8f0;
            border-left: 4px solid var(--chat-accent);
            align-items: center;
            justify-content: space-between;
        }

        .reply-preview-title {
            font-weight: 700;
            font-size: 11.5px;
            color: var(--chat-accent);
        }

        .reply-preview-text {
            font-size: 12px;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 600px;
        }

        /* ══ Chat Input Bar ══ */
        .chat-input-bar {
            flex-shrink: 0;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chat-input-field {
            flex: 1;
            border-radius: 24px;
            background: #f1f5f9;
            border: 1px solid transparent;
            padding: 10px 18px;
            font-size: 13.5px;
            resize: none;
            outline: none;
            transition: all 0.2s ease;
        }

        .chat-input-field:focus {
            background: #ffffff;
            border-color: #cbd5e1;
        }

        .btn-chat-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            background: #f1f5f9;
            color: #475569;
            cursor: pointer;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .btn-chat-icon:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        .btn-send-message {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            background: var(--chat-accent);
            color: #ffffff;
            cursor: pointer;
            transition: transform 0.15s, background-color 0.15s;
            flex-shrink: 0;
        }

        .btn-send-message:hover {
            background: var(--chat-accent-hover);
            transform: scale(1.05);
        }

        /* Empty State */
        .chat-empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        .empty-icon-circle {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #e0e7ff;
            color: var(--chat-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            margin-bottom: 20px;
        }

        .attachment-preview-bar {
            display: none;
            flex-shrink: 0;
            padding: 8px 16px;
            background: #e2e8f0;
            border-top: 1px solid #cbd5e1;
            font-size: 12px;
            align-items: center;
            justify-content: space-between;
        }

        .contact-section-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #94a3b8;
            padding: 10px 14px 4px 14px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            padding: 9px 14px;
            cursor: pointer;
            transition: background 0.15s;
            border-bottom: 1px solid #f8fafc;
        }

        .contact-item:hover {
            background: #f1f5f9;
        }

        /* Flash Highlight animation for quote scrolling */
        @keyframes highlight-flash {
            0% { background-color: #fef08a; }
            100% { background-color: transparent; }
        }

        .flash-highlight {
            animation: highlight-flash 1.5s ease;
        }

        .btn-mobile-back {
            display: none;
            margin-right: 12px;
        }

        @media (max-width: 768px) {
            .btn-mobile-back {
                display: inline-flex;
            }
            .chat-sidebar {
                width: 100vw;
                max-width: 100vw;
                position: absolute;
                top: 0;
                left: 0;
                bottom: 0;
                display: flex;
            }
            .chat-main {
                display: none;
                width: 100vw;
            }
            body.show-chat-pane .chat-sidebar {
                display: none;
            }
            body.show-chat-pane .chat-main {
                display: flex;
            }
        }
    </style>
</head>
<body>

<div class="chat-app-wrapper">

    <!-- ═══════════════════════════════════════════════ -->
    <!-- SIDEBAR: PROFILE, TABS, CONVERSATIONS, ACTIONS  -->
    <!-- ═══════════════════════════════════════════════ -->
    <div class="chat-sidebar" id="chatSidebar">

        <!-- Top Header & Actor Badge -->
        <div class="sidebar-header">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-light rounded-circle p-1" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;" title="Back to Dashboard">
                        <i class="mdi mdi-arrow-left"></i>
                    </a>
                    <h5 class="m-0 fw-bold fs-16 text-white">Chat System</h5>
                </div>
                <span class="badge {{ $actor['type'] === 'company' ? 'bg-success' : ($actor['type'] === 'client' ? 'bg-warning text-dark' : 'bg-primary') }} actor-badge">
                    {{ $actor['role_label'] }}
                </span>
            </div>

            <!-- Current User Card -->
            <div class="d-flex align-items-center gap-2 pt-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width: 34px; height: 34px; background: rgba(255,255,255,0.2); font-size: 14px;">
                    {{ strtoupper(substr($actor['name'], 0, 1)) }}
                </div>
                <div style="min-width: 0; flex: 1;">
                    <div class="text-white fw-semibold fs-13 text-truncate">{{ $actor['name'] }}</div>
                    <small class="text-light text-opacity-75 fs-11 text-truncate d-block">
                        {{ $actor['email'] ?? ($actor['type'] === 'company' ? 'Company ID #' . $actor['id'] : 'Client Profile') }}
                    </small>
                </div>
            </div>
        </div>

        <!-- Quick Actions: Group / Broadcast (Rules 7, 8, 9, 10) -->
        @if ($actor['type'] !== 'client')
        <div class="sidebar-quick-actions">
            <button type="button" class="btn-quick-action" onclick="openCreateGroupModal();">
                <i class="mdi mdi-account-group-outline text-primary fs-15"></i>
                <span>{{ $actor['type'] === 'user' ? 'Company Group' : 'Clients Group' }}</span>
            </button>
            <button type="button" class="btn-quick-action" onclick="openCreateBroadcastModal();">
                <i class="mdi mdi-bullhorn-outline text-warning fs-15"></i>
                <span>{{ $actor['type'] === 'user' ? 'Broadcast to Co.' : 'Broadcast to Clients' }}</span>
            </button>
        </div>
        @endif

        <!-- Search Input -->
        <div class="search-box-wrapper">
            <div class="search-input-group">
                <i class="mdi mdi-magnify"></i>
                <input type="text" id="chatSearchInput" class="form-control" placeholder="Search chats or contacts...">
            </div>
        </div>

        <!-- Nav Tabs -->
        <ul class="nav nav-tabs chat-nav-tabs" role="tablist">
            <li class="nav-item flex-fill text-center">
                <button class="nav-link w-100 active" id="tab-chats-btn" data-bs-toggle="tab" data-bs-target="#tab-chats" type="button">
                    <i class="mdi mdi-message-text-outline me-1"></i> Chats
                    <span id="unreadTotalBadge" class="badge bg-danger rounded-pill ms-1 {{ $unreadTotal > 0 ? '' : 'd-none' }}">
                        {{ $unreadTotal }}
                    </span>
                </button>
            </li>
            <li class="nav-item flex-fill text-center">
                <button class="nav-link w-100" id="tab-contacts-btn" data-bs-toggle="tab" data-bs-target="#tab-contacts" type="button">
                    <i class="mdi mdi-account-multiple-outline me-1"></i> Contacts
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content flex-grow-1 overflow-hidden d-flex flex-column">

            <!-- 1. Recent Active Chats -->
            <div class="tab-pane fade show active flex-grow-1 overflow-auto chat-list-scroll" id="tab-chats" role="tabpanel">
                <div id="conversationsContainer">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary mb-2"></div>
                        <div class="fs-13">Loading conversations...</div>
                    </div>
                </div>
            </div>

            <!-- 2. Contacts / Directory -->
            <div class="tab-pane fade flex-grow-1 overflow-auto chat-list-scroll" id="tab-contacts" role="tabpanel">
                <div id="contactsContainer">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary mb-2"></div>
                        <div class="fs-13">Loading contacts...</div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ═══════════════════════════════════════════════ -->
    <!-- MAIN CHAT PANE                                  -->
    <!-- ═══════════════════════════════════════════════ -->
    <div class="chat-main" id="chatMain">

        <!-- Empty State -->
        <div class="chat-empty-state" id="emptyStateView">
            <div class="empty-icon-circle">
                <i class="mdi mdi-robot-happy-outline"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1">Munazzam Chat & Support</h4>
            <p class="fs-14 text-muted mb-4" style="max-width: 440px;">
                Connect securely with System Admins, Munazzam Companies, and your clients in real time. Choose an existing chat or start a conversation.
            </p>
            <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm px-3 rounded-pill fw-semibold" onclick="document.getElementById('tab-contacts-btn').click();">
                    <i class="mdi mdi-plus me-1"></i> Start New Chat
                </button>
                <button class="btn btn-outline-secondary btn-sm px-3 rounded-pill" onclick="startDirectChat('bot', 0);">
                    <i class="mdi mdi-robot me-1"></i> Talk with AI Bot
                </button>
            </div>
        </div>

        <!-- Active Chat Container -->
        <div class="d-none" id="activeChatView">

            <!-- Chat Header -->
            <div class="chat-header">
                <div class="d-flex align-items-center">
                    <button class="btn btn-sm btn-light btn-mobile-back rounded-circle" onclick="backToSidebar();">
                        <i class="mdi mdi-arrow-left"></i>
                    </button>
                    <div class="avatar-box" id="activeAvatarBox">
                        <span id="activeAvatarText">U</span>
                        <span class="online-dot" id="activeOnlineDot"></span>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="m-0 fw-bold fs-15 text-dark" id="activeChatName">Loading...</h6>
                            <span class="badge actor-badge" id="activeRoleBadge">ROLE</span>
                        </div>
                        <small class="text-muted fs-11" id="activeSubtitle">
                            <span id="activeOnlineStatus">Offline</span>
                        </small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button class="btn-chat-icon" onclick="refreshMessages();" title="Refresh messages">
                        <i class="mdi mdi-refresh fs-18"></i>
                    </button>

                    <!-- Dropdown for Conversation Actions (Pori chat delete) -->
                    <div class="dropdown">
                        <button class="btn-chat-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Chat Options">
                            <i class="mdi mdi-dots-vertical fs-18"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-1" style="border-radius: 10px;">
                            <li>
                                <a class="dropdown-item py-2 text-danger fs-13 d-flex align-items-center gap-2" href="javascript:void(0);" onclick="confirmDeleteCurrentConversation();">
                                    <i class="mdi mdi-trash-can-outline fs-16"></i> Delete / Clear Chat
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Messages Scroll Area -->
            <div class="chat-messages-area" id="chatMessagesArea"></div>

            <!-- Quoted Reply Banner Above Input (WhatsApp style) -->
            <div class="reply-preview-bar" id="replyPreviewBar">
                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <i class="mdi mdi-reply text-primary fs-18"></i>
                    <div style="min-width: 0; flex: 1;">
                        <div class="reply-preview-title" id="replySenderName">Replying to User</div>
                        <div class="reply-preview-text" id="replySnippet">Message snippet...</div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm text-muted p-0" onclick="cancelReply();" title="Cancel Reply">
                    <i class="mdi mdi-close fs-18"></i>
                </button>
            </div>

            <!-- Attachment Preview Bar -->
            <div class="attachment-preview-bar" id="attachmentPreviewBar">
                <div class="d-flex align-items-center gap-2">
                    <i class="mdi mdi-paperclip fs-16 text-primary"></i>
                    <span id="attachedFileName" class="fw-semibold">file.pdf</span>
                </div>
                <button type="button" class="btn btn-sm text-danger p-0" onclick="clearAttachment();">
                    <i class="mdi mdi-close fs-16"></i>
                </button>
            </div>

            <!-- Chat Input Bar -->
            <form id="chatMessageForm" onsubmit="handleSendMessage(event);" class="chat-input-bar">
                <input type="file" id="chatFileInput" class="d-none" onchange="handleFileSelected(event);">
                
                <button type="button" class="btn-chat-icon" onclick="document.getElementById('chatFileInput').click();" title="Attach file or image">
                    <i class="mdi mdi-paperclip fs-18"></i>
                </button>

                <input type="text" id="chatMessageInput" class="chat-input-field keep-case" placeholder="Type your message here..." autocomplete="off" oninput="handleTypingPing();">

                <button type="submit" class="btn-send-message" id="btnSendMessage" title="Send message (Enter)">
                    <i class="mdi mdi-send fs-18"></i>
                </button>
            </form>

        </div>

    </div>

</div>

<!-- ══════════════════════════════════════════════════ -->
<!-- MODAL: CREATE GROUP (Rules 7 & 8)                  -->
<!-- ══════════════════════════════════════════════════ -->
<div class="modal fade" id="createGroupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="mdi mdi-account-group text-primary fs-20"></i>
                    <span>Create {{ $actor['type'] === 'user' ? 'Company Group' : 'Clients Group' }}</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="handleCreateGroupSubmit(event);">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label fs-13 fw-semibold">Group Name <span class="text-danger">*</span></label>
                        <input type="text" id="groupTitleInput" class="form-control fs-13 keep-case" placeholder="e.g., {{ $actor['type'] === 'user' ? 'Munazzam Partner HGOs' : 'Hajj 2026 VIP Group' }}" required>
                    </div>

                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <label class="form-label fs-13 fw-semibold mb-0">
                            Select Members ({{ $actor['type'] === 'user' ? 'Companies' : 'Your Clients' }})
                        </label>
                        <small class="text-muted" id="groupSelectedCount">0 selected</small>
                    </div>

                    <div class="border rounded-3 p-2" style="max-height: 240px; overflow-y: auto;" id="groupMembersListContainer">
                        <!-- Populated dynamically -->
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3 fw-bold" id="btnCreateGroup">Create Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════ -->
<!-- MODAL: CREATE BROADCAST (Rules 9 & 10)             -->
<!-- ══════════════════════════════════════════════════ -->
<div class="modal fade" id="createBroadcastModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="mdi mdi-bullhorn text-warning fs-20"></i>
                    <span>Create Broadcast List</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="handleCreateBroadcastSubmit(event);">
                <div class="modal-body p-3">
                    <div class="alert alert-info py-2 px-3 fs-12 mb-3">
                        <i class="mdi mdi-information-outline me-1"></i>
                        When you message this broadcast list, each recipient will receive it privately in their individual 1-to-1 chat.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fs-13 fw-semibold">Broadcast List Name <span class="text-danger">*</span></label>
                        <input type="text" id="broadcastTitleInput" class="form-control fs-13 keep-case" placeholder="e.g., {{ $actor['type'] === 'user' ? 'Urgent Circular to Companies' : 'Flight Departure Notice' }}" required>
                    </div>

                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <label class="form-label fs-13 fw-semibold mb-0">
                            Select Recipients ({{ $actor['type'] === 'user' ? 'Companies' : 'Your Clients' }})
                        </label>
                        <small class="text-muted" id="broadcastSelectedCount">0 selected</small>
                    </div>

                    <div class="border rounded-3 p-2" style="max-height: 240px; overflow-y: auto;" id="broadcastRecipientsContainer">
                        <!-- Populated dynamically -->
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark px-3 fw-bold" id="btnCreateBroadcast">Create Broadcast</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Web Audio API Synthesizer for beep -->
<script>
    function playNotificationBeep() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.12, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.25);
        } catch(e) {}
    }
</script>

<script>
    // Global State
    let currentActor = @json($actor);
    let activeConversationId = null;
    let activeConversationType = 'direct';
    let activeRecipient = null;
    let lastMessageId = 0;
    let pollInterval = null;
    let isSending = false;
    let cachedConversations = [];
    let cachedContacts = null;
    let currentReplyTo = null; // { id, name, text }
    let typingTimer = null;
    let isCurrentlyTyping = false;

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function scrollToBottom(force = false) {
        const area = document.getElementById('chatMessagesArea');
        if (!area) return;
        const threshold = 180;
        const isNearBottom = (area.scrollHeight - area.scrollTop - area.clientHeight) <= threshold;
        if (force || isNearBottom) {
            area.scrollTop = area.scrollHeight;
        }
    }

    // ═══ INITIALIZATION ═══
    document.addEventListener('DOMContentLoaded', function () {
        loadConversations();
        loadContacts();

        // Real-time polling loop every 2 seconds
        pollInterval = setInterval(syncActiveMessagesAndList, 2000);

        // Search filter listener
        document.getElementById('chatSearchInput').addEventListener('input', function (e) {
            const q = e.target.value.toLowerCase().trim();
            filterLists(q);
        });
    });

    // ═══ FETCH CONVERSATIONS ═══
    async function loadConversations() {
        try {
            const res = await fetch("{{ route('chat.conversations') }}");
            const data = await res.json();
            if (data.success) {
                cachedConversations = data.conversations;

                // Fix for Issue 3: If active conversation is open, force its unread count to 0 in memory
                if (activeConversationId) {
                    const activeConv = cachedConversations.find(c => c.id === activeConversationId);
                    if (activeConv) {
                        activeConv.unread_count = 0;
                    }
                }

                renderConversations(cachedConversations);
                updateUnreadBadge(data.unread_total);
            }
        } catch (err) {
            console.error('Error loading conversations:', err);
        }
    }

    function renderConversations(list) {
        const container = document.getElementById('conversationsContainer');
        if (!list || list.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="mdi mdi-forum-outline fs-36 text-muted mb-2 d-block"></i>
                    <div class="fs-13 fw-semibold">No conversations yet</div>
                    <small class="text-muted">Click "Contacts" tab to start a conversation.</small>
                </div>
            `;
            return;
        }

        let html = '';
        list.forEach(c => {
            const isActive = (activeConversationId === c.id) ? 'active' : '';
            // Issue 3: If this conversation is currently open, do not show unread badge
            const unreadCount = (activeConversationId === c.id) ? 0 : c.unread_count;
            const unreadBadge = unreadCount > 0 ? `<span class="unread-pill">${unreadCount}</span>` : '';
            const initial = c.name ? c.name.charAt(0).toUpperCase() : '?';

            let avatarClass = 'avatar-box';
            let avatarContent = initial;

            if (c.type === 'bot') {
                avatarClass += ' bot-avatar';
                avatarContent = '<i class="mdi mdi-robot"></i>';
            } else if (c.type === 'group') {
                avatarClass += ' group-avatar';
                avatarContent = '<i class="mdi mdi-account-group"></i>';
            } else if (c.type === 'broadcast') {
                avatarClass += ' broadcast-avatar';
                avatarContent = '<i class="mdi mdi-bullhorn"></i>';
            } else if (c.avatar) {
                avatarContent = `<img src="${c.avatar}">`;
            }

            // Typing indicator in conversation list
            let previewText = escapeHtml(c.last_message || '');
            if (c.typing_text) {
                previewText = `<span class="conv-typing"><i class="mdi mdi-pencil"></i> ${escapeHtml(c.typing_text)}</span>`;
            }

            html += `
                <div class="conversation-item ${isActive}" onclick="openConversation(${c.id}, '${escapeHtml(c.name)}', '${c.other_type}', '${c.badge}', '${c.badge_class}', ${c.is_online});">
                    <div class="${avatarClass}">
                        ${avatarContent}
                        <span class="online-dot ${c.is_online ? 'is-online' : ''}"></span>
                    </div>
                    <div class="conv-info">
                        <div class="conv-name-row">
                            <span class="conv-name">${escapeHtml(c.name)}</span>
                            <span class="conv-time">${formatConversationTime(c.last_at, c.last_time)}</span>
                        </div>
                        <div class="conv-msg-row">
                            <p class="conv-preview">${previewText}</p>
                            ${unreadBadge}
                        </div>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }

    // ═══ FETCH CONTACTS ═══
    async function loadContacts(search = '') {
        try {
            const url = "{{ route('chat.contacts') }}" + (search ? `?search=${encodeURIComponent(search)}` : '');
            const res = await fetch(url);
            const data = await res.json();
            if (data.success) {
                cachedContacts = data.contacts;
                renderContacts(cachedContacts);
            }
        } catch (err) {
            console.error('Error loading contacts:', err);
        }
    }

    function renderContacts(data) {
        const container = document.getElementById('contactsContainer');
        if (!data) return;

        let html = '';

        // Bot Contact
        if (data.bot) {
            html += `
                <div class="contact-section-title">Automated AI Assistant</div>
                <div class="contact-item" onclick="startDirectChat('bot', 0);">
                    <div class="avatar-box bot-avatar">
                        <i class="mdi mdi-robot fs-20"></i>
                        <span class="online-dot is-online"></span>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="fw-semibold text-dark fs-13">${data.bot.name}</span>
                            <span class="badge ${data.bot.badge_class} actor-badge">${data.bot.badge}</span>
                        </div>
                        <small class="text-muted fs-11">${data.bot.subtitle}</small>
                    </div>
                </div>
            `;
        }

        // Users
        if (data.users && data.users.length > 0) {
            html += `<div class="contact-section-title">👥 System Users & Admins (${data.users.length})</div>`;
            data.users.forEach(u => {
                const initial = u.name ? u.name.charAt(0).toUpperCase() : 'U';
                html += `
                    <div class="contact-item" onclick="startDirectChat('user', ${u.id});">
                        <div class="avatar-box">
                            <span>${initial}</span>
                            <span class="online-dot ${u.is_online ? 'is-online' : ''}"></span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-semibold text-dark fs-13 text-truncate">${escapeHtml(u.name)}</span>
                                <span class="badge ${u.badge_class} actor-badge">${u.badge}</span>
                            </div>
                            <small class="text-muted fs-11 text-truncate d-block">${escapeHtml(u.subtitle || '')}</small>
                        </div>
                    </div>
                `;
            });
        }

        // Companies
        if (data.companies && data.companies.length > 0) {
            html += `<div class="contact-section-title">🏢 Munazzam Companies (${data.companies.length})</div>`;
            data.companies.forEach(c => {
                const initial = c.name ? c.name.charAt(0).toUpperCase() : 'C';
                html += `
                    <div class="contact-item" onclick="startDirectChat('company', ${c.id});">
                        <div class="avatar-box">
                            ${c.avatar ? `<img src="${c.avatar}">` : initial}
                            <span class="online-dot ${c.is_online ? 'is-online' : ''}"></span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-semibold text-dark fs-13 text-truncate">${escapeHtml(c.name)}</span>
                                <span class="badge ${c.badge_class} actor-badge">${c.badge}</span>
                            </div>
                            <small class="text-muted fs-11 text-truncate d-block">${escapeHtml(c.subtitle || '')}</small>
                        </div>
                    </div>
                `;
            });
        }

        // Clients
        if (data.clients && data.clients.length > 0) {
            html += `<div class="contact-section-title">👤 Clients & Pilgrims (${data.clients.length})</div>`;
            data.clients.forEach(cl => {
                const initial = cl.name ? cl.name.charAt(0).toUpperCase() : 'P';
                html += `
                    <div class="contact-item" onclick="startDirectChat('client', ${cl.id});">
                        <div class="avatar-box">
                            <span>${initial}</span>
                            <span class="online-dot ${cl.is_online ? 'is-online' : ''}"></span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-semibold text-dark fs-13 text-truncate">${escapeHtml(cl.name)}</span>
                                <span class="badge ${cl.badge_class} actor-badge">${cl.badge}</span>
                            </div>
                            <small class="text-muted fs-11 text-truncate d-block">${escapeHtml(cl.subtitle || '')}</small>
                        </div>
                    </div>
                `;
            });
        }

        container.innerHTML = html;
    }

    // ═══ START OR OPEN CHAT ═══
    async function startDirectChat(targetType, targetId) {
        try {
            const res = await fetch("{{ route('chat.start') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({
                    target_type: targetType,
                    target_id: targetId
                })
            });

            const data = await res.json();
            if (data.success) {
                document.getElementById('tab-chats-btn').click();
                await loadConversations();

                const badge = targetType === 'company' ? 'COMPANY' : (targetType === 'client' ? 'CLIENT' : (targetType === 'bot' ? 'AI BOT' : 'USER'));
                const badgeClass = targetType === 'company' ? 'bg-success' : (targetType === 'client' ? 'bg-warning text-dark' : (targetType === 'bot' ? 'bg-purple' : 'bg-primary'));

                openConversation(data.conversation_id, data.target.name, targetType, badge, badgeClass);
            } else {
                alert("Permission Notice:\n" + data.message);
            }
        } catch (err) {
            console.error('Error starting chat:', err);
        }
    }

    // ═══ OPEN CONVERSATION ═══
    async function openConversation(convId, name, type, badge, badgeClass, isOnline = false) {
        activeConversationId = convId;
        activeConversationType = type;
        lastMessageId = 0;
        cancelReply();

        document.body.classList.add('show-chat-pane');

        // Toggle Views
        document.getElementById('emptyStateView').classList.add('d-none');
        const activeView = document.getElementById('activeChatView');
        activeView.classList.remove('d-none');
        activeView.classList.add('active');

        // Set Active Header Info
        document.getElementById('activeChatName').textContent = name;
        const roleBadge = document.getElementById('activeRoleBadge');
        roleBadge.textContent = badge;
        roleBadge.className = `badge actor-badge ${badgeClass}`;

        const isBot = (type === 'bot');
        const isGroup = (type === 'group');
        const isBroadcast = (type === 'broadcast');
        const avatarBox = document.getElementById('activeAvatarBox');
        const onlineDot = document.getElementById('activeOnlineDot');

        if (isBot) {
            avatarBox.className = 'avatar-box bot-avatar';
            avatarBox.innerHTML = '<i class="mdi mdi-robot"></i>';
            document.getElementById('activeOnlineStatus').innerHTML = '<span class="chat-status-pulse"></span> Active Automated Bot';
        } else if (isGroup) {
            avatarBox.className = 'avatar-box group-avatar';
            avatarBox.innerHTML = '<i class="mdi mdi-account-group"></i>';
            document.getElementById('activeOnlineStatus').textContent = 'Group Chat';
        } else if (isBroadcast) {
            avatarBox.className = 'avatar-box broadcast-avatar';
            avatarBox.innerHTML = '<i class="mdi mdi-bullhorn"></i>';
            document.getElementById('activeOnlineStatus').textContent = 'Broadcast List';
        } else {
            avatarBox.className = 'avatar-box';
            avatarBox.innerHTML = `<span>${name.charAt(0).toUpperCase()}</span><span class="online-dot" id="activeOnlineDot"></span>`;
            if (isOnline) {
                document.getElementById('activeOnlineStatus').innerHTML = '<span class="chat-status-pulse"></span> Online';
            } else {
                document.getElementById('activeOnlineStatus').textContent = 'Offline';
            }
        }

        // Highlight in conversation list
        document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));

        // Clear existing messages and load fresh
        const messagesArea = document.getElementById('chatMessagesArea');
        messagesArea.innerHTML = `
            <div class="text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm text-primary mb-2"></div>
                <div class="fs-13">Loading chat messages...</div>
            </div>
        `;

        await fetchMessages(convId);
        document.getElementById('chatMessageInput').focus();

        // Fix for Issue 3: Immediately clear unread notification in UI
        const activeConv = cachedConversations.find(c => c.id === convId);
        if (activeConv) {
            activeConv.unread_count = 0;
            renderConversations(cachedConversations);
        }
    }

    // ═══ FETCH MESSAGES & REAL-TIME STATUS ═══
    async function fetchMessages(convId, afterId = null) {
        try {
            const url = `{{ url('chat/messages') }}/${convId}` + (afterId ? `?after_id=${afterId}` : '');
            const res = await fetch(url);
            const data = await res.json();

            if (data.success) {
                const messagesArea = document.getElementById('chatMessagesArea');

                if (!afterId) {
                    messagesArea.innerHTML = '';
                }

                // Update Online / Typing header status (Issue 1 & 6)
                const statusEl = document.getElementById('activeOnlineStatus');
                if (data.typing_users && data.typing_users.length > 0) {
                    statusEl.innerHTML = `<span class="conv-typing"><i class="mdi mdi-pencil"></i> ${escapeHtml(data.typing_users.join(', '))} is typing...</span>`;
                } else if (data.other_online) {
                    statusEl.innerHTML = `<span class="chat-status-pulse"></span> Online`;
                } else if (data.other_status) {
                    statusEl.textContent = data.other_status;
                }

                if (data.messages && data.messages.length > 0) {
                    let hasNewIncoming = false;

                    data.messages.forEach(m => {
                        // Check if message already exists in DOM (e.g. for updating read receipt ticks / delete state)
                        const existingBubble = document.getElementById(`msg-${m.id}`);
                        if (existingBubble) {
                            updateExistingMessageBubble(existingBubble, m);
                        } else {
                            appendMessageToArea(m);
                        }

                        if (m.id > lastMessageId) {
                            lastMessageId = m.id;
                        }
                        if (!m.is_mine) {
                            hasNewIncoming = true;
                        }
                    });

                    // Scroll to bottom cleanly
                    scrollToBottom(!afterId);
                    setTimeout(() => scrollToBottom(!afterId), 60);

                    // Play beep if incoming message received during live poll
                    if (afterId && hasNewIncoming) {
                        playNotificationBeep();
                    }
                } else if (!afterId && messagesArea.children.length === 0) {
                    messagesArea.innerHTML = `
                        <div class="text-center py-5 text-muted">
                            <i class="mdi mdi-chat-outline fs-36 text-muted mb-2 d-block"></i>
                            <div class="fs-13">No messages in this chat yet.</div>
                            <small class="text-muted">Say hello to get the conversation started!</small>
                        </div>
                    `;
                }

                updateUnreadBadge(data.unread_total);
            }
        } catch (err) {
            console.error('Error fetching messages:', err);
        }
    }

    // ═══ RENDER MESSAGE BUBBLE ═══
    function appendMessageToArea(m) {
        const messagesArea = document.getElementById('chatMessagesArea');
        const rowClass = m.is_mine ? 'mine' : 'theirs';
        const deletedClass = m.is_deleted ? 'deleted' : '';

        // Attachment preview
        let attachmentHtml = '';
        if (m.attachment_url && !m.is_deleted) {
            if (m.message_type === 'image') {
                attachmentHtml = `
                    <a href="${m.attachment_url}" target="_blank">
                        <img src="${m.attachment_url}" class="message-attachment-img" alt="Attachment" onload="scrollToBottom(false);">
                    </a>
                `;
            } else {
                attachmentHtml = `
                    <a href="${m.attachment_url}" target="_blank" class="file-attachment-card" download>
                        <i class="mdi mdi-file-document-outline fs-24 text-primary"></i>
                        <div style="min-width:0; flex:1;">
                            <div class="fw-semibold text-truncate fs-12">${escapeHtml(m.attachment_name || 'Download File')}</div>
                            <small class="text-muted fs-11">${formatBytes(m.attachment_size)}</small>
                        </div>
                        <i class="mdi mdi-download fs-18"></i>
                    </a>
                `;
            }
        }

        // Quoted Reply Card (Issue 2)
        let quotedHtml = '';
        if (m.reply_to) {
            quotedHtml = `
                <div class="quoted-reply-card" onclick="scrollToMessage(${m.reply_to.id});">
                    <div class="quoted-reply-sender">${escapeHtml(m.reply_to.sender_name)}</div>
                    <div class="quoted-reply-snippet">${escapeHtml(m.reply_to.text)}</div>
                </div>
            `;
        }

        const showSender = (activeConversationType === 'group' && !m.is_mine && m.sender_name);
        const senderHtml = showSender ? `<div class="message-sender">${escapeHtml(m.sender_name)}</div>` : '';

        // Double ticks read receipt (Issue 5)
        let checkmarks = '';
        if (m.is_mine) {
            if (m.is_read) {
                checkmarks = `<i class="mdi mdi-check-all tick-icon tick-blue" title="Seen"></i>`;
            } else {
                checkmarks = `<i class="mdi mdi-check-all tick-icon" title="Delivered"></i>`;
            }
        }

        // Broadcast icon indicator (Issue 9 & 10)
        const broadcastIcon = m.is_broadcast ? `<i class="mdi mdi-bullhorn fs-12 me-1" title="Broadcast message"></i>` : '';

        // Action menu on hover (Reply / Delete - Issue 2 & 4)
        let actionMenuHtml = '';
        if (!m.is_deleted) {
            actionMenuHtml = `
                <div class="message-actions-trigger">
                    <button type="button" class="btn-msg-action" onclick="initiateReply(${m.id}, '${escapeHtml(m.sender_name)}', '${escapeHtml(m.message || 'Attachment')}');" title="Reply">
                        <i class="mdi mdi-reply"></i>
                    </button>
                    ${m.is_mine ? `
                        <button type="button" class="btn-msg-action text-danger" onclick="confirmDeleteMessage(${m.id});" title="Delete Message">
                            <i class="mdi mdi-trash-can-outline"></i>
                        </button>
                    ` : ''}
                </div>
            `;
        }

        const bubble = document.createElement('div');
        bubble.className = `message-row ${rowClass} ${deletedClass}`;
        bubble.id = `msg-${m.id}`;
        bubble.innerHTML = `
            <div class="message-bubble-wrapper">
                ${actionMenuHtml}
                <div class="message-bubble">
                    ${senderHtml}
                    ${quotedHtml}
                    <div class="msg-content-text">${m.message ? escapeHtml(m.message).replace(/\n/g, '<br>') : ''}</div>
                    ${attachmentHtml}
                    <div class="message-meta">
                        ${broadcastIcon}
                        <span>${formatMessageTime(m)}</span>
                        <span class="meta-ticks">${checkmarks}</span>
                    </div>
                </div>
            </div>
        `;

        messagesArea.appendChild(bubble);
    }

    function updateExistingMessageBubble(bubble, m) {
        if (m.is_deleted) {
            bubble.classList.add('deleted');
            const content = bubble.querySelector('.msg-content-text');
            if (content) content.textContent = '🚫 This message was deleted';
            const actions = bubble.querySelector('.message-actions-trigger');
            if (actions) actions.remove();
            const att = bubble.querySelector('.message-attachment-img, .file-attachment-card');
            if (att) att.remove();
        }

        // Update read receipt double ticks (Issue 5)
        if (m.is_mine) {
            const ticksSpan = bubble.querySelector('.meta-ticks');
            if (ticksSpan) {
                if (m.is_read) {
                    ticksSpan.innerHTML = `<i class="mdi mdi-check-all tick-icon tick-blue" title="Seen"></i>`;
                } else {
                    ticksSpan.innerHTML = `<i class="mdi mdi-check-all tick-icon" title="Delivered"></i>`;
                }
            }
        }
    }

    // ═══ REPLY TO MESSAGE (Issue 2) ═══
    function initiateReply(msgId, senderName, text) {
        currentReplyTo = { id: msgId, name: senderName, text: text };
        document.getElementById('replySenderName').textContent = `Replying to ${senderName}`;
        document.getElementById('replySnippet').textContent = text;
        document.getElementById('replyPreviewBar').style.display = 'flex';
        document.getElementById('chatMessageInput').focus();
    }

    function cancelReply() {
        currentReplyTo = null;
        document.getElementById('replyPreviewBar').style.display = 'none';
    }

    function scrollToMessage(targetId) {
        const el = document.getElementById(`msg-${targetId}`);
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.classList.add('flash-highlight');
            setTimeout(() => el.classList.remove('flash-highlight'), 1600);
        }
    }

    // ═══ DELETE MESSAGE (Issue 4) ═══
    async function confirmDeleteMessage(msgId) {
        if (!confirm('Are you sure you want to delete this message?')) return;

        try {
            const res = await fetch(`{{ url('chat/messages') }}/${msgId}/delete`, {
                method: "POST",
                headers: { "X-CSRF-TOKEN": csrfToken }
            });
            const data = await res.json();
            if (data.success) {
                const bubble = document.getElementById(`msg-${msgId}`);
                if (bubble) {
                    bubble.classList.add('deleted');
                    const textEl = bubble.querySelector('.msg-content-text');
                    if (textEl) textEl.textContent = '🚫 This message was deleted';
                    const actions = bubble.querySelector('.message-actions-trigger');
                    if (actions) actions.remove();
                    const att = bubble.querySelector('.message-attachment-img, .file-attachment-card');
                    if (att) att.remove();
                }
                loadConversations();
            } else {
                alert(data.message || 'Could not delete message.');
            }
        } catch (err) {
            console.error('Error deleting message:', err);
        }
    }

    // ═══ DELETE ENTIRE CONVERSATION (Issue 4) ═══
    async function confirmDeleteCurrentConversation() {
        if (!activeConversationId) return;
        if (!confirm('Are you sure you want to delete/clear this entire chat?')) return;

        try {
            const res = await fetch(`{{ url('chat/conversations') }}/${activeConversationId}/delete`, {
                method: "POST",
                headers: { "X-CSRF-TOKEN": csrfToken }
            });
            const data = await res.json();
            if (data.success) {
                activeConversationId = null;
                const activeView = document.getElementById('activeChatView');
                activeView.classList.remove('active');
                activeView.classList.add('d-none');
                document.getElementById('emptyStateView').classList.remove('d-none');
                backToSidebar();
                loadConversations();
            } else {
                alert(data.message || 'Could not delete conversation.');
            }
        } catch (err) {
            console.error('Error deleting conversation:', err);
        }
    }

    // ═══ TYPING STATUS PING (Issue 1) ═══
    function handleTypingPing() {
        if (!activeConversationId) return;

        if (!isCurrentlyTyping) {
            isCurrentlyTyping = true;
            sendTypingStatus(true);
        }

        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => {
            isCurrentlyTyping = false;
            sendTypingStatus(false);
        }, 3000);
    }

    async function sendTypingStatus(typing) {
        if (!activeConversationId) return;
        try {
            await fetch("{{ route('chat.typing') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({
                    conversation_id: activeConversationId,
                    is_typing: typing
                })
            });
        } catch(e) {}
    }

    // ═══ SEND MESSAGE ═══
    async function handleSendMessage(e) {
        e.preventDefault();
        if (isSending || !activeConversationId) return;

        const input = document.getElementById('chatMessageInput');
        const fileInput = document.getElementById('chatFileInput');
        const text = input.value.trim();
        const file = fileInput.files[0];

        if (!text && !file) return;

        isSending = true;
        const btn = document.getElementById('btnSendMessage');
        btn.disabled = true;

        const formData = new FormData();
        formData.append('conversation_id', activeConversationId);
        if (text) formData.append('message', text);
        if (file) formData.append('file', file);
        if (currentReplyTo) formData.append('reply_to_id', currentReplyTo.id);

        // Optimistic UI clear
        input.value = '';
        clearAttachment();
        cancelReply();
        sendTypingStatus(false);

        try {
            const res = await fetch("{{ route('chat.send') }}", {
                method: "POST",
                headers: { "X-CSRF-TOKEN": csrfToken },
                body: formData
            });

            const data = await res.json();
            if (data.success) {
                appendMessageToArea(data.message);
                if (data.message.id > lastMessageId) {
                    lastMessageId = data.message.id;
                }
                scrollToBottom(true);
                setTimeout(() => scrollToBottom(true), 80);

                loadConversations();

                // If sent to bot, fetch response shortly
                setTimeout(() => {
                    fetchMessages(activeConversationId, lastMessageId);
                }, 800);
            } else {
                alert(data.message || 'Error sending message.');
            }
        } catch (err) {
            console.error('Error sending message:', err);
        } finally {
            isSending = false;
            btn.disabled = false;
            input.focus();
        }
    }

    // ═══ REAL-TIME SYNC LOOP (Every 2 seconds) ═══
    async function syncActiveMessagesAndList() {
        if (activeConversationId) {
            await fetchMessages(activeConversationId, lastMessageId);
        }
        await loadConversations();
    }

    function refreshMessages() {
        if (activeConversationId) {
            fetchMessages(activeConversationId);
        }
    }

    // ═══ GROUP CREATION (Rules 7 & 8) ═══
    let eligibleGroupMembers = @json($groupMembers);

    function openCreateGroupModal() {
        const container = document.getElementById('groupMembersListContainer');
        container.innerHTML = '';
        document.getElementById('groupTitleInput').value = '';
        document.getElementById('groupSelectedCount').textContent = '0 selected';

        if (!eligibleGroupMembers || eligibleGroupMembers.length === 0) {
            container.innerHTML = '<div class="text-center py-3 text-muted fs-12">No eligible members found to add.</div>';
        } else {
            let html = '';
            eligibleGroupMembers.forEach(m => {
                html += `
                    <div class="form-check d-flex align-items-center gap-2 py-1 border-bottom">
                        <input class="form-check-input group-member-checkbox" type="checkbox" value="${m.id}" data-type="${m.type}" data-name="${escapeHtml(m.name)}" id="grp_m_${m.type}_${m.id}" onchange="updateGroupSelectedCount();">
                        <label class="form-check-label fs-13 flex-grow-1" for="grp_m_${m.type}_${m.id}">
                            <div class="fw-semibold text-dark">${escapeHtml(m.name)}</div>
                            <small class="text-muted fs-11">${escapeHtml(m.subtitle || '')}</small>
                        </label>
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        const modal = new bootstrap.Modal(document.getElementById('createGroupModal'));
        modal.show();
    }

    function updateGroupSelectedCount() {
        const count = document.querySelectorAll('.group-member-checkbox:checked').length;
        document.getElementById('groupSelectedCount').textContent = `${count} selected`;
    }

    async function handleCreateGroupSubmit(e) {
        e.preventDefault();
        const title = document.getElementById('groupTitleInput').value.trim();
        const selectedCheckboxes = document.querySelectorAll('.group-member-checkbox:checked');

        if (selectedCheckboxes.length === 0) {
            alert('Please select at least 1 member to create a group.');
            return;
        }

        const members = Array.from(selectedCheckboxes).map(cb => ({
            id: cb.value,
            type: cb.getAttribute('data-type'),
            name: cb.getAttribute('data-name')
        }));

        try {
            const res = await fetch("{{ route('chat.create_group') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({ title, members })
            });
            const data = await res.json();
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('createGroupModal')).hide();
                await loadConversations();
                openConversation(data.conversation_id, title, 'group', 'GROUP', 'bg-info text-white');
            } else {
                alert(data.message || 'Could not create group.');
            }
        } catch (err) {
            console.error('Error creating group:', err);
        }
    }

    // ═══ BROADCAST CREATION (Rules 9 & 10) ═══
    function openCreateBroadcastModal() {
        const container = document.getElementById('broadcastRecipientsContainer');
        container.innerHTML = '';
        document.getElementById('broadcastTitleInput').value = '';
        document.getElementById('broadcastSelectedCount').textContent = '0 selected';

        if (!eligibleGroupMembers || eligibleGroupMembers.length === 0) {
            container.innerHTML = '<div class="text-center py-3 text-muted fs-12">No eligible recipients found.</div>';
        } else {
            let html = '';
            eligibleGroupMembers.forEach(m => {
                html += `
                    <div class="form-check d-flex align-items-center gap-2 py-1 border-bottom">
                        <input class="form-check-input broadcast-recipient-checkbox" type="checkbox" value="${m.id}" data-type="${m.type}" data-name="${escapeHtml(m.name)}" id="bc_${m.type}_${m.id}" onchange="updateBroadcastSelectedCount();">
                        <label class="form-check-label fs-13 flex-grow-1" for="bc_${m.type}_${m.id}">
                            <div class="fw-semibold text-dark">${escapeHtml(m.name)}</div>
                            <small class="text-muted fs-11">${escapeHtml(m.subtitle || '')}</small>
                        </label>
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        const modal = new bootstrap.Modal(document.getElementById('createBroadcastModal'));
        modal.show();
    }

    function updateBroadcastSelectedCount() {
        const count = document.querySelectorAll('.broadcast-recipient-checkbox:checked').length;
        document.getElementById('broadcastSelectedCount').textContent = `${count} selected`;
    }

    async function handleCreateBroadcastSubmit(e) {
        e.preventDefault();
        const title = document.getElementById('broadcastTitleInput').value.trim();
        const selectedCheckboxes = document.querySelectorAll('.broadcast-recipient-checkbox:checked');

        if (selectedCheckboxes.length === 0) {
            alert('Please select at least 1 recipient for the broadcast list.');
            return;
        }

        const recipients = Array.from(selectedCheckboxes).map(cb => ({
            id: cb.value,
            type: cb.getAttribute('data-type'),
            name: cb.getAttribute('data-name')
        }));

        try {
            const res = await fetch("{{ route('chat.create_broadcast') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({ title, recipients })
            });
            const data = await res.json();
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('createBroadcastModal')).hide();
                await loadConversations();
                openConversation(data.conversation_id, '📢 ' + title, 'broadcast', 'BROADCAST', 'bg-warning text-dark');
            } else {
                alert(data.message || 'Could not create broadcast list.');
            }
        } catch (err) {
            console.error('Error creating broadcast list:', err);
        }
    }

    // ═══ ATTACHMENT HANDLING ═══
    function handleFileSelected(e) {
        const file = e.target.files[0];
        if (!file) return;

        const previewBar = document.getElementById('attachmentPreviewBar');
        const fileNameEl = document.getElementById('attachedFileName');
        fileNameEl.textContent = `${file.name} (${formatBytes(file.size)})`;
        previewBar.style.display = 'flex';
    }

    function clearAttachment() {
        document.getElementById('chatFileInput').value = '';
        document.getElementById('attachmentPreviewBar').style.display = 'none';
    }

    function updateUnreadBadge(total) {
        const badge = document.getElementById('unreadTotalBadge');
        if (total > 0) {
            badge.textContent = total;
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }
    }

    function backToSidebar() {
        document.body.classList.remove('show-chat-pane');
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.toString().replace(/[&<>"']/g, m => map[m]);
    }

    function formatBytes(bytes) {
        if (!bytes || bytes === 0) return '';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    function formatMessageTime(m) {
        if (!m) return '';
        if (m.time) return m.time;
        if (m.created_at) {
            try {
                const d = new Date(m.created_at);
                if (!isNaN(d.getTime())) {
                    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
                }
            } catch (e) {}
        }
        return '';
    }

    function formatConversationTime(isoString, fallback) {
        if (!isoString) return fallback || '';
        try {
            const d = new Date(isoString);
            if (isNaN(d.getTime())) return fallback || '';
            const now = new Date();
            const isToday = d.toDateString() === now.toDateString();
            if (isToday) {
                return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
            }
            const yesterday = new Date(now);
            yesterday.setDate(now.getDate() - 1);
            if (d.toDateString() === yesterday.toDateString()) {
                return 'Yesterday';
            }
            return d.toLocaleDateString([], { day: 'numeric', month: 'short' });
        } catch (e) {
            return fallback || '';
        }
    }

    function filterLists(q) {
        if (!q) {
            renderConversations(cachedConversations);
            if (cachedContacts) renderContacts(cachedContacts);
            return;
        }

        const filteredConvs = cachedConversations.filter(c => 
            (c.name && c.name.toLowerCase().includes(q)) || 
            (c.last_message && c.last_message.toLowerCase().includes(q))
        );
        renderConversations(filteredConvs);

        if (cachedContacts) {
            const filteredUsers = (cachedContacts.users || []).filter(u => u.name.toLowerCase().includes(q) || (u.subtitle && u.subtitle.toLowerCase().includes(q)));
            const filteredCompanies = (cachedContacts.companies || []).filter(c => c.name.toLowerCase().includes(q) || (c.subtitle && c.subtitle.toLowerCase().includes(q)));
            const filteredClients = (cachedContacts.clients || []).filter(cl => cl.name.toLowerCase().includes(q) || (cl.subtitle && cl.subtitle.toLowerCase().includes(q)));

            renderContacts({
                bot: cachedContacts.bot,
                users: filteredUsers,
                companies: filteredCompanies,
                clients: filteredClients
            });
        }
    }
</script>

<script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>

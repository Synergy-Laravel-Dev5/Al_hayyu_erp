@extends('layout.master')

@section('title', 'System Notifications')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            {{-- Header --}}
            <div class="py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h4 class="fs-18 fw-semibold m-0"><i class="mdi mdi-bell-outline me-1"></i> Notifications</h4>
                    <p class="text-muted fs-13 mb-0">Stay updated with activities, approvals, and system events.</p>
                </div>
                <div class="d-flex gap-2">
                    <form action="{{ route('notifications.markAllRead') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="mdi mdi-check-all me-1"></i> Mark All as Read
                        </button>
                    </form>
                </div>
            </div>

            {{-- Notifications List --}}
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse ($notifications as $notification)
                            <a href="{{ route('notifications.read', $notification->id) }}"
                               class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-3 {{ !$notification->is_read ? 'bg-light bg-opacity-75' : '' }}"
                               style="transition: background 0.2s;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width: 44px; height: 44px; background: {{ $notification->type === 'success' ? '#dcfce7' : ($notification->type === 'danger' ? '#fee2e2' : ($notification->type === 'warning' ? '#fef3c7' : '#e0e7ff')) }}; color: {{ $notification->type === 'success' ? '#16a34a' : ($notification->type === 'danger' ? '#dc2626' : ($notification->type === 'warning' ? '#d97706' : '#4f46e5')) }}; font-size: 20px;">
                                    <i class="mdi {{ $notification->icon ?? 'mdi-bell' }}"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="mb-0 fw-semibold {{ !$notification->is_read ? 'text-primary' : 'text-dark' }}" style="font-size: 14.5px;">
                                            {{ $notification->title }}
                                            @if(!$notification->is_read)
                                                <span class="badge bg-primary rounded-pill ms-1" style="font-size: 9px; vertical-align: middle;">NEW</span>
                                            @endif
                                        </h6>
                                        <small class="text-muted fs-12">{{ $notification->created_at->diffForHumans() }}</small>
                                    </div>
                                    <p class="mb-0 text-muted fs-13" style="line-height: 1.4;">
                                        {{ $notification->message }}
                                    </p>
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-5">
                                <div class="text-muted mb-2" style="font-size: 40px;">
                                    <i class="mdi mdi-bell-off-outline"></i>
                                </div>
                                <h5 class="text-muted fw-normal">No notifications yet.</h5>
                                <p class="text-muted fs-13">You are completely up to date!</p>
                            </div>
                        @endforelse
                    </div>
                </div>
                @if($notifications->hasPages())
                    <div class="card-footer bg-white border-top p-3">
                        {{ $notifications->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
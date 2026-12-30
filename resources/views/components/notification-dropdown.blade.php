@php
    $notificationUser = auth()->user();

    $notificationRoutePrefix = request()->routeIs('admin.*')
        ? 'admin.'
        : (request()->routeIs('agent.*') ? 'agent.' : '');

    $notificationItems = $notificationUser
        ? $notificationUser->notifications()->latest()->limit(5)->get()
        : collect();

    $notificationUnreadCount = $notificationUser
        ? $notificationUser->unreadNotifications()->count()
        : 0;

    $notificationHistoryRoute = $notificationRoutePrefix . 'notifications';
    $notificationReadAllRoute = $notificationRoutePrefix . 'notifications.read-all';
    $notificationReadRoute = $notificationRoutePrefix . 'notifications.read';
@endphp

<div class="relative" id="notificationContainer">
    <button
        id="notificationButton"
        type="button"
        aria-label="Notifications"
        aria-haspopup="true"
        aria-expanded="false"
        aria-controls="notificationDropdown"
        class="relative flex h-11 w-11 items-center justify-center rounded-xl border border-transparent text-slate-600 transition hover:border-slate-200 hover:bg-slate-50"
    >
        <i data-lucide="bell" class="h-5 w-5"></i>

        @if($notificationUnreadCount > 0)
            <span
                id="notificationBadge"
                class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-white"
            >
                {{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}
            </span>
        @endif
    </button>

    <div
        id="notificationDropdown"
        class="absolute right-0 top-full z-[100] hidden w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-slate-100 p-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Notifications</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $notificationUnreadCount }} unread notification{{ $notificationUnreadCount === 1 ? '' : 's' }}
                </p>
            </div>

            @if($notificationUnreadCount > 0)
                <form method="POST" action="{{ route($notificationReadAllRoute) }}">
                    @csrf
                    <button
                        type="submit"
                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-700"
                    >
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100">
            @forelse($notificationItems as $notification)
                @php
                    $notificationData = is_array($notification->data)
                        ? $notification->data
                        : [];

                    $notificationTitle = $notificationData['title'] ?? 'Notification';
                    $notificationMessage = $notificationData['message'] ?? 'You have a new update.';
                    $notificationType = $notificationData['type'] ?? 'info';
                @endphp

                <div class="p-4 {{ $notification->read_at ? 'bg-white' : 'bg-indigo-50/60' }}">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $notification->read_at ? 'bg-slate-100 text-slate-500' : 'bg-indigo-100 text-indigo-600' }}">
                            <i data-lucide="bell-ring" class="h-4 w-4"></i>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $notificationTitle }}
                                </p>

                                @unless($notification->read_at)
                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-indigo-600" title="Unread"></span>
                                @endunless
                            </div>

                            <p class="mt-1 text-xs leading-5 text-slate-600">
                                {{ $notificationMessage }}
                            </p>

                            <div class="mt-2 flex items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-400">
                                    {{ $notification->created_at?->diffForHumans() }}
                                </span>

                                @unless($notification->read_at)
                                    <form method="POST" action="{{ route($notificationReadRoute, $notification->id) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="text-[11px] font-semibold text-indigo-600 hover:underline"
                                        >
                                            Mark as read
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-8 text-center">
                    <i data-lucide="bell-off" class="mx-auto h-8 w-8 text-slate-300"></i>
                    <p class="mt-3 text-sm font-semibold text-slate-700">No notifications yet</p>
                    <p class="mt-1 text-xs text-slate-500">New account and transaction updates will appear here.</p>
                </div>
            @endforelse
        </div>

        <div class="border-t border-slate-100 p-3 text-center">
            <a
                href="{{ route($notificationHistoryRoute) }}"
                class="text-sm font-semibold text-indigo-600 hover:text-indigo-700"
            >
                View all notifications
            </a>
        </div>
    </div>
</div>

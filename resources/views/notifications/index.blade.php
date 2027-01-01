@extends($routePrefix === 'admin.' ? 'layouts.admin' : ($routePrefix === 'agent.' ? 'layouts.agent' : 'layouts.customer'))

@section('content')

<div class="min-h-screen bg-slate-50 py-8">

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

        {{-- Back Button --}}
        <div class="mb-6">
            <a
                href="{{ route($dashboardRoute) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>

                Back to Dashboard
            </a>
        </div>

        {{-- Header --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                        <i data-lucide="bell" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">
                            Notifications
                        </h1>

                        <p class="text-sm text-slate-500">
                            Stay updated with your account activities.
                        </p>
                    </div>

                </div>
            </div>

            @if(auth()->user()->unreadNotifications()->exists())

                <form
                    method="POST"
                    action="{{ route($routePrefix . 'notifications.read-all') }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        <i data-lucide="check-check" class="h-4 w-4"></i>

                        Mark All as Read
                    </button>
                </form>

            @endif

        </div>


        {{-- Success Message --}}
        @if(session('success'))

            <div class="mb-5 rounded-2xl border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-700">
                {{ session('success') }}
            </div>

        @endif


        {{-- Notifications --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            @forelse($notifications as $notification)

                <div
                    class="border-b border-slate-100 p-5 transition last:border-b-0
                    {{ is_null($notification->read_at) ? 'bg-indigo-50/40' : 'bg-white' }}"
                >

                    <div class="flex gap-4">

                        {{-- Icon --}}
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                            {{ is_null($notification->read_at)
                                ? 'bg-indigo-100 text-indigo-600'
                                : 'bg-slate-100 text-slate-500' }}"
                        >
                            <i
                                data-lucide="bell"
                                class="h-5 w-5"
                            ></i>
                        </div>


                        {{-- Content --}}
                        <div class="min-w-0 flex-1">

                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">

                                <div>

                                    <h3 class="font-semibold text-slate-900">
                                        {{ $notification->data['title'] ?? 'Notification' }}
                                    </h3>

                                    <p class="mt-1 text-sm leading-6 text-slate-600">
                                        {{ $notification->data['message'] ?? '' }}
                                    </p>

                                </div>

                                @if(is_null($notification->read_at))

                                    <span class="inline-flex w-fit rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                        New
                                    </span>

                                @endif

                            </div>


                            <div class="mt-3 flex flex-wrap items-center gap-3">

                                <span class="text-xs text-slate-400">
                                    {{ $notification->created_at->diffForHumans() }}
                                </span>


                                @if(is_null($notification->read_at))

                                    <form
                                        method="POST"
                                        action="{{ route($routePrefix . 'notifications.read', $notification->id) }}"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                        >
                                            Mark as read
                                        </button>
                                    </form>

                                @endif


                                <form
                                    method="POST"
                                    action="{{ route($routePrefix . 'notifications.destroy', $notification->id) }}"
                                    onsubmit="return confirm('Delete this notification?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="text-xs font-semibold text-red-600 hover:text-red-800"
                                    >
                                        Delete
                                    </button>
                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            @empty

                <div class="px-6 py-16 text-center">

                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="bell-off" class="h-7 w-7"></i>
                    </div>

                    <h3 class="font-semibold text-slate-900">
                        No notifications
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        You don't have any notifications yet.
                    </p>

                </div>

            @endforelse

        </div>


        {{-- Pagination --}}
        @if($notifications->hasPages())

            <div class="mt-6">
                {{ $notifications->links() }}
            </div>

        @endif

    </div>

</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

@endsection
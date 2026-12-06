<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Pusat Notifikasi</h1>
                <p class="mt-1 text-sm text-muted">Belum dibaca: {{ $unreadCount }}</p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <x-secondary-button type="submit">
                        Tandai Semua Dibaca
                    </x-secondary-button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-6">
        @if (session('success'))
            <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
        @endif

        <x-ui.card>
            @if ($notifications->isEmpty())
                <x-ui.empty-state icon="bell" title="Belum ada notifikasi" message="Belum ada notifikasi untuk akun Anda." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($notifications as $item)
                        @php
                            $data = $item->data;
                            $isUnread = $item->read_at === null;
                        @endphp
                        <li class="p-5 {{ $isUnread ? 'bg-brand-50/40' : 'bg-white' }}">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-ink">
                                            {{ $data['title'] ?? 'Notifikasi Sistem' }}
                                        </span>
                                        <x-ui.badge :tone="$isUnread ? 'info' : 'neutral'">
                                            {{ $isUnread ? 'Belum dibaca' : 'Dibaca' }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="text-sm text-muted">
                                        {{ $data['message'] ?? '' }}
                                    </p>
                                    <p class="text-xs text-muted">
                                        {{ $item->created_at?->format('d/m/Y H:i') }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if (! empty($data['action_url']))
                                        <form method="POST" action="{{ route('notifications.read', $item->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="open" value="1">
                                            <x-primary-button>
                                                Buka Halaman
                                            </x-primary-button>
                                        </form>
                                    @endif

                                    @if ($isUnread)
                                        <form method="POST" action="{{ route('notifications.read', $item->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-secondary-button type="submit">
                                                Tandai Dibaca
                                            </x-secondary-button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($notifications->hasPages())
                    <div class="border-t border-line px-6 py-4">
                        {{ $notifications->links() }}
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
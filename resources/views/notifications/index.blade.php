<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Pusat Notifikasi
                </h2>
                <p class="mt-1 text-xs text-gray-500">
                    Belum dibaca: {{ $unreadCount }}
                </p>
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

    <div class="py-12">
        <div class="max-w-5xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                @if ($notifications->isEmpty())
                    <p class="p-6 text-sm text-gray-600">
                        Belum ada notifikasi untuk akun Anda.
                    </p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach ($notifications as $item)
                            @php
                                $data = $item->data;
                                $isUnread = $item->read_at === null;
                            @endphp
                            <li class="p-6 {{ $isUnread ? 'bg-indigo-50/40' : 'bg-white' }}">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-gray-900">
                                                {{ $data['title'] ?? 'Notifikasi Sistem' }}
                                            </span>
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isUnread ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $isUnread ? 'Belum dibaca' : 'Dibaca' }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-700">
                                            {{ $data['message'] ?? '' }}
                                        </p>
                                        <p class="text-xs text-gray-500">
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
                        <div class="border-t border-gray-200 px-6 py-4">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Nội dung đã ẩn</h2>
    </x-slot>

    <main class="mx-auto max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-800/60 dark:bg-amber-950/30">
            <p class="text-sm font-bold text-amber-900 dark:text-amber-200">{{ $label }} đã bị ẩn</p>
            <p class="mt-2 text-sm text-amber-900 dark:text-amber-100">
                <span class="font-semibold">{{ $reasonIsModeratorProvided ? 'Lý do ẩn:' : 'Lý do ghi trong nhật ký:' }}</span>
                {{ $withdrawalReason ?: 'Lý do chưa được ghi lại cho nội dung cũ.' }}
            </p>
            @if($withdrawalReason && !$reasonIsModeratorProvided)
                <p class="mt-1 text-xs text-amber-800 dark:text-amber-200">Nhật ký cũ chưa phân biệt lý do báo cáo với lý do thu hồi.</p>
            @endif
        </section>

        <article class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            @if($content instanceof \App\Models\Book && $content->image_path)
                <img
                    src="{{ asset('storage/' . $content->image_path) }}"
                    alt="Ảnh sách {{ $content->title }}"
                    class="max-h-96 w-full rounded-xl object-contain"
                >
            @endif

            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Tác giả: {{ $content instanceof \App\Models\DirectMessage ? $content->sender?->name : $content->user?->name }}
                </p>
            </div>

            <div class="whitespace-pre-wrap break-words text-sm leading-7 text-gray-700 dark:text-gray-200">{{ $content instanceof \App\Models\Book ? ($content->description ?: 'Không có mô tả.') : $content->body }}</div>

            <a
                href="{{ auth()->user()->isModerator() ? route('moderation') : route('notifications.index') }}"
                class="inline-flex rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-blue-950/40"
            >
                {{ auth()->user()->isModerator() ? 'Quay lại kiểm duyệt' : 'Quay lại thông báo' }}
            </a>
        </article>
    </main>
</x-app-layout>

@props(['user', 'time' => null, 'action' => null, 'isAnonymous' => false, 'canSeeAuthor' => false])

@php
    $details = collect([$user?->academic_title, $user?->study_year, $user?->class_name])->filter()->join(' · ');
@endphp

@if($isAnonymous && !$canSeeAuthor)
    <div {{ $attributes->merge(['class' => 'flex items-center gap-2 text-xs text-gray-500 flex-wrap']) }}>
        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 font-bold text-[11px]" title="Người dùng ẩn danh">
            ?
        </span>
        <span class="font-semibold text-gray-600 dark:text-gray-300">Sinh viên ẩn danh</span>
        <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">Ẩn danh</span>
        @if($action)
            <span class="text-gray-400">·</span><span>{{ $action }}</span>
        @endif
        @if($time)
            <span class="text-gray-400">·</span><span>{{ $time }}</span>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'flex items-center gap-2 text-xs text-gray-500 flex-wrap']) }}>
        <x-user-avatar :user="$user" size="w-7 h-7" text-size="text-[11px]" />
        @if($user)
            <a href="{{ route('users.show', $user) }}" class="font-semibold text-gray-800 dark:text-gray-200 hover:text-blue-600">
                {{ $user->name }}
            </a>
            @if($isAnonymous)
                <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-medium bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300" title="Bài viết được đăng dưới dạng ẩn danh với sinh viên khác">
                    Đăng ẩn danh
                </span>
            @endif
            <x-user-role-badge :user="$user" />
            @if($details)
                <span class="text-gray-500">{{ $details }}</span>
            @endif
            <span class="text-gray-400">({{ $user->display_reputation ?? 0 }} điểm)</span>
        @endif
        @if($action)
            <span class="text-gray-400">·</span><span>{{ $action }}</span>
        @endif
        @if($time)
            <span class="text-gray-400">·</span><span>{{ $time }}</span>
        @endif
    </div>
@endif

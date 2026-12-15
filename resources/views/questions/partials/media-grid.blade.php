@php
  $items = $media ?? collect();
  $gridClass = $gridClass ?? 'question-media-grid';
  $isFeedCard = $isFeedCard ?? false;
@endphp

@foreach($items as $attachment)
  @if($attachment->is_video)
    <video @if(!$isFeedCard) class="question-media-grid__video" @endif controls preload="metadata">
      <source src="{{ asset('storage/' . $attachment->path) }}" type="{{ $attachment->mime_type }}">
      Trình duyệt của bạn không hỗ trợ phát video.
    </video>
  @elseif($attachment->is_image)
    <a @if(!$isFeedCard) class="question-media-grid__image" @endif href="{{ asset('storage/' . $attachment->path) }}" data-image-viewer data-image-download="{{ $attachment->display_name }}" aria-label="Mở ảnh đính kèm">
      <img src="{{ asset('storage/' . $attachment->path) }}" alt="Ảnh đính kèm của bài viết" loading="lazy">
    </a>
  @else
    <a
      href="{{ asset('storage/' . $attachment->path) }}"
      download="{{ $attachment->display_name }}"
      target="_blank"
      rel="noopener noreferrer"
      class="flex items-center gap-2.5 rounded-xl border border-blue-200 bg-blue-50/70 px-3.5 py-2.5 text-xs font-semibold text-blue-800 transition hover:border-blue-300 hover:bg-blue-100/80 dark:border-blue-800/60 dark:bg-blue-950/40 dark:text-blue-200"
    >
      <span class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-600 px-2 py-1 text-[10px] font-extrabold uppercase text-white">
        {{ strtoupper(pathinfo($attachment->display_name, PATHINFO_EXTENSION) ?: 'FILE') }}
      </span>
      <span class="min-w-0 truncate">{{ $attachment->display_name }}</span>
      <span class="ml-auto shrink-0 text-[11px] text-blue-600 dark:text-blue-300">Tải về ↓</span>
    </a>
  @endif
@endforeach

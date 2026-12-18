<x-app-layout>
  <x-slot name="header">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-4">
      <div>
        <p class="text-xs font-semibold uppercase tracking-[.18em] text-blue-600">Cộng đồng học thuật</p>
        <h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">Chỉnh sửa bài viết</h2>
      </div>
      <a href="{{ route('questions.show', $question) }}" class="rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2 text-sm font-semibold text-gray-600 dark:text-gray-300 transition hover:border-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white">
        Hủy và quay lại bài viết
      </a>
    </div>
  </x-slot>

  <div class="question-editor min-h-[calc(100vh-12rem)] px-4 py-8 sm:px-6">
    <div class="mx-auto max-w-5xl">
      <div class="mx-auto max-w-3xl">
        @if($errors->any())
          <div class="mb-5 rounded-2xl border border-red-200 bg-red-50/95 dark:bg-red-950/40 p-4 text-sm text-red-700 dark:text-red-300 shadow-sm" role="alert">
            <p class="mb-1 font-bold">Chưa thể lưu thay đổi</p>
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
          </div>
        @endif

        <form method="POST" action="{{ route('questions.update', $question) }}" enctype="multipart/form-data" novalidate class="question-composer space-y-5">
          @csrf
          @method('PUT')

          <div class="question-composer__intro">
            <span class="question-composer__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <div>
              <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Cập nhật nội dung bài viết</h3>
              <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Bạn có thể chỉnh sửa tiêu đề, nội dung, phân loại môn học và tệp đính kèm.</p>
            </div>
          </div>

          <fieldset>
            <legend class="question-field-label">Loại bài viết</legend>
            <div class="grid gap-3 sm:grid-cols-2">
              <label class="post-type-option">
                <input type="radio" name="post_type" value="question" @checked(old('post_type', $question->post_type) === 'question') required>
                <span class="post-type-option__content">
                  <span class="post-type-option__title">Thắc mắc</span>
                  <span class="post-type-option__description">Đặt câu hỏi và nhận câu trả lời từ cộng đồng.</span>
                </span>
              </label>
              <label class="post-type-option">
                <input type="radio" name="post_type" value="share" @checked(old('post_type', $question->post_type) === 'share') required>
                <span class="post-type-option__content">
                  <span class="post-type-option__title">Chia sẻ</span>
                  <span class="post-type-option__description">Chia sẻ kiến thức, kinh nghiệm hoặc tài liệu.</span>
                </span>
              </label>
            </div>
            <x-input-error :messages="$errors->get('post_type')" class="mt-2" />
          </fieldset>

          <div>
            <label for="question-title" class="question-field-label">Tiêu đề bài viết</label>
            <input id="question-title" name="title" value="{{ old('title', $question->title) }}" required placeholder="Ví dụ: Cách khắc phục lỗi kết nối MySQL trong Laravel?" class="question-field question-field--title">
            <x-input-error :messages="$errors->get('title')" class="mt-2" />
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="question-field-label">Môn học <span class="font-normal text-gray-400">(không bắt buộc)</span></label>
              <x-subject-picker name="subject_id" :selected="old('subject_id', $question->subject_id)" :grouped-subjects="$groupedSubjects ?? collect()" :subjects="$subjects ?? collect()" />
            </div>
            <div>
              <label for="question-tags" class="question-field-label">Thẻ chủ đề</label>
              <input id="question-tags" name="tags" value="{{ old('tags', $tags) }}" placeholder="php, sql, thuật toán" class="question-field">
              <p class="mt-1.5 text-xs text-gray-500">Các thẻ cách nhau bằng dấu phẩy, tối đa 5 thẻ.</p>
            </div>
          </div>

          <div>
            <label for="question-body" class="question-field-label">Nội dung chi tiết</label>
            <textarea id="question-body" name="body" rows="11" required placeholder="Mô tả chi tiết nội dung (hỗ trợ Markdown và khối mã ```)" class="question-field question-field--body">{{ old('body', $question->body) }}</textarea>
            <x-input-error :messages="$errors->get('body')" class="mt-2" />
            <p class="mt-1.5 text-xs text-gray-500">Hỗ trợ đầy đủ cú pháp Markdown và khối mã nguồn.</p>
          </div>

          @if($question->media->isNotEmpty())
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/60 p-4">
              <p class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-2">Tệp đính kèm hiện tại (tích chọn để xóa):</p>
              <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($question->media as $media)
                  <label class="relative flex flex-col items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-2.5 cursor-pointer hover:border-red-400 transition">
                    <div class="relative w-full aspect-video rounded overflow-hidden bg-gray-100 dark:bg-gray-800 flex items-center justify-center p-2 text-center">
                      @if($media->is_image)
                        <img src="{{ asset('storage/' . $media->path) }}" alt="" class="w-full h-full object-cover">
                      @elseif($media->is_video)
                        <span class="text-xs font-semibold text-gray-600 dark:text-gray-400">▶ Video</span>
                      @else
                        <span class="text-xs font-semibold text-blue-700 dark:text-blue-300 truncate max-w-full" title="{{ $media->display_name }}">📄 {{ $media->display_name }}</span>
                      @endif
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-red-600 dark:text-red-400 font-medium w-full">
                      <input type="checkbox" name="remove_media_ids[]" value="{{ $media->id }}" class="rounded text-red-600 focus:ring-red-500">
                      <span>Xóa tệp này</span>
                    </div>
                  </label>
                @endforeach
              </div>
            </div>
          @endif

          @include('questions.partials.attachment-picker', [
            'label' => 'Thêm ảnh, video hoặc tệp mới',
            'maxFiles' => 6,
            'existingFiles' => $question->media->count(),
          ])

          <div class="flex flex-col-reverse items-stretch justify-between gap-3 border-t border-gray-200/80 dark:border-gray-700/80 pt-5 sm:flex-row sm:items-center">
            <a href="{{ route('questions.show', $question) }}" class="text-center text-sm font-semibold text-gray-500 hover:text-gray-800 dark:hover:text-gray-300 transition sm:text-left">Hủy chỉnh sửa</a>
            <button type="submit" class="question-submit">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              Lưu thay đổi
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</x-app-layout>

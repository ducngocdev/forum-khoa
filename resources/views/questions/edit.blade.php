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

          <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/50 p-4">
            <label class="flex items-start gap-3 cursor-pointer">
              <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous', $question->is_anonymous)) class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
              <div>
                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                  <span>🎭</span> Đăng bài ẩn danh
                </span>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                  Tên và thông tin của bạn sẽ được ẩn thành "Sinh viên ẩn danh" đối với các bạn học khác. Giảng viên và Ban quản trị vẫn có thể xem danh tính để đảm bảo chuẩn mực cộng đồng.
                </p>
              </div>
            </label>
          </div>

          @if($question->media->isNotEmpty())
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/60 p-4">
              <p class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-2">Tệp đính kèm hiện tại (tích chọn để xóa):</p>
              <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($question->media as $media)
                  <label class="relative flex flex-col items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-2.5 cursor-pointer hover:border-red-400 transition">
                    <div class="relative w-full aspect-video rounded overflow-hidden bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                      @if(str_starts_with($media->mime_type, 'image/'))
                        <img src="{{ asset('storage/' . $media->path) }}" alt="" class="w-full h-full object-cover">
                      @else
                        <span class="text-xs font-semibold text-gray-600 dark:text-gray-400">▶ Video</span>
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

          <div>
            <div class="mb-2 flex items-center justify-between gap-3">
              <div>
                <label for="question-attachments" class="question-field-label mb-0">Thêm ảnh hoặc video mới</label>
                <p class="mt-1 text-xs text-gray-500">Tối đa 6 tệp tổng cộng · ảnh 5 MB/tệp · video 50 MB/tệp</p>
              </div>
              <label for="question-attachments" class="question-media-picker">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3" stroke="currentColor" stroke-width="1.7"/><circle cx="8.5" cy="8.5" r="1.5" fill="currentColor"/><path d="m21 15-5-5L5 21" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Chọn tệp
              </label>
            </div>
            <input id="question-attachments" name="attachments[]" type="file" multiple accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime" class="sr-only">
            <div data-attachment-preview class="question-attachment-preview" aria-live="polite"></div>
          </div>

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

  <script>
    (() => {
      const attachmentInput = document.getElementById('question-attachments');
      const preview = document.querySelector('[data-attachment-preview]');
      attachmentInput.addEventListener('change', () => {
        preview.replaceChildren();
        const files = Array.from(attachmentInput.files || []);
        if (files.length > 6) {
          attachmentInput.setCustomValidity('Bạn chỉ có thể đính kèm tối đa 6 tệp.');
          attachmentInput.reportValidity();
          attachmentInput.value = '';
          return;
        }
        attachmentInput.setCustomValidity('');
        files.forEach((file) => {
          const item = document.createElement('div');
          item.className = 'question-attachment-preview__item';
          if (file.type.startsWith('image/')) {
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = '';
            image.onload = () => URL.revokeObjectURL(image.src);
            item.appendChild(image);
          } else {
            const video = document.createElement('span');
            video.className = 'question-attachment-preview__video';
            video.textContent = '▶ Video';
            item.appendChild(video);
          }
          const name = document.createElement('span');
          name.textContent = file.name;
          name.title = file.name;
          item.appendChild(name);
          preview.appendChild(item);
        });
      });
    })();
  </script>
</x-app-layout>

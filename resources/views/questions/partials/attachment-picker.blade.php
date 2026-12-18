@php
  $pickerLabel = $label ?? 'Ảnh, video hoặc tệp đính kèm';
  $maxFiles = $maxFiles ?? 6;
  $existingFiles = $existingFiles ?? 0;
@endphp

<div>
  <div class="mb-2 flex items-center justify-between gap-3">
    <div>
      <label for="question-attachments" class="question-field-label mb-0">{{ $pickerLabel }}</label>
      <p class="mt-1 text-xs text-gray-500">Tối đa {{ $maxFiles }} tệp tổng cộng · đang có {{ $existingFiles }} · ảnh 5 MB · tài liệu 20 MB · video 50 MB</p>
    </div>
    <label for="question-attachments" class="question-media-picker">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3" stroke="currentColor" stroke-width="1.7"/><circle cx="8.5" cy="8.5" r="1.5" fill="currentColor"/><path d="m21 15-5-5L5 21" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Chọn tệp
    </label>
  </div>
  <input
    id="question-attachments"
    name="attachments[]"
    type="file"
    multiple
    accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime,.m4v,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar,.7z"
    class="sr-only"
  >
  <x-input-error :messages="$errors->get('attachments')" class="mt-2" />
  <x-input-error :messages="collect($errors->get('attachments.*'))->flatten()->all()" class="mt-2" />
  <div data-attachment-preview class="question-attachment-preview" aria-live="polite"></div>
</div>

<script>
  (() => {
    const attachmentInput = document.getElementById('question-attachments');
    const preview = document.querySelector('[data-attachment-preview]');
    if (!attachmentInput || !preview) return;

    const maxFiles = {{ (int) $maxFiles }};
    const existingFiles = {{ (int) $existingFiles }};
    const removalInputs = Array.from(document.querySelectorAll('input[name="remove_media_ids[]"]'));
    const maxNewFiles = () => Math.max(
      0,
      maxFiles - existingFiles + removalInputs.filter((input) => input.checked).length
    );
    let buffer = new DataTransfer();

    const syncInputFiles = () => {
      attachmentInput.files = buffer.files;
    };

    const syncCapacityValidity = (report = false) => {
      const exceedsLimit = buffer.files.length > maxNewFiles();
      attachmentInput.setCustomValidity(
        exceedsLimit ? `Tổng số tệp đính kèm không được vượt quá ${maxFiles} tệp.` : ''
      );
      if (report && exceedsLimit) {
        attachmentInput.reportValidity();
      }
    };

    const renderPreview = () => {
      preview.replaceChildren();
      Array.from(buffer.files).forEach((file, index) => {
        const item = document.createElement('div');
        item.className = 'question-attachment-preview__item relative';

        if (file.type.startsWith('image/')) {
          const image = document.createElement('img');
          image.src = URL.createObjectURL(file);
          image.alt = '';
          image.onload = () => URL.revokeObjectURL(image.src);
          item.appendChild(image);
        } else if (file.type.startsWith('video/')) {
          const video = document.createElement('span');
          video.className = 'question-attachment-preview__video';
          video.textContent = '▶ Video';
          item.appendChild(video);
        } else {
          const badge = document.createElement('span');
          badge.className = 'question-attachment-preview__video';
          const ext = file.name.includes('.') ? file.name.split('.').pop().toUpperCase() : 'TỆP';
          badge.textContent = '📄 ' + ext;
          item.appendChild(badge);
        }

        const name = document.createElement('span');
        name.textContent = file.name;
        name.title = file.name;
        item.appendChild(name);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.setAttribute('aria-label', 'Bỏ tệp ' + file.name);
        removeBtn.textContent = '×';
        removeBtn.className = 'ml-auto rounded-full px-1.5 py-0.5 text-xs font-bold text-red-600 hover:bg-red-50';
        removeBtn.addEventListener('click', () => {
          const next = new DataTransfer();
          Array.from(buffer.files).forEach((f, i) => {
            if (i !== index) next.items.add(f);
          });
          buffer = next;
          syncInputFiles();
          syncCapacityValidity();
          renderPreview();
        });
        item.appendChild(removeBtn);

        preview.appendChild(item);
      });
    };

    attachmentInput.addEventListener('change', () => {
      const incoming = Array.from(attachmentInput.files || []);
      const next = new DataTransfer();
      Array.from(buffer.files).forEach((file) => next.items.add(file));

      let limitReached = false;
      for (const file of incoming) {
        const alreadyAdded = Array.from(next.files).some(
          (f) => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified
        );
        if (!alreadyAdded) {
          if (next.files.length >= maxNewFiles()) {
            limitReached = true;
            break;
          }
          next.items.add(file);
        }
      }

      buffer = next;
      syncInputFiles();
      renderPreview();
      syncCapacityValidity();
      if (limitReached) {
        attachmentInput.setCustomValidity(`Tổng số tệp đính kèm không được vượt quá ${maxFiles} tệp.`);
        attachmentInput.reportValidity();
        attachmentInput.setCustomValidity('');
      }
    });

    removalInputs.forEach((input) => {
      input.addEventListener('change', () => syncCapacityValidity(true));
    });
  })();
</script>

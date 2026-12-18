<x-app-layout>
  <x-slot name="header">
    <h2 class="text-xl font-semibold text-gray-800">Khiếu nại nội dung bị ẩn</h2>
  </x-slot>

  <div class="mx-auto max-w-4xl space-y-6 px-4 py-8">
    @if(session('status'))
      <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        {{ session('status') }}
      </div>
    @endif
    @if($errors->any())
      <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        {{ $errors->first() }}
      </div>
    @endif

    <section class="space-y-3">
      <h3 class="text-lg font-semibold">Nội dung bạn có thể khiếu nại</h3>
      @forelse($items as $entry)
        <article class="space-y-3 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $entry['label'] }} · bị ẩn {{ $entry['item']->updated_at->diffForHumans() }}</div>
          <p class="break-words text-sm text-gray-800">{{ \Illuminate\Support\Str::limit($entry['text'], 240) }}</p>
          @if($entry['appeal']?->status === 'pending')
            <p class="text-sm font-medium text-amber-700">Khiếu nại đang chờ moderator khác xem xét.</p>
          @else
            <form method="POST" action="{{ route('appeals.store') }}" class="space-y-2">
              @csrf
              <input type="hidden" name="type" value="{{ $entry['type'] }}">
              <input type="hidden" name="id" value="{{ $entry['item']->id }}">
              <label for="appeal-reason-{{ $entry['type'] }}-{{ $entry['item']->id }}" class="block text-sm font-medium text-gray-700">Giải thích vì sao quyết định ẩn cần được xem xét lại</label>
              <textarea id="appeal-reason-{{ $entry['type'] }}-{{ $entry['item']->id }}" name="reason" minlength="10" maxlength="2000" required rows="3" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('reason') }}</textarea>
              <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Gửi khiếu nại</button>
            </form>
          @endif
        </article>
      @empty
        <p class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-sm text-gray-600">Không có nội dung bị ẩn nào đủ điều kiện khiếu nại.</p>
      @endforelse
    </section>

    <section class="space-y-3">
      <h3 class="text-lg font-semibold">Lịch sử khiếu nại</h3>
      @forelse($appeals as $appeal)
        <article class="rounded-xl border border-gray-200 bg-white p-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-sm font-semibold">{{ class_basename($appeal->appealable_type) }} #{{ $appeal->appealable_id }}</span>
            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold">{{ $appeal->status === 'pending' ? 'Đang chờ' : ($appeal->status === 'approved' ? 'Đã chấp nhận' : 'Đã từ chối') }}</span>
          </div>
          <p class="mt-2 whitespace-pre-wrap text-sm text-gray-700">{{ $appeal->reason }}</p>
          @if($appeal->decision_reason)
            <p class="mt-2 border-t pt-2 text-sm text-gray-600">Phản hồi: {{ $appeal->decision_reason }}</p>
          @endif
        </article>
      @empty
        <p class="text-sm text-gray-500">Bạn chưa gửi khiếu nại nào.</p>
      @endforelse
      {{ $appeals->links() }}
    </section>
  </div>
</x-app-layout>

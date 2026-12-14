<x-app-layout>
  <x-slot name="header"><h2 class="text-xl font-semibold">Kiểm duyệt & Khôi phục nội dung</h2></x-slot>
  <div class="max-w-5xl mx-auto py-6 px-4 space-y-6">
    @if(session('status'))
      <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        {{ session('status') }}
      </div>
    @endif

    <section class="space-y-3 rounded-2xl border border-gray-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="text-lg font-semibold">Báo cáo chờ xử lý</h3>
      @forelse($reports as $r)
        <div data-report-id="{{ $r->id }}" class="bg-white border rounded-lg p-4 space-y-2 shadow-xs">
          <div class="text-sm text-gray-500">{{ class_basename($r->reportable_type) }} · báo cáo bởi {{ $r->reporter->name }} · lý do: {{ $r->reason }}</div>
          @if($r->reportable)
            @if($r->reportable instanceof \App\Models\DirectMessage)
              <pre class="whitespace-pre-wrap break-words rounded bg-gray-50 p-2 text-sm">{{ $r->reportable->body }}</pre>
            @else
              <div>{{ \Illuminate\Support\Str::limit($r->reportable->title ?? $r->reportable->body, 200) }}</div>
            @endif
            <div class="text-sm text-gray-500">Tác giả: {{ $r->reportable->user->name }}</div>
          @else <div class="text-gray-500">Nội dung đã bị xóa.</div> @endif
          <div class="flex gap-2">
            <form method="POST" action="{{ route('moderation.hide', $r) }}">@csrf<button class="px-3 py-1.5 bg-red-600 text-white rounded text-xs font-semibold">{{ $r->reportable instanceof \App\Models\DirectMessage ? 'Ẩn tin nhắn' : 'Ẩn nội dung (−20 điểm tác giả)' }}</button></form>
            <form method="POST" action="{{ route('moderation.dismiss', $r) }}">@csrf<button class="px-3 py-1.5 border rounded text-xs font-semibold">Bỏ qua</button></form>
          </div>
        </div>
      @empty <p class="text-sm text-gray-600">Không có báo cáo nào đang chờ xử lý.</p> @endforelse
      {{ $reports->links() }}
    </section>

    <section class="space-y-3 rounded-2xl border border-gray-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="text-lg font-semibold">Khiếu nại chờ xử lý</h3>
      @forelse($appeals as $appeal)
        <article class="space-y-3 rounded-xl border border-amber-200 bg-white p-4 shadow-xs" data-appeal-id="{{ $appeal->id }}">
          <div class="text-sm text-gray-500">
            Khiếu nại bởi {{ $appeal->user?->name ?? 'Tài khoản đã xóa' }} ·
            quyết định ban đầu bởi {{ $appeal->moderationLog?->actor?->name ?? 'người kiểm duyệt không còn tồn tại' }}
          </div>
          <div class="rounded bg-gray-50 p-3 text-sm text-gray-800">
            {{ $appeal->appealable instanceof \App\Models\Question ? $appeal->appealable->title : ($appeal->appealable->body ?? 'Nội dung đã bị xóa') }}
          </div>
          <p class="whitespace-pre-wrap text-sm text-gray-700">{{ $appeal->reason }}</p>
          <div class="grid gap-3 md:grid-cols-2">
            <form method="POST" action="{{ route('moderation.appeals.approve', $appeal) }}" class="space-y-2">
              @csrf
              <label for="approve-reason-{{ $appeal->id }}" class="block text-xs font-semibold text-emerald-700">Lý do chấp nhận</label>
              <textarea id="approve-reason-{{ $appeal->id }}" name="decision_reason" required minlength="10" maxlength="2000" rows="2" class="w-full rounded border-gray-300 text-sm"></textarea>
              <button class="rounded bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Chấp nhận, khôi phục và hoàn điểm</button>
            </form>
            <form method="POST" action="{{ route('moderation.appeals.reject', $appeal) }}" class="space-y-2">
              @csrf
              <label for="reject-reason-{{ $appeal->id }}" class="block text-xs font-semibold text-red-700">Lý do từ chối</label>
              <textarea id="reject-reason-{{ $appeal->id }}" name="decision_reason" required minlength="10" maxlength="2000" rows="2" class="w-full rounded border-gray-300 text-sm"></textarea>
              <button class="rounded border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Từ chối khiếu nại</button>
            </form>
          </div>
        </article>
      @empty
        <p class="text-sm text-gray-600">Không có khiếu nại nào đang chờ xử lý.</p>
      @endforelse
      {{ $appeals->links() }}
    </section>

    <section class="space-y-3 rounded-2xl border border-gray-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="text-lg font-semibold">Bài đã thu hồi</h3>
      @php
        $hiddenItems = collect()
          ->merge(($hiddenQuestions ?? collect())->map(fn ($q) => ['type' => 'question', 'label' => 'Bài viết', 'item' => $q, 'text' => $q->title]))
          ->merge(($hiddenAnswers ?? collect())->map(fn ($a) => ['type' => 'answer', 'label' => 'Câu trả lời', 'item' => $a, 'text' => $a->body]))
          ->merge(($hiddenComments ?? collect())->map(fn ($c) => ['type' => 'comment', 'label' => 'Bình luận', 'item' => $c, 'text' => $c->body]))
          ->merge(($hiddenMessages ?? collect())->map(fn ($m) => ['type' => 'message', 'label' => 'Tin nhắn riêng', 'item' => $m, 'text' => $m->body]));
      @endphp
      @forelse($hiddenItems as $entry)
        <div class="bg-white border rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
          <div class="min-w-0">
            <div class="text-xs text-gray-500">
              <span class="font-semibold text-gray-700">{{ $entry['label'] }}</span> ·
              Tác giả: {{ $entry['item']->user?->name ?? 'N/A' }} ·
              Thu hồi lúc {{ $entry['item']->updated_at?->diffForHumans() }}
            </div>
            <div class="text-sm text-gray-800 mt-1 break-words">{{ \Illuminate\Support\Str::limit($entry['text'], 160) }}</div>
          </div>
          <div class="flex shrink-0 flex-wrap gap-2">
            <form method="POST" action="{{ route('moderation.restore', ['type' => $entry['type'], 'id' => $entry['item']->id]) }}">
              @csrf
              <button class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">Khôi phục</button>
            </form>
            @if($entry['type'] === 'question')
              <form method="POST" action="{{ route('moderation.questions.destroy', $entry['item']) }}" onsubmit="return confirm('Xóa vĩnh viễn bài đã thu hồi này cùng câu trả lời và bình luận?');">
                @csrf
                @method('DELETE')
                <button class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100">Xóa vĩnh viễn</button>
              </form>
            @endif
          </div>
        </div>
      @empty
        <p class="text-sm text-gray-600">Hiện không có bài đã thu hồi.</p>
      @endforelse
    </section>

    <section class="space-y-3 rounded-2xl border border-gray-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="text-lg font-semibold">Phiếu bầu nghi vấn (không được tính điểm uy tín)</h3>
      @php($suspicionReasonLabels = [
        'author_concentration' => 'Tài khoản dồn nhiều phiếu cho cùng một tác giả trong 24 giờ.',
        'rapid_burst' => 'Tài khoản bỏ phiếu với tốc độ bất thường trong một phút.',
        'reciprocal_voting' => 'Hai tài khoản có phiếu tích cực qua lại trong 24 giờ.',
        'legacy_flagged' => 'Phiếu đã bị đánh dấu nghi vấn trước khi lưu lý do chi tiết.',
      ])
      @forelse($suspicious as $v)
        @php($author = optional($v->votable)->user)
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-300">
          {{ $v->user->name }} {{ $v->value > 0 ? 'bầu lên' : 'bầu xuống' }}
          @if($author){{ $author->name }}@else tác giả không còn tồn tại @endif
          · {{ $v->updated_at->diffForHumans() }}
          @foreach($v->suspicion_reasons ?? [] as $reason)
            <p class="mt-1 text-xs text-amber-700">{{ $suspicionReasonLabels[$reason] ?? 'Phiếu có dấu hiệu bất thường.' }}</p>
          @endforeach
        </div>
      @empty
        <p class="text-sm text-gray-600">Không có phiếu bầu nghi vấn.</p>
      @endforelse
    </section>

    <section class="space-y-3 rounded-2xl border border-gray-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="text-lg font-semibold">Nhật ký kiểm duyệt (Audit Log)</h3>
      <div class="divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white text-sm dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-900/50">
        @forelse($auditLogs ?? collect() as $log)
          <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
            <div>
              <span class="font-semibold text-gray-900">{{ $log->actor?->name ?? 'Hệ thống' }}</span>
              <span class="text-gray-600">— {{ $log->action }}</span>
              @if($log->target_label)
                <span class="font-medium text-blue-700">({{ $log->target_label }})</span>
              @endif
              @if($log->reason)
                <span class="text-gray-500">· Lý do: {{ $log->reason }}</span>
              @endif
            </div>
            <span class="text-xs text-gray-400 whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</span>
          </div>
        @empty
          <p class="p-4 text-xs text-gray-400 text-center">Chưa có nhật ký kiểm duyệt.</p>
        @endforelse
      </div>
    </section>
  </div>
</x-app-layout>

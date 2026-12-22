<x-app-layout>
  <x-slot name="header"><h2 class="text-xl font-semibold">Kiểm duyệt & Khôi phục nội dung</h2></x-slot>
  <div class="max-w-7xl mx-auto py-6 px-4 space-y-6">
    @if(session('status'))
      <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        {{ session('status') }}
      </div>
    @endif
    @if(session('error'))
      <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        {{ session('error') }}
      </div>
    @endif

    <div class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <section class="flex min-w-0 flex-col gap-3 rounded-2xl border border-blue-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-base font-semibold text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">Báo cáo chờ xử lý</h3>
      <div class="space-y-2">
      @forelse($reports as $r)
        <div data-report-id="{{ $r->id }}" class="min-w-0 space-y-2 rounded-lg border border-gray-200 bg-white p-3 shadow-xs dark:border-gray-700 dark:bg-gray-900">
          <div class="text-sm text-gray-500">{{ class_basename($r->reportable_type) }} · báo cáo bởi {{ $r->reporter->name }} · lý do: {{ $r->reason }}</div>
          @if($r->reportable)
            @if($r->reportable instanceof \App\Models\DirectMessage)
              <pre class="whitespace-pre-wrap break-words rounded bg-gray-50 p-2 text-sm">{{ $r->reportable->body }}</pre>
            @else
              <div>{{ \Illuminate\Support\Str::limit($r->reportable->title ?? $r->reportable->body, 200) }}</div>
            @endif
            <div class="text-sm text-gray-500">Tác giả: {{ $r->reportable->user->name }}</div>
            @php
              $reportTargetUrl = \App\Support\Forum::isHiddenContent($r->reportable)
                ? route('withdrawn.show', ['type' => \App\Support\Forum::typeFor($r->reportable), 'id' => $r->reportable->getKey()])
                : \App\Support\Forum::contentUrl($r->reportable);
            @endphp
            <a class="inline-flex text-sm font-semibold text-blue-600 hover:underline" href="{{ $reportTargetUrl }}">Xem nội dung để kiểm tra</a>
          @else <div class="text-gray-500">Nội dung đã bị xóa.</div> @endif
          <div class="flex flex-wrap gap-2">
            @if($r->reportable)
              <details class="w-full" @if(old('report_id') == $r->id) open @endif>
                <summary class="inline-flex cursor-pointer rounded bg-red-600 px-3 py-1.5 text-xs font-semibold text-white">
                  {{ $r->reportable instanceof \App\Models\DirectMessage ? 'Ẩn tin nhắn' : ($r->reportable instanceof \App\Models\Book ? 'Ẩn bài đăng sách' : 'Ẩn nội dung') }}
                </summary>
                <form method="POST" action="{{ route('moderation.hide', $r) }}" class="mt-2 w-full space-y-2 rounded border border-red-100 bg-red-50 p-3">@csrf
                  <input type="hidden" name="report_id" value="{{ $r->id }}">
                  <label for="moderation-reason-{{ $r->id }}" class="block text-xs font-semibold text-gray-700">Lý do ẩn</label>
                  <textarea id="moderation-reason-{{ $r->id }}" name="moderation_reason" required minlength="5" maxlength="255" rows="2" class="w-full rounded border-gray-300 text-sm" placeholder="Nhập lý do ẩn nội dung">{{ old('report_id') == $r->id ? old('moderation_reason') : '' }}</textarea>
                  @if(old('report_id') == $r->id)
                    @error('moderation_reason')
                      <p role="alert" class="text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                  @endif
                  <button class="px-3 py-1.5 bg-red-600 text-white rounded text-xs font-semibold">Xác nhận ẩn</button>
                </form>
              </details>
            @endif
            <form method="POST" action="{{ route('moderation.dismiss', $r) }}">@csrf<button class="px-3 py-1.5 border rounded text-xs font-semibold">Bỏ qua</button></form>
          </div>
        </div>
      @empty <p class="text-sm text-gray-600">Không có báo cáo nào đang chờ xử lý.</p> @endforelse
      </div>
      <div class="mt-auto pt-2">{{ $reports->links('vendor.pagination.compact-tailwind') }}</div>
    </section>

    <section class="flex min-w-0 flex-col gap-3 rounded-2xl border border-blue-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-base font-semibold text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">Bài đã thu hồi</h3>
        @if($hiddenItems->total() > 0)
          <form method="POST" action="{{ route('moderation.hidden.destroyAll') }}" onsubmit="return confirm('Xóa vĩnh viễn toàn bộ nội dung đã thu hồi (bài viết, câu trả lời, bình luận, tin nhắn riêng và bài đăng sách)?');">
            @csrf
            @method('DELETE')
            <button class="px-3 py-1.5 rounded-lg border border-red-300 bg-red-600 text-white text-xs font-semibold hover:bg-red-700">Xóa nhanh toàn bộ</button>
          </form>
        @endif
      </div>
      <div class="space-y-2">
      @forelse($hiddenItems as $entry)
        <div class="bg-white border rounded-lg p-4 flex flex-col gap-3 shadow-xs">
          <div class="min-w-0">
            <div class="text-xs text-gray-500">
              <span class="font-semibold text-gray-700">{{ $entry['label'] }}</span> ·
              Tác giả: {{ $entry['item']->user?->name ?? 'N/A' }} ·
              Thu hồi lúc {{ $entry['item']->updated_at?->diffForHumans() }}
            </div>
            <div class="text-sm text-gray-800 mt-1 break-words">{{ \Illuminate\Support\Str::limit($entry['text'], 160) }}</div>
            <div class="text-sm text-gray-600 mt-1 break-words">
              <span class="font-semibold">Lý do thu hồi:</span> {{ $entry['reason'] ?: 'Chưa có lý do được ghi nhận.' }}
            </div>
            <a class="mt-2 inline-flex text-sm font-semibold text-blue-600 hover:underline" href="{{ route('withdrawn.show', ['type' => $entry['type'], 'id' => $entry['item']->id]) }}">Xem nội dung và lý do thu hồi</a>
          </div>
          <div class="flex shrink-0 flex-wrap gap-2">
            <form method="POST" action="{{ route('moderation.restore', ['type' => $entry['type'], 'id' => $entry['item']->id]) }}">
              @csrf
              <button class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">Khôi phục</button>
            </form>
            @php
              $destroyAction = $entry['type'] === 'question'
                ? route('moderation.questions.destroy', $entry['item'])
                : route('moderation.hidden.destroy', ['type' => $entry['type'], 'id' => $entry['item']->id]);
              $confirmMessage = $entry['type'] === 'question'
                ? 'Xóa vĩnh viễn bài đã thu hồi này cùng câu trả lời và bình luận?'
                : 'Xóa vĩnh viễn nội dung đã thu hồi này?';
            @endphp
            <form method="POST" action="{{ $destroyAction }}" onsubmit="return confirm('{{ $confirmMessage }}');">
              @csrf
              @method('DELETE')
              <button class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100">Xóa vĩnh viễn</button>
            </form>
          </div>
        </div>
      @empty
        <p class="text-sm text-gray-600">Hiện không có bài đã thu hồi.</p>
      @endforelse
      </div>
      <div class="mt-auto pt-2">{{ $hiddenItems->links('vendor.pagination.compact-tailwind') }}</div>
    </section>

    <section class="flex min-w-0 flex-col gap-3 rounded-2xl border border-blue-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      <h3 class="rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-base font-semibold text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">Phiếu bầu nghi vấn (không được tính điểm uy tín)</h3>
      @php
        $suspicionReasonLabels = [
        'author_concentration' => 'Tài khoản dồn nhiều phiếu cho cùng một tác giả trong 24 giờ.',
        'rapid_burst' => 'Tài khoản bỏ phiếu với tốc độ bất thường trong một phút.',
        'reciprocal_voting' => 'Hai tài khoản có phiếu tích cực qua lại trong 24 giờ.',
        'legacy_flagged' => 'Phiếu đã bị đánh dấu nghi vấn trước khi lưu lý do chi tiết.',
        ];
      @endphp
      <div class="space-y-2">
      @forelse($suspicious as $v)
        @php
          $target = $v->votable;
          $author = optional($target)->user;
        @endphp
        <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-300">
          {{ $v->user->name }} {{ $v->value > 0 ? 'bầu lên' : 'bầu xuống' }}
          @if($author){{ $author->name }}@else tác giả không còn tồn tại @endif
          · {{ $v->updated_at->diffForHumans() }}
          @if($target)
            @php
              $content = $target instanceof \App\Models\Question ? $target->title : $target->body;
            @endphp
            @php
              $targetUrl = \App\Support\Forum::isHiddenContent($target)
                ? route('withdrawn.show', ['type' => \App\Support\Forum::typeFor($target), 'id' => $target->getKey()])
                : \App\Support\Forum::contentUrl($target);
            @endphp
            <p class="mt-2 text-sm text-gray-800 dark:text-gray-200">
              Nội dung: {{ \Illuminate\Support\Str::limit(strip_tags((string) $content), 160) }}
              <a class="text-blue-600 hover:underline" href="{{ $targetUrl }}">Xem bài</a>
            </p>
          @endif
          @foreach($v->suspicion_reasons ?? [] as $reason)
            <p class="mt-1 text-xs text-amber-700">{{ $suspicionReasonLabels[$reason] ?? 'Phiếu có dấu hiệu bất thường.' }}</p>
          @endforeach
          <div class="mt-3 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('moderation.votes.approve', $v) }}">
              @csrf
              <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Duyệt phiếu và tính điểm</button>
            </form>
            <form method="POST" action="{{ route('moderation.votes.destroy', $v) }}" onsubmit="return confirm('Loại bỏ phiếu này? Phiếu sẽ bị xóa và không được tính điểm.');">
              @csrf
              @method('DELETE')
              <button class="rounded-lg border border-red-300 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Loại phiếu</button>
            </form>
          </div>
        </div>
      @empty
        <p class="text-sm text-gray-600">Không có phiếu bầu nghi vấn.</p>
      @endforelse
      </div>
      <div class="mt-auto pt-2">{{ $suspicious->links('vendor.pagination.compact-tailwind') }}</div>
    </section>

    <section class="flex min-w-0 flex-col gap-3 rounded-2xl border border-blue-200 bg-white/90 p-4 shadow-sm backdrop-blur-md dark:border-gray-700 dark:bg-gray-800/90 sm:p-5">
      @php
        $auditActionLabels = [
        'moderation.vote_approved' => 'Duyệt phiếu nghi vấn',
        'moderation.vote_removed' => 'Loại phiếu nghi vấn',
        ];
      @endphp
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-base font-semibold text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">Nhật ký kiểm duyệt (Audit Log)</h3>
        @if($auditLogs->total() > 0)
          <form method="POST" action="{{ route('moderation.auditLogs.destroyAll') }}" onsubmit="return confirm('Xóa vĩnh viễn toàn bộ nhật ký kiểm duyệt?');">
            @csrf
            @method('DELETE')
            <button class="px-3 py-1.5 rounded-lg border border-red-300 bg-red-600 text-white text-xs font-semibold hover:bg-red-700">Xóa nhanh toàn bộ</button>
          </form>
        @endif
      </div>
      <div class="space-y-2">
      @forelse($auditLogs as $log)
        <div class="bg-white border rounded-lg p-4 flex flex-col gap-3 shadow-xs">
          <div class="min-w-0">
            <div class="text-xs text-gray-500">
              <span class="font-semibold text-gray-700">{{ $log->actor?->name ?? 'Hệ thống' }}</span> ·
              <span>{{ $auditActionLabels[$log->action] ?? $log->action }}</span> ·
              <span>{{ $log->created_at->diffForHumans() }}</span>
            </div>
            <div class="text-sm text-gray-800 mt-1 break-words">
              @if($log->target_label)
                <span class="font-medium text-blue-700">({{ $log->target_label }})</span>
              @endif
              @if($log->reason)
                <span class="text-gray-600">Lý do: {{ $log->reason }}</span>
              @endif
            </div>
          </div>
          <div class="flex shrink-0 flex-wrap gap-2">
            <form method="POST" action="{{ route('moderation.auditLogs.destroy', $log) }}" onsubmit="return confirm('Xóa vĩnh viễn nhật ký kiểm duyệt này?');">
              @csrf
              @method('DELETE')
              <button class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100">Xóa vĩnh viễn</button>
            </form>
          </div>
        </div>
      @empty
        <p class="text-sm text-gray-600">Chưa có nhật ký kiểm duyệt.</p>
      @endforelse
      </div>
      <div class="mt-auto pt-2">{{ $auditLogs->links('vendor.pagination.compact-tailwind') }}</div>
    </section>
    </div>
  </div>
</x-app-layout>

<x-app-layout>
  <x-slot name="header">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
      <div>
        <h2 class="text-xl sm:text-2xl font-black text-white leading-tight flex items-center gap-2">
          <span>📊</span> Thống kê & Bảng xếp hạng học thuật
        </h2>
        <p class="text-xs sm:text-sm text-blue-100 mt-1">
          Theo dõi mức độ tương tác, số lượng thảo luận theo môn và vinh danh các thành viên tích cực.
        </p>
      </div>
    </div>
  </x-slot>

  <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-7">
    <!-- Phần thống kê câu hỏi theo môn học -->
    <div class="reveal bg-white/90 dark:bg-gray-800/90 backdrop-blur-md border border-gray-100 dark:border-gray-700/80 rounded-2xl p-6 shadow-xs">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h3 class="text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-2">
            <span>📚</span> Tần suất thảo luận theo từng môn học
          </h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Số lượng câu hỏi và tỷ lệ đã tìm thấy lời giải đáp chính xác</p>
        </div>
      </div>

      @php $max = max(1, $bySubject->max('questions_count')); @endphp
      <div class="space-y-4">
        @foreach($bySubject as $s)
          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs sm:text-sm">
              <span class="font-bold text-gray-800 dark:text-gray-200">
                <span class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 font-extrabold text-xs mr-1">{{ $s->code }}</span>
                {{ $s->name }}
              </span>
              <span class="text-xs text-gray-500 dark:text-gray-400">
                <strong class="text-blue-600 dark:text-blue-400">{{ $s->questions_count }}</strong> câu (<span class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ $s->answered_count }}</span> đã có đáp án)
              </span>
            </div>
            <div class="h-2.5 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden flex">
              <div class="h-full bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full transition-all duration-500" style="width: {{ $s->questions_count / $max * 100 }}%"></div>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <!-- 2 Cột: Uy tín cao nhất & Trả lời nhiều nhất tháng -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="reveal bg-white/90 dark:bg-gray-800/90 backdrop-blur-md border border-gray-100 dark:border-gray-700/80 rounded-2xl p-6 shadow-xs">
        <h3 class="text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-2 mb-4">
          <span>⭐</span> Điểm uy tín cao nhất
        </h3>
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
          @forelse($topRep as $index => $u)
            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-5 text-xs font-black {{ $index === 0 ? 'text-amber-500' : ($index === 1 ? 'text-slate-400' : ($index === 2 ? 'text-amber-700' : 'text-gray-400')) }}">
                  #{{ $index + 1 }}
                </span>
                <a href="{{ route('users.show', $u->id) }}" class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200 hover:text-blue-600 dark:hover:text-blue-400 truncate">
                  {{ $u->name }}
                </a>
              </div>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-700/60 shrink-0">
                ★ {{ $u->display_reputation }}
              </span>
            </div>
          @empty
            <p class="text-xs text-gray-400">Chưa có dữ liệu.</p>
          @endforelse
        </div>
      </div>

      <div class="reveal bg-white/90 dark:bg-gray-800/90 backdrop-blur-md border border-gray-100 dark:border-gray-700/80 rounded-2xl p-6 shadow-xs">
        <h3 class="text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-2 mb-4">
          <span>🏅</span> Lời giải được chấp nhận trong tháng
        </h3>
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
          @forelse($topMonth as $index => $u)
            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-5 text-xs font-black {{ $index === 0 ? 'text-amber-500' : ($index === 1 ? 'text-slate-400' : ($index === 2 ? 'text-amber-700' : 'text-gray-400')) }}">
                  #{{ $index + 1 }}
                </span>
                <a href="{{ route('users.show', $u->id) }}" class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200 hover:text-blue-600 dark:hover:text-blue-400 truncate">
                  {{ $u->name }}
                </a>
              </div>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/60 shrink-0">
                ✓ {{ $u->accepted_month }} giải đáp
              </span>
            </div>
          @empty
            <p class="text-xs text-gray-400">Chưa có dữ liệu tháng này.</p>
          @endforelse
        </div>
      </div>
    </div>

    <!-- Bảng vinh danh người đóng góp -->
    <div class="reveal bg-white/90 dark:bg-gray-800/90 backdrop-blur-md border border-gray-100 dark:border-gray-700/80 rounded-2xl p-6 shadow-xs">
      <h3 class="text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-2 mb-4">
        <span>🏆</span> Bảng vinh danh thành viên tích cực
      </h3>
      <div class="overflow-x-auto">
        <table class="w-full text-xs sm:text-sm text-left">
          <thead>
            <tr class="border-b border-gray-100 dark:border-gray-700 text-gray-400 uppercase text-[11px] font-bold tracking-wider">
              <th class="py-3 px-2">Thành viên</th>
              <th class="py-3 px-2 text-center">Câu hỏi đã tạo</th>
              <th class="py-3 px-2 text-center">Lời giải đáp</th>
              <th class="py-3 px-2 text-center">Được chấp nhận</th>
              <th class="py-3 px-2 text-right">Điểm uy tín</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
            @foreach($top as $u)
              <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/40 transition-colors">
                <td class="py-3 px-2 font-bold">
                  <a href="{{ route('users.show', $u->id) }}" class="text-gray-900 dark:text-gray-100 hover:text-blue-600 dark:hover:text-blue-400">
                    {{ $u->name }}
                  </a>
                </td>
                <td class="py-3 px-2 text-center text-gray-600 dark:text-gray-300">{{ $u->questions }}</td>
                <td class="py-3 px-2 text-center text-gray-600 dark:text-gray-300 font-semibold">{{ $u->answers }}</td>
                <td class="py-3 px-2 text-center">
                  <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold text-xs">
                    {{ $u->accepted }}
                  </span>
                </td>
                <td class="py-3 px-2 text-right font-black text-amber-600 dark:text-amber-400">
                  ★ {{ $u->display_reputation }}
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</x-app-layout>

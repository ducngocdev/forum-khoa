@props([
    'name' => 'subject_id',
    'selected' => null,
    'groupedSubjects' => collect(),
    'subjects' => collect(),
])

@php
    $selectedSubject = $subjects->firstWhere('id', (int) $selected)
        ?: ($groupedSubjects->isNotEmpty() ? $groupedSubjects->flatten()->firstWhere('id', (int) $selected) : null);
    $initialLabel = $selectedSubject ? ($selectedSubject->code . ' · ' . $selectedSubject->name) : 'Chưa chọn môn học';
@endphp

<div x-data="{
    open: false,
    search: '',
    selectedId: '{{ $selected ?? '' }}',
    selectedLabel: '{{ addslashes($initialLabel) }}',
    select(id, label) {
        this.selectedId = id;
        this.selectedLabel = label;
        this.open = false;
        this.search = '';
    },
    clear() {
        this.selectedId = '';
        this.selectedLabel = 'Chưa chọn môn học';
        this.open = false;
        this.search = '';
    }
}"
class="relative w-full"
@click.outside="open = false"
@keydown.escape.window="open = false">

    {{-- Input ẩn để form POST nhận giá trị --}}
    <input type="hidden" name="{{ $name }}" :value="selectedId" :disabled="!selectedId">

    {{-- Nút bấm mở dropdown --}}
    <button type="button"
            @click="open = !open; if(open) $nextTick(() => $refs.searchInput.focus())"
            class="flex items-center justify-between w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm text-left shadow-sm transition hover:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        <span class="truncate font-medium" :class="selectedId ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400 dark:text-gray-500'" x-text="selectedLabel"></span>
        <div class="flex items-center gap-1.5 ml-2 shrink-0">
            <template x-if="selectedId">
                <span role="button" @click.stop="clear()" class="p-0.5 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-400 hover:text-gray-600" title="Bỏ chọn môn học">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </span>
            </template>
            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </button>

    {{-- Dropdown Panel --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute z-50 mt-1.5 w-full rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl overflow-hidden"
         style="display: none;">

        {{-- Search Input --}}
        <div class="p-2 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
                <input x-ref="searchInput"
                       x-model="search"
                       type="text"
                       placeholder="Gõ mã hoặc tên môn học để lọc nhanh..."
                       class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 pl-9 pr-3 py-1.5 text-xs text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
            </div>
        </div>

        {{-- Danh sách môn học theo khối --}}
        <div class="max-h-64 overflow-y-auto p-1.5 divide-y divide-gray-100/60 dark:divide-gray-700/60">
            @if(isset($groupedSubjects) && $groupedSubjects->isNotEmpty())
                @foreach($groupedSubjects as $category => $items)
                    <div class="py-1">
                        <div class="px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">
                            {{ $category }}
                        </div>
                        <div class="space-y-0.5">
                            @foreach($items as $sub)
                                <div x-show="!search || '{{ strtolower($sub->code . ' ' . $sub->name) }}'.includes(search.toLowerCase())"
                                     @click="select('{{ $sub->id }}', '{{ addslashes($sub->code . ' · ' . $sub->name) }}')"
                                     :class="selectedId == '{{ $sub->id }}' ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 font-semibold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                                     class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors">
                                    <span class="truncate">{{ $sub->name }}</span>
                                    <span class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 shrink-0 ml-2">{{ $sub->code }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @else
                <div class="space-y-0.5">
                    @foreach($subjects as $sub)
                        <div x-show="!search || '{{ strtolower($sub->code . ' ' . $sub->name) }}'.includes(search.toLowerCase())"
                             @click="select('{{ $sub->id }}', '{{ addslashes($sub->code . ' · ' . $sub->name) }}')"
                             :class="selectedId == '{{ $sub->id }}' ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 font-semibold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                             class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors">
                            <span class="truncate">{{ $sub->name }}</span>
                            <span class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 shrink-0 ml-2">{{ $sub->code }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

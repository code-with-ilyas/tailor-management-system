{{-- Global Search: name / phone / Tracking ID -> Customer Page. --}}
<div class="global-search relative" data-suggest-url="{{ route('search.suggest') }}" data-results-url="{{ route('search.index') }}">
    <form method="GET" action="{{ route('search.index') }}" class="relative" role="search">
        <input type="text" name="q" autocomplete="off" spellcheck="false"
            placeholder="Search name, phone or Tracking ID…"
            aria-label="Global search"
            class="global-search-input pl-9 pr-8 py-2 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-amber-500 w-full bg-white">
        <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 text-xs"></i>
        <button type="button" class="global-search-clear hidden absolute right-2 top-1.5 p-1 text-gray-400 hover:text-gray-700" aria-label="Clear search">
            <i class="fas fa-times text-xs"></i>
        </button>
    </form>
    <div class="global-search-dropdown hidden absolute right-0 mt-2 w-[430px] max-w-[92vw] bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden z-40 text-left">
        <div class="global-search-body max-h-[65vh] overflow-y-auto"></div>
        <div class="global-search-footer border-t border-gray-100 px-4 py-2.5 bg-[#faf9f6] flex items-center justify-between gap-3">
            <span class="text-[11px] text-gray-500"><kbd class="px-1.5 py-0.5 rounded bg-white border border-gray-200 font-semibold">Enter</kbd> pehla result · <kbd class="px-1.5 py-0.5 rounded bg-white border border-gray-200 font-semibold">↑↓</kbd> select</span>
            <a href="{{ route('search.index') }}" class="global-search-all text-[11px] font-extrabold text-amber-700 hover:text-amber-600 whitespace-nowrap">All results <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
    </div>
</div>

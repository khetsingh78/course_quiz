<header class="h-20 bg-white/95 border-b border-slate-200/80 flex items-center justify-between px-4 md:px-8 shrink-0 backdrop-blur-xl">
    <div class="flex items-center gap-3">
        <button id="admin-menu-button" type="button"
            class="lg:hidden p-2.5 text-slate-600 hover:bg-slate-100 rounded-xl transition-all"
            aria-label="Open navigation">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="4" x2="20" y1="6" y2="6" />
                <line x1="4" x2="20" y1="12" y2="12" />
                <line x1="4" x2="20" y1="18" y2="18" />
            </svg>
        </button>
        <div>
            <p class="text-xs font-semibold text-indigo-600 uppercase tracking-[0.18em]">Admin workspace</p>
            <h2 class="text-lg md:text-xl font-bold text-slate-900">Performance overview</h2>
        </div>
    </div>
    <div class="flex items-center gap-3 md:gap-4">
        <button class="p-2.5 text-slate-500 hover:bg-slate-100 rounded-xl relative transition-all" aria-label="Notifications">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
            </svg>
            <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full border-2 border-white"></span>
        </button>
        <div class="flex items-center gap-3 pl-3 md:pl-4 border-l border-slate-200">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center font-bold shadow-lg shadow-indigo-100">
                {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
            </div>
            <div class="hidden md:block">
                <p class="text-sm font-semibold">{{ Auth::user()->name }}</p>
                <p class="text-xs text-slate-500">Administrator</p>
            </div>
        </div>
    </div>
</header>

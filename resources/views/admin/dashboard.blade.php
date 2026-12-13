@extends('admin/layout/app')
@section('title', 'Dashboard')
@section('content')
    <div class="admin-content flex-1 overflow-y-auto">
        <div class="max-w-[1440px] mx-auto p-4 md:p-6 xl:p-8 space-y-6">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-indigo-600">Dashboard</p>
                    <h1 class="mt-1 text-2xl md:text-3xl font-bold tracking-tight text-slate-950">
                        Welcome back, {{ Auth::user()->name ?? 'Admin' }}
                    </h1>
                    <p class="mt-2 text-sm text-slate-500">Manage courses, test series, students and website content.</p>
                </div>
                <a href="{{ route('admin.course.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-lg shadow-indigo-100 hover:bg-indigo-700 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    Create course
                </a>
            </section>

            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <a href="{{ route('admin.course.index') }}" class="admin-card bg-white p-5 rounded-2xl hover:-translate-y-0.5 transition-transform">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </div>
                        <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full">Manage</span>
                    </div>
                    <p class="mt-5 text-sm font-medium text-slate-500">Courses</p>
                    <p class="mt-1 text-2xl font-bold text-slate-950">Course library</p>
                </a>

                <a href="{{ route('admin.testseries.index') }}" class="admin-card bg-white p-5 rounded-2xl hover:-translate-y-0.5 transition-transform">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 12h6M9 16h6M5 6h14v16H5z"/></svg>
                        </div>
                        <span class="text-xs font-bold text-violet-600 bg-violet-50 px-2.5 py-1 rounded-full">Manage</span>
                    </div>
                    <p class="mt-5 text-sm font-medium text-slate-500">Assessments</p>
                    <p class="mt-1 text-2xl font-bold text-slate-950">Test series</p>
                </a>

                <a href="{{ route('admin.users.index') }}" class="admin-card bg-white p-5 rounded-2xl hover:-translate-y-0.5 transition-transform">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                        </div>
                        <span class="text-xs font-bold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-full">View</span>
                    </div>
                    <p class="mt-5 text-sm font-medium text-slate-500">Community</p>
                    <p class="mt-1 text-2xl font-bold text-slate-950">Students</p>
                </a>

                <a href="{{ route('admin.categories.index') }}" class="admin-card bg-white p-5 rounded-2xl hover:-translate-y-0.5 transition-transform">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                        </div>
                        <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-full">Organize</span>
                    </div>
                    <p class="mt-5 text-sm font-medium text-slate-500">Structure</p>
                    <p class="mt-1 text-2xl font-bold text-slate-950">Categories</p>
                </a>
            </section>

            <section class="grid grid-cols-1 xl:grid-cols-[minmax(0,1.55fr)_minmax(300px,.75fr)] gap-6">
                <div class="admin-card bg-white rounded-2xl p-5 md:p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-400">Quick actions</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-950">Create and organize</h2>
                        </div>
                    </div>
                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <a href="{{ route('admin.course.create') }}" class="group flex items-center gap-4 p-4 rounded-xl border border-slate-200 hover:border-indigo-200 hover:bg-indigo-50/50 transition-all">
                            <div class="w-10 h-10 rounded-lg bg-indigo-600 text-white flex items-center justify-center group-hover:scale-105 transition-transform">+</div>
                            <div><p class="font-semibold text-slate-900">New course</p><p class="text-xs text-slate-500">Publish learning content</p></div>
                        </a>
                        <a href="{{ route('admin.testseries.create') }}" class="group flex items-center gap-4 p-4 rounded-xl border border-slate-200 hover:border-violet-200 hover:bg-violet-50/50 transition-all">
                            <div class="w-10 h-10 rounded-lg bg-violet-600 text-white flex items-center justify-center group-hover:scale-105 transition-transform">+</div>
                            <div><p class="font-semibold text-slate-900">New test series</p><p class="text-xs text-slate-500">Create an assessment</p></div>
                        </a>
                        <a href="{{ route('admin.banners.index') }}" class="group flex items-center gap-4 p-4 rounded-xl border border-slate-200 hover:border-sky-200 hover:bg-sky-50/50 transition-all">
                            <div class="w-10 h-10 rounded-lg bg-sky-600 text-white flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h10M7 13h6"/></svg>
                            </div>
                            <div><p class="font-semibold text-slate-900">Website banners</p><p class="text-xs text-slate-500">Update promotions</p></div>
                        </a>
                        <a href="{{ route('admin.categories.index') }}" class="group flex items-center gap-4 p-4 rounded-xl border border-slate-200 hover:border-amber-200 hover:bg-amber-50/50 transition-all">
                            <div class="w-10 h-10 rounded-lg bg-amber-500 text-white flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M2 12h20"/></svg>
                            </div>
                            <div><p class="font-semibold text-slate-900">Add category</p><p class="text-xs text-slate-500">Organize your catalog</p></div>
                        </a>
                    </div>
                </div>

                <aside class="admin-card overflow-hidden bg-slate-950 rounded-2xl p-6 text-white">
                    <div class="w-12 h-12 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-[0.16em] text-indigo-300">System status</p>
                    <h2 class="mt-2 text-xl font-bold">Admin panel ready</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-300">Your course platform and learning tools are available from the navigation.</p>
                    <a href="{{ route('admin.users.index') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-white hover:text-indigo-300 transition-colors">
                        Review students
                        <span aria-hidden="true">→</span>
                    </a>
                </aside>
            </section>
        </div>
    </div>
@endsection

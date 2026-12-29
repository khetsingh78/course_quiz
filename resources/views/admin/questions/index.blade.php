@extends('admin/layout/app')
@section('title', 'Question Options')
@push('css')
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        .question-rich img,
        .ql-editor img {
            max-width: 100%;
            height: auto;
            border-radius: 0.5rem;
            margin: 0.4rem 0;
            display: inline-block;
        }

        .question-rich p {
            margin: 0 0 0.35rem 0;
        }

        .question-rich p:last-child {
            margin-bottom: 0;
        }

        .quill-wrapper .ql-toolbar.ql-snow {
            border: 1px solid #e2e8f0;
            border-bottom: none;
            border-radius: 0.75rem 0.75rem 0 0;
            background: #f8fafc;
        }

        .quill-wrapper .ql-container.ql-snow {
            height: auto !important;
            border: 1px solid #e2e8f0;
            border-radius: 0 0 0.75rem 0.75rem;
            background: #ffffff;
        }

        .option-editor .ql-editor {
            min-height: 80px;
            max-height: 220px;
            overflow-y: auto;
        }

        #questionEditor .ql-editor,
        #questionEditorEdit .ql-editor {
            min-height: 110px;
            max-height: 260px;
            overflow-y: auto;
        }

        #explanationEditor .ql-editor,
        #explanationEditorEdit .ql-editor {
            min-height: 80px;
            max-height: 220px;
            overflow-y: auto;
        }
    </style>
@endpush
@section('header')
    @php
        $questionCount = $questions->count();
        $maxQuestions = (!empty($quiz) && !empty($quiz->total_questions)) ? (int) $quiz->total_questions : null;
        $remainingQuestions = $maxQuestions !== null ? max(0, $maxQuestions - $questionCount) : null;
        $isLimitReached = $maxQuestions !== null && $questionCount >= $maxQuestions;
    @endphp
    <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 gap-4">
        <div class="flex flex-col min-w-0">
            <h2 class="text-lg font-bold text-slate-900 truncate">
                Quiz Management
                @if (!empty($quiz))
                    <span class="text-slate-400 font-medium text-sm">— {{ $quiz->name }}</span>
                @endif
            </h2>
            <nav class="flex" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-2">
                    <li class="inline-flex items-center">
                        <a href="{{ route('admin.testseries.index') }}"
                            class="text-[10px] font-medium text-slate-500 hover:text-indigo-600 transition-colors uppercase tracking-wider">Test
                            Series</a>
                    </li>
                    <li aria-current="page">
                        <div class="flex items-center">
                            <svg class="w-2 h-2 text-slate-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                fill="none" viewBox="0 0 6 10">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m1 9 4-4-4-4" />
                            </svg>
                            <span class="text-[10px] font-medium text-slate-500 uppercase tracking-wider">
                                Questions ({{ $questionCount }}@if ($maxQuestions !== null) / {{ $maxQuestions }}@endif)</span>
                        </div>
                    </li>
                </ol>
            </nav>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" onclick="openQuestionModal()"
                @if ($isLimitReached) disabled title="Question limit reached ({{ $questionCount }}/{{ $maxQuestions }})" @endif
                class="flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl transition-all shadow-lg shadow-indigo-100 {{ $isLimitReached ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" x2="12" y1="8" y2="16" />
                    <line x1="8" x2="16" y1="12" y2="12" />
                </svg>
                Create Question
            </button>
            <button type="button" onclick="openQuestionModalImport()"
                @if ($isLimitReached) disabled title="Question limit reached ({{ $questionCount }}/{{ $maxQuestions }})" @endif
                class="flex items-center gap-2 px-5 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl transition-all shadow-lg shadow-emerald-100 {{ $isLimitReached ? 'opacity-50 cursor-not-allowed' : 'hover:bg-emerald-700' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="17 8 12 3 7 8" />
                    <line x1="12" x2="12" y1="3" y2="15" />
                </svg>
                Import Questions
            </button>
        </div>
    </header>
@endsection

@section('content')
    <main class="flex-1 flex flex-col overflow-hidden">
        <div class="flex-1 overflow-y-auto p-8 space-y-4">

            {{-- Validation errors --}}
            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-sm text-red-700">
                    <p class="font-semibold mb-1">Please fix the following errors:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Import skipped rows / errors --}}
            @if (session('import_errors') && count(session('import_errors')))
                <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-sm text-red-700">
                    <p class="font-semibold mb-1">Skipped items during import ({{ count(session('import_errors')) }}):</p>
                    <ul class="list-disc list-inside space-y-0.5 max-h-40 overflow-y-auto">
                        @foreach (session('import_errors') as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Import warnings --}}
            @if (session('import_warnings') && count(session('import_warnings')))
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl text-sm text-amber-800">
                    <p class="font-semibold mb-1">Import notes ({{ count(session('import_warnings')) }}):</p>
                    <ul class="list-disc list-inside space-y-0.5 max-h-40 overflow-y-auto">
                        @foreach (session('import_warnings') as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Empty state --}}
            @if ($questions->isEmpty())
                <div class="bg-white p-12 rounded-2xl border border-dashed border-slate-300 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" />
                            <polyline points="14 2 14 8 20 8" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">No questions yet</h3>
                        <p class="text-sm text-slate-500 mt-1">
                            Create questions manually or bulk import 100+ questions (with images) from a Word <code>.docx</code> or Excel <code>.xlsx</code> file.
                        </p>
                    </div>
                    <div class="flex items-center justify-center gap-3 pt-2">
                        <button type="button" onclick="openQuestionModalImport()"
                            class="px-5 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 transition-all">
                            Upload .docx {{-- / .xlsx File --}}
                        </button>
                        <button type="button" onclick="openQuestionModal()"
                            class="px-5 py-2.5 bg-indigo-50 text-indigo-700 text-sm font-semibold rounded-xl hover:bg-indigo-100 transition-all">
                            Create Manually
                        </button>
                    </div>
                </div>
            @endif

            {{-- Question cards --}}
            @foreach ($questions as $key => $item)
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                    <div class="flex justify-between items-start gap-4">
                        <div class="space-y-4 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">
                                    Q{{ $key + 1 }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-semibold uppercase tracking-wider">
                                    {{ $item->question_type ?? 'mcq' }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg bg-amber-50 text-amber-700 text-[11px] font-semibold">
                                    {{ $item->marks ?? 1 }} {{ ($item->marks ?? 1) == 1 ? 'mark' : 'marks' }}
                                </span>
                            </div>

                            <div class="prose prose-slate max-w-none question-rich text-base font-semibold leading-relaxed text-slate-900">
                                {!! $item->question_text ?? 'N/A' !!}
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach ($item->options as $option_val)
                                    @if ($option_val->is_correct)
                                        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm font-medium text-emerald-800 flex items-start justify-between gap-2">
                                            <div class="flex items-start gap-2 min-w-0 question-rich">
                                                <span class="font-bold shrink-0">{{ $option_val->option_text }}.</span>
                                                <div class="min-w-0">{!! $option_val->option_value ?? 'N/A' !!}</div>
                                            </div>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                                stroke-linecap="round" stroke-linejoin="round"
                                                class="text-emerald-600 shrink-0 mt-0.5">
                                                <polyline points="20 6 9 17 4 12" />
                                            </svg>
                                        </div>
                                    @else
                                        <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl text-sm text-slate-700 flex items-start gap-2">
                                            <span class="font-bold shrink-0 text-slate-500">{{ $option_val->option_text }}.</span>
                                            <div class="min-w-0 question-rich">{!! $option_val->option_value ?? 'N/A' !!}</div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            @if (!empty($item->explanation))
                                <div class="p-3 bg-blue-50/70 border border-blue-100 rounded-xl text-sm text-slate-700">
                                    <span class="font-bold text-blue-700 text-xs uppercase tracking-wider block mb-1">Explanation</span>
                                    <div class="question-rich">{!! $item->explanation !!}</div>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" onclick="editQuestionById({{ $item->id }})"
                                title="Edit question"
                                class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-all">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                    <path d="m15 5 4 4" />
                                </svg>
                            </button>
                            <button type="button" onclick="confirmDelete('{{ route('admin.questions.destroy', $item->id) }}')"
                                title="Delete question"
                                class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M3 6h18" />
                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                    <line x1="10" x2="10" y1="11" y2="17" />
                                    <line x1="14" x2="14" y1="11" y2="17" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </main>

    <!-- Create Question Modal -->
    <div id="questionModal"
        class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div
            class="bg-white rounded-3xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl border border-slate-200">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                <h3 class="text-xl font-bold text-slate-900" id="modalTitle">Create New Question</h3>
                <button type="button" onclick="closeQuestionModal()"
                    class="p-2 hover:bg-slate-100 rounded-full transition-all text-slate-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-6 flex-1">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Question Type</label>
                        <select id="questionType" class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                            <option value="mcq">MCQ</option>
                            <option value="pyq">PYQ</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Marks</label>
                        <input type="number" id="questionMarks" value="1" min="1"
                            class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Right Answer</label>
                        <select name="answear" id="answear" class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                            <option value="A">Option 1 (A)</option>
                            <option value="B">Option 2 (B)</option>
                            <option value="C">Option 3 (C)</option>
                            <option value="D">Option 4 (D)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-bold text-slate-700">Question Text (Supports images, math sub/sup)</label>
                    <div class="quill-wrapper">
                        <div id="questionEditor" class="bg-white"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 1 (A)</label>
                        <div class="quill-wrapper">
                            <div id="option1Editor" class="option-editor bg-white"></div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 2 (B)</label>
                        <div class="quill-wrapper">
                            <div id="option2Editor" class="option-editor bg-white"></div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 3 (C)</label>
                        <div class="quill-wrapper">
                            <div id="option3Editor" class="option-editor bg-white"></div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 4 (D)</label>
                        <div class="quill-wrapper">
                            <div id="option4Editor" class="option-editor bg-white"></div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-bold text-slate-700">Explanation (Optional)</label>
                    <div class="quill-wrapper">
                        <div id="explanationEditor" class="bg-white"></div>
                    </div>
                </div>
            </div>

            <div class="p-5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                <button type="button" onclick="closeQuestionModal()"
                    class="px-6 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-200 rounded-xl transition-all">Cancel</button>
                <button type="button" onclick="saveQuestion('{{ route('admin.questions.store') }}', {{ (int) $quiz_id }})"
                    class="px-8 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100">Save
                    Question</button>
            </div>
        </div>
    </div>

    <!-- Edit Question Modal -->
    <div id="questionModalEdit"
        class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div
            class="bg-white rounded-3xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl border border-slate-200">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                <h3 class="text-xl font-bold text-slate-900">Edit Question</h3>
                <button type="button" onclick="closeQuestionModalEdit()"
                    class="p-2 hover:bg-slate-100 rounded-full transition-all text-slate-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-6 flex-1">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Question Type</label>
                        <select id="questionTypeEdit" class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                            <option value="mcq">MCQ</option>
                            <option value="pyq">PYQ</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Marks</label>
                        <input type="number" id="questionMarksEdit" value="1" min="1"
                            class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Right Answer</label>
                        <select name="answear" id="answearEdit" class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                            <option value="A">Option 1 (A)</option>
                            <option value="B">Option 2 (B)</option>
                            <option value="C">Option 3 (C)</option>
                            <option value="D">Option 4 (D)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-bold text-slate-700">Question Text</label>
                    <div class="quill-wrapper">
                        <div id="questionEditorEdit" class="bg-white"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 1 (A)</label>
                        <div class="quill-wrapper">
                            <div id="option1EditorEdit" class="option-editor bg-white"></div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 2 (B)</label>
                        <div class="quill-wrapper">
                            <div id="option2EditorEdit" class="option-editor bg-white"></div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 3 (C)</label>
                        <div class="quill-wrapper">
                            <div id="option3EditorEdit" class="option-editor bg-white"></div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Option 4 (D)</label>
                        <div class="quill-wrapper">
                            <div id="option4EditorEdit" class="option-editor bg-white"></div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-bold text-slate-700">Explanation (Optional)</label>
                    <div class="quill-wrapper">
                        <div id="explanationEditorEdit" class="bg-white"></div>
                    </div>
                </div>
            </div>
            <input type="hidden" id="questionIdEdit" name="question_id">
            <div class="p-5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                <button type="button" onclick="closeQuestionModalEdit()"
                    class="px-6 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-200 rounded-xl transition-all">Cancel</button>
                <button type="button" onclick="updateQuestion()"
                    class="px-8 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100">
                    Update Question
                </button>
            </div>
        </div>
    </div>

    <!-- Bulk Import Questions Modal -->
    <div id="questionModalImport"
        class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div
            class="bg-white rounded-3xl w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl border border-slate-200">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-xl font-bold text-slate-900">Bulk Import Questions</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Upload 100+ questions from a Word (<code>.docx</code>) file with images {{-- or Excel (<code>.xlsx</code>). --}}</p>
                </div>
                <button type="button" onclick="closeQuestionModalImport()"
                    class="p-2 hover:bg-slate-100 rounded-full transition-all text-slate-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('admin.questions.import') }}" method="POST" enctype="multipart/form-data"
                id="importQuestionsForm" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                <input type="hidden" name="quiz_id" value="{{ $quiz_id }}">

                <div class="p-6 overflow-y-auto space-y-5 flex-1">
                    @if (!empty($quiz) && !empty($quiz->total_questions))
                        @php
                            $importRemaining = max(0, (int) $quiz->total_questions - $questions->count());
                        @endphp
                        <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl text-xs font-medium text-indigo-800">
                            Limit: {{ $questions->count() }} / {{ (int) $quiz->total_questions }} questions added ({{ $importRemaining }} remaining). Extra questions beyond the limit will be skipped.
                        </div>
                    @endif
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Default Question Type</label>
                            <select name="question_type" class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                                <option value="mcq">MCQ</option>
                                <option value="pyq">PYQ</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Default Marks per Question</label>
                            <input type="number" name="marks" value="1" min="1"
                                class="w-full px-3 py-2 border border-slate-200 text-sm font-medium text-slate-700">
                        </div>
                    </div>

                    <label for="quiz_file_input"
                        class="block border-2 border-dashed border-slate-300 hover:border-indigo-400 rounded-2xl p-6 text-center cursor-pointer transition-colors bg-slate-50/70">
                        <input id="quiz_file_input" type="file" name="quiz_file" accept=".docx" required
                            class="hidden" onchange="updateSelectedFileName(this)">
                        <div class="w-12 h-12 mx-auto rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <polyline points="17 8 12 3 7 8" />
                                <line x1="12" x2="12" y1="3" y2="15" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-800" id="selectedFileName">Click to choose .docx {{-- or .xlsx file --}}</p>
                        <p class="text-xs text-slate-500 mt-1">Supports embedded images in questions, options, and explanations (max 50MB)</p>
                    </label>

                    <div class="bg-slate-900 text-slate-100 rounded-2xl p-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Word (.docx) Format Template</span>
                            <button type="button" onclick="copyDocxTemplate()"
                                class="text-xs font-semibold text-indigo-300 hover:text-indigo-200 transition-colors">
                                Copy Format
                            </button>
                        </div>
                        <pre id="docxTemplateText" class="text-xs leading-relaxed overflow-x-auto text-slate-200 font-mono whitespace-pre-wrap">{QUESTION BEGINS}
{QUESTION TEXT} This is sample question text. You can directly copy paste images here.
{OPTION 1} This is sample option text.
{OPTION 2} This is second option text.
{OPTION 3} You can even use images in these options
{OPTION 4} D
{RIGHT ANSWER} 2
{EXPLANATION} No explanation available
{QUESTION ENDS}</pre>
                        <p class="text-[11px] text-slate-400">
                            <code>{RIGHT ANSWER}</code> accepts numbers (1–4) or letters (A–D). Optional tags: <code>{QUESTION TYPE} mcq/pyq</code> and <code>{MARKS} 2</code>.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-sm">
                        <span class="text-slate-500 font-medium">Download sample:</span>
                        <a href="{{ route('admin.questions.sample', 'docx') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold text-xs transition-colors">
                            Sample Word (.docx)
                        </a>
                        {{-- <a href="{{ route('admin.questions.sample', 'xlsx') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold text-xs transition-colors">
                            Sample Excel (.xlsx)
                        </a> --}}
                    </div>
                </div>

                <div class="p-5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                    <button type="button" onclick="closeQuestionModalImport()"
                        class="px-6 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-200 rounded-xl transition-all">Cancel</button>
                    <button type="submit" id="importSubmitBtn"
                        class="px-8 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 transition-all shadow-lg shadow-emerald-100">
                        Upload & Import
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script>
        window.questionsMap = @json($questions->keyBy('id'));

        const fullToolbarOptions = [
            ['bold', 'italic', 'underline', 'strike'],
            ['blockquote', 'code-block'],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'script': 'sub' }, { 'script': 'super' }],
            [{ 'header': [1, 2, 3, false] }],
            [{ 'color': [] }, { 'background': [] }],
            ['link', 'image'],
            ['clean']
        ];

        const optionToolbarOptions = [
            ['bold', 'italic', 'underline'],
            [{ 'script': 'sub' }, { 'script': 'super' }],
            ['link', 'image'],
            ['clean']
        ];

        const questionImageUploadUrl = @json(route('admin.questions.upload-image'));
        const currentQuizId = {{ (int) $quiz_id }};
        let pendingImageUploads = 0;

        function uploadEditorImage(file, quill) {
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                sweet('error', 'Only JPG, PNG, GIF, and WebP images are allowed.');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                sweet('error', 'Image size must be 5 MB or less.');
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const formData = new FormData();
            formData.append('image', file);
            if (currentQuizId > 0) {
                formData.append('quiz_id', currentQuizId);
            }

            const range = quill.getSelection(true) || { index: quill.getLength() };
            pendingImageUploads++;

            fetch(questionImageUploadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: formData
            })
                .then(response => response.json().then(data => ({ ok: response.ok, data })))
                .then(({ ok, data }) => {
                    if (!ok || !data.success || !data.url) {
                        sweet('error', data.message || 'Image upload failed.');
                        return;
                    }
                    quill.insertEmbed(range.index, 'image', data.url, 'user');
                    quill.setSelection(range.index + 1, 0, 'silent');
                })
                .catch(error => {
                    sweet('error', error.message || 'Image upload failed.');
                })
                .finally(() => {
                    pendingImageUploads = Math.max(0, pendingImageUploads - 1);
                });
        }

        function createQuillEditor(selector, toolbarOptions, placeholder) {
            const quill = new Quill(selector, {
                modules: {
                    toolbar: {
                        container: toolbarOptions,
                        handlers: {
                            image: function () {
                                const input = document.createElement('input');
                                input.setAttribute('type', 'file');
                                input.setAttribute('accept', 'image/png,image/jpeg,image/gif,image/webp');
                                input.addEventListener('change', () => {
                                    const file = input.files && input.files[0];
                                    if (file) {
                                        uploadEditorImage(file, this.quill);
                                    }
                                });
                                input.click();
                            }
                        }
                    }
                },
                theme: 'snow',
                placeholder: placeholder
            });

            quill.root.addEventListener('paste', (e) => {
                const items = (e.clipboardData && e.clipboardData.items) || [];
                const imageFiles = [];
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type && items[i].type.startsWith('image/')) {
                        const file = items[i].getAsFile();
                        if (file) imageFiles.push(file);
                    }
                }
                if (imageFiles.length > 0) {
                    e.preventDefault();
                    e.stopPropagation();
                    imageFiles.forEach(file => uploadEditorImage(file, quill));
                }
            }, true);

            quill.root.addEventListener('drop', (e) => {
                const files = (e.dataTransfer && e.dataTransfer.files) || [];
                const imageFiles = Array.from(files).filter(file => file.type && file.type.startsWith('image/'));
                if (imageFiles.length > 0) {
                    e.preventDefault();
                    e.stopPropagation();
                    imageFiles.forEach(file => uploadEditorImage(file, quill));
                }
            }, true);

            return quill;
        }

        let questionQuill, option1Quill, option2Quill, option3Quill, option4Quill, explanationQuill;
        function initQuill() {
            questionQuill = createQuillEditor('#questionEditor', fullToolbarOptions, 'Write your question here...');
            option1Quill = createQuillEditor('#option1Editor', optionToolbarOptions, 'Option 1 (A)...');
            option2Quill = createQuillEditor('#option2Editor', optionToolbarOptions, 'Option 2 (B)...');
            option3Quill = createQuillEditor('#option3Editor', optionToolbarOptions, 'Option 3 (C)...');
            option4Quill = createQuillEditor('#option4Editor', optionToolbarOptions, 'Option 4 (D)...');
            explanationQuill = createQuillEditor('#explanationEditor', optionToolbarOptions, 'Optional explanation...');
        }

        let questionQuillEdit, option1QuillEdit, option2QuillEdit, option3QuillEdit, option4QuillEdit, explanationQuillEdit;
        function initQuillEdit() {
            questionQuillEdit = createQuillEditor('#questionEditorEdit', fullToolbarOptions, 'Write your question here...');
            option1QuillEdit = createQuillEditor('#option1EditorEdit', optionToolbarOptions, 'Option 1 (A)...');
            option2QuillEdit = createQuillEditor('#option2EditorEdit', optionToolbarOptions, 'Option 2 (B)...');
            option3QuillEdit = createQuillEditor('#option3EditorEdit', optionToolbarOptions, 'Option 3 (C)...');
            option4QuillEdit = createQuillEditor('#option4EditorEdit', optionToolbarOptions, 'Option 4 (D)...');
            explanationQuillEdit = createQuillEditor('#explanationEditorEdit', optionToolbarOptions, 'Optional explanation...');
        }

        function openQuestionModal() {
            document.getElementById('questionModal').classList.remove('hidden');
            if (!questionQuill) initQuill();
        }

        function closeQuestionModal() {
            document.getElementById('questionModal').classList.add('hidden');
        }

        function questionModalEdit() {
            document.getElementById('questionModalEdit').classList.remove('hidden');
            if (!questionQuillEdit) initQuillEdit();
        }

        function closeQuestionModalEdit() {
            document.getElementById('questionModalEdit').classList.add('hidden');
        }

        function openQuestionModalImport() {
            document.getElementById('questionModalImport').classList.remove('hidden');
        }

        function closeQuestionModalImport() {
            document.getElementById('questionModalImport').classList.add('hidden');
        }

        function updateSelectedFileName(input) {
            const label = document.getElementById('selectedFileName');
            if (input.files && input.files.length > 0) {
                const file = input.files[0];
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                label.textContent = `${file.name} (${sizeMb} MB)`;
            } else {
                label.textContent = 'Click to choose .docx or .xlsx file';
            }
        }

        function copyDocxTemplate() {
            const text = document.getElementById('docxTemplateText').textContent;
            navigator.clipboard.writeText(text).then(() => {
                sweet('success', 'Template copied to clipboard.');
            });
        }

        document.getElementById('importQuestionsForm')?.addEventListener('submit', function () {
            const btn = document.getElementById('importSubmitBtn');
            btn.disabled = true;
            btn.textContent = 'Importing... Please wait';
            btn.classList.add('opacity-75', 'cursor-not-allowed');
        });

        function saveQuestion(action, quiz_id) {
            if (pendingImageUploads > 0) {
                sweet('error', 'Please wait for image upload to finish.');
                return;
            }
            const formData = {
                quiz_id: quiz_id,
                question: questionQuill.root.innerHTML,
                question_type: document.getElementById('questionType').value,
                marks: document.getElementById('questionMarks').value,
                explanation: explanationQuill.root.innerHTML,
                options: {
                    A: option1Quill.root.innerHTML,
                    B: option2Quill.root.innerHTML,
                    C: option3Quill.root.innerHTML,
                    D: option4Quill.root.innerHTML,
                },
                answear: document.getElementById('answear').value,
            };

            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            fetch(action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify(formData)
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        sweet('success', data.message);
                        location.reload();
                    } else {
                        sweet('error', data.message || 'Failed to save question.');
                    }
                })
                .catch(error => {
                    sweet('error', error.message || 'Network error.');
                });
        }

        function updateQuestion() {
            if (pendingImageUploads > 0) {
                sweet('error', 'Please wait for image upload to finish.');
                return;
            }
            const questionIdEdit = document.getElementById('questionIdEdit').value;
            const formData = {
                question_id: questionIdEdit,
                question: questionQuillEdit.root.innerHTML,
                question_type: document.getElementById('questionTypeEdit').value,
                marks: document.getElementById('questionMarksEdit').value,
                explanation: explanationQuillEdit.root.innerHTML,
                options: {
                    A: option1QuillEdit.root.innerHTML,
                    B: option2QuillEdit.root.innerHTML,
                    C: option3QuillEdit.root.innerHTML,
                    D: option4QuillEdit.root.innerHTML,
                },
                answear: document.getElementById('answearEdit').value,
            };

            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            fetch(`/admin/questions/${questionIdEdit}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify(formData)
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        sweet('success', data.message);
                        location.reload();
                    } else {
                        sweet('error', data.message || 'Failed to update question.');
                    }
                })
                .catch(error => {
                    sweet('error', error.message || 'Network error.');
                });
        }

        function editQuestionById(id) {
            const question = window.questionsMap[id];
            if (!question) return;

            document.getElementById('questionIdEdit').value = question.id;
            document.getElementById('questionTypeEdit').value = question.question_type || 'mcq';
            document.getElementById('questionMarksEdit').value = question.marks || 1;

            questionModalEdit();

            questionQuillEdit.root.innerHTML = question.question_text || '';
            explanationQuillEdit.root.innerHTML = question.explanation || '';

            const editorMap = {
                A: option1QuillEdit,
                B: option2QuillEdit,
                C: option3QuillEdit,
                D: option4QuillEdit,
            };

            Object.values(editorMap).forEach(ed => { ed.root.innerHTML = ''; });

            (question.options || []).forEach(opt => {
                const key = String(opt.option_text || '').toUpperCase();
                if (editorMap[key]) {
                    editorMap[key].root.innerHTML = opt.option_value || '';
                }
                if (opt.is_correct) {
                    document.getElementById('answearEdit').value = key;
                }
            });
        }
    </script>
@endpush

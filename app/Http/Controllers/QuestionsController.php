<?php

namespace App\Http\Controllers;

use App\Imports\QuestionsImport;
use App\Models\options;
use App\Models\questions;
use App\Models\Quizze;
use App\Services\DocxQuestionParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class QuestionsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $quiz_id = $request->quiz_id;
        $quiz = $quiz_id ? Quizze::find($quiz_id) : null;
        $questions = questions::with(['options' => function ($query) {
            $query->orderBy('option_text');
        }])->where('quiz_id', $quiz_id)->orderBy('id')->get();

        return view('admin.questions.index', compact('questions', 'quiz_id', 'quiz'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'quiz_id' => 'required|exists:quizzes,id',
                'question' => 'required|string',
                'options' => 'required|array|min:2',
                'answear' => 'required|string',
                'question_type' => 'nullable|in:mcq,pyq',
                'marks' => 'nullable|integer|min:1',
                'explanation' => 'nullable|string',
            ]);

            DB::transaction(function () use ($request) {
                $quizId = (int) $request->quiz_id;
                $quiz = Quizze::whereKey($quizId)->lockForUpdate()->firstOrFail();
                if ($quiz->total_questions !== null && $quiz->total_questions > 0) {
                    $currentCount = questions::where('quiz_id', $quizId)->count();
                    if ($currentCount >= $quiz->total_questions) {
                        throw new \RuntimeException("Question limit reached ({$currentCount}/{$quiz->total_questions}). Cannot add more questions to this test.");
                    }
                }

                $questionText = $this->extractBase64Images($request->question, $quizId);
                $explanation = trim((string) ($request->explanation ?? ''));
                $isEmptyExplanation = $explanation === '' || $explanation === '<p><br></p>';
                $explanation = $isEmptyExplanation ? null : $this->extractBase64Images($explanation, $quizId);

                $question = questions::create([
                    'quiz_id' => $quizId,
                    'question_text' => $questionText,
                    'question_type' => $request->input('question_type', 'mcq'),
                    'marks' => (int) $request->input('marks', 1),
                    'explanation' => $explanation,
                ]);

                foreach ($request->options as $key => $value) {
                    options::create([
                        'question_id' => $question->id,
                        'option_text' => strtoupper($key),
                        'option_value' => $this->extractBase64Images((string) $value, $quizId),
                        'is_correct' => strtoupper($request->answear) === strtoupper($key) ? 1 : 0,
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Created successfully.',
            ]);
        } catch (\Throwable $th) {
            Log::error('Question store failed: ' . $th->getMessage(), ['trace' => $th->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?: 'Something went wrong.',
            ], 422);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(questions $questions)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(questions $questions)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, questions $question)
    {
        try {
            $request->validate([
                'question_id' => 'required',
                'question' => 'required|string',
                'options' => 'required|array|min:2',
                'answear' => 'required|string',
                'question_type' => 'nullable|in:mcq,pyq',
                'marks' => 'nullable|integer|min:1',
                'explanation' => 'nullable|string',
            ]);

            DB::transaction(function () use ($request, $question) {
                $quizId = (int) ($question->quiz_id ?: $request->input('quiz_id', 0));
                $questionText = $this->extractBase64Images($request->question, $quizId);
                $explanation = trim((string) ($request->explanation ?? ''));
                $isEmptyExplanation = $explanation === '' || $explanation === '<p><br></p>';
                $explanation = $isEmptyExplanation ? null : $this->extractBase64Images($explanation, $quizId);

                $question->question_text = $questionText;
                if ($request->filled('question_type')) {
                    $question->question_type = $request->input('question_type');
                }
                if ($request->filled('marks')) {
                    $question->marks = (int) $request->input('marks');
                }
                $question->explanation = $explanation;
                $question->save();

                foreach ($request->options as $key => $value) {
                    $letter = strtoupper($key);
                    options::updateOrCreate(
                        [
                            'question_id' => $question->id,
                            'option_text' => $letter,
                        ],
                        [
                            'option_value' => $this->extractBase64Images((string) $value, $quizId),
                            'is_correct' => strtoupper($request->answear) === $letter ? 1 : 0,
                        ]
                    );
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Updated successfully.',
            ]);
        } catch (\Throwable $th) {
            Log::error('Question update failed: ' . $th->getMessage(), ['trace' => $th->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?: 'Something went wrong.',
            ], 422);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(questions $question)
    {
        try {
            $question->delete();
            return response()->json([
                'success' => true,
                'message' => 'Deleted successfully.',
            ]);
        } catch (\Throwable $th) {
            Log::error('Question delete failed: ' . $th->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
            ], 500);
        }
    }

    /**
     * Upload a single image from the question rich-text editor and return its public URL.
     */
    public function uploadImage(Request $request)
    {
        try {
            $request->validate([
                'image' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:5120',
                'quiz_id' => 'nullable|integer|exists:quizzes,id',
            ]);

            $file = $request->file('image');
            $quizId = (int) $request->input('quiz_id', 0);
            $folder = $quizId > 0 ? 'question-images/quiz-' . $quizId : 'question-images/general';
            $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }

            $filename = Str::uuid()->toString() . '.' . $ext;
            $relativePath = $file->storeAs($folder, $filename, 'public');

            return response()->json([
                'success' => true,
                'url' => asset('storage/' . $relativePath),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Question image upload failed: ' . $th->getMessage(), ['trace' => $th->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload image. Please try again.',
            ], 500);
        }
    }

    /**
     * Convert any inline base64 data-URI images inside HTML to stored public URLs.
     */
    private function extractBase64Images(string $html, int $quizId = 0): string
    {
        if (!str_contains($html, 'data:image/')) {
            return $html;
        }

        $folder = $quizId > 0 ? 'question-images/quiz-' . $quizId : 'question-images/general';
        $maxBytes = 5 * 1024 * 1024;
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        $pattern = '/(<img\b[^>]*\bsrc\s*=\s*)(["\'])data:image\/([a-zA-Z0-9.+-]+);base64,([^"\']+)\2/i';

        return preg_replace_callback($pattern, function (array $matches) use ($folder, $maxBytes, $extMap) {
            $prefix = $matches[1];
            $quote = $matches[2];
            $rawBase64 = preg_replace('/\s+/', '', $matches[4]) ?? $matches[4];

            $binary = base64_decode($rawBase64, true);
            if ($binary === false || $binary === '') {
                throw new \InvalidArgumentException('One of the pasted images is invalid or corrupted.');
            }

            if (strlen($binary) > $maxBytes) {
                throw new \InvalidArgumentException('Embedded image exceeds the 5 MB size limit.');
            }

            $info = @getimagesizefromstring($binary);
            $mime = $info['mime'] ?? null;
            if (!$mime || !isset($extMap[$mime])) {
                throw new \InvalidArgumentException('Unsupported image format. Please use JPG, PNG, GIF, or WebP.');
            }

            $relativePath = $folder . '/' . Str::uuid()->toString() . '.' . $extMap[$mime];
            Storage::disk('public')->put($relativePath, $binary);

            return $prefix . $quote . asset('storage/' . $relativePath) . $quote;
        }, $html) ?? $html;
    }

    /**
     * Bulk import questions from a .docx or .xlsx file.
     */
    public function import(Request $request, DocxQuestionParser $docxParser)
    {
        $request->validate([
            'quiz_id' => 'required|exists:quizzes,id',
            'quiz_file' => 'required|file|mimes:docx,xlsx|max:51200', // up to 50MB for image-heavy docx
            'question_type' => 'nullable|in:mcq,pyq',
            'marks' => 'nullable|integer|min:1',
        ]);

        $quizId = (int) $request->input('quiz_id');
        $defaultType = $request->input('question_type', 'mcq');
        $defaultMarks = (int) $request->input('marks', 1);
        $file = $request->file('quiz_file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            $quiz = Quizze::findOrFail($quizId);
            $maxQuestions = ($quiz->total_questions !== null && $quiz->total_questions > 0)
                ? (int) $quiz->total_questions
                : null;
            $existingCount = questions::where('quiz_id', $quizId)->count();
            if ($maxQuestions !== null && $existingCount >= $maxQuestions) {
                return back()->with('error', "Question limit reached ({$existingCount}/{$maxQuestions}). Cannot import more questions into this test.");
            }

            if ($ext === 'docx') {
                $result = $docxParser->parseAndStoreImages(
                    $file->getPathname(),
                    $quizId,
                    $defaultType,
                    $defaultMarks
                );

                if (empty($result['questions'])) {
                    $detail = !empty($result['errors'])
                        ? implode(' ', array_slice($result['errors'], 0, 5))
                        : 'No {QUESTION BEGINS} ... {QUESTION ENDS} blocks were found in the document.';

                    return back()
                        ->with('error', 'No questions were imported. ' . $detail)
                        ->with('import_errors', $result['errors'])
                        ->with('import_warnings', $result['warnings']);
                }

                $importedCount = 0;
                $skippedDueToLimit = 0;
                $limitExceededMessage = null;

                DB::transaction(function () use ($quizId, $result, &$importedCount, &$skippedDueToLimit, &$limitExceededMessage) {
                    $lockedQuiz = Quizze::whereKey($quizId)->lockForUpdate()->firstOrFail();
                    $maxAllowed = ($lockedQuiz->total_questions !== null && $lockedQuiz->total_questions > 0)
                        ? (int) $lockedQuiz->total_questions
                        : null;
                    $currentCount = questions::where('quiz_id', $quizId)->count();
                    $remaining = $maxAllowed !== null ? max(0, $maxAllowed - $currentCount) : null;

                    $toImport = $result['questions'];
                    if ($remaining !== null && count($toImport) > $remaining) {
                        $skippedDueToLimit = count($toImport) - $remaining;
                        $toImport = array_slice($toImport, 0, $remaining);
                        $limitExceededMessage = "Question limit reached ({$maxAllowed}). {$skippedDueToLimit} question(s) were not imported.";
                    }

                    foreach ($toImport as $qData) {
                        $question = questions::create([
                            'quiz_id' => $quizId,
                            'question_text' => $qData['question_text'],
                            'question_type' => $qData['question_type'],
                            'marks' => $qData['marks'],
                            'explanation' => $qData['explanation'],
                        ]);

                        foreach ($qData['options'] as $letter => $optHtml) {
                            options::create([
                                'question_id' => $question->id,
                                'option_text' => $letter,
                                'option_value' => $optHtml,
                                'is_correct' => in_array($letter, $qData['correct_answers'], true) ? 1 : 0,
                            ]);
                        }
                        $importedCount++;
                    }
                });

                if ($limitExceededMessage !== null) {
                    $result['warnings'][] = $limitExceededMessage;
                }

                if ($importedCount === 0) {
                    return back()
                        ->with('error', $limitExceededMessage ?? 'No questions were imported.')
                        ->with('import_errors', $result['errors'])
                        ->with('import_warnings', $result['warnings']);
                }

                $imageNote = $result['images_saved'] > 0
                    ? " ({$result['images_saved']} image(s) extracted)"
                    : '';
                $skippedCount = count($result['errors']) + $skippedDueToLimit;
                $skippedNote = $skippedCount > 0
                    ? ", {$skippedCount} skipped"
                    : '';

                $redirect = back()->with('success', "Imported {$importedCount} question(s) successfully{$imageNote}{$skippedNote}.");

                if (!empty($result['errors'])) {
                    $redirect->with('import_errors', $result['errors']);
                }
                if (!empty($result['warnings'])) {
                    $redirect->with('import_warnings', $result['warnings']);
                }

                return $redirect;
            }

            // Excel (.xlsx) import
            $import = new QuestionsImport($quizId, $defaultType, $defaultMarks, $maxQuestions);
            Excel::import($import, $file);

            if ($import->importedCount === 0) {
                $errorMsg = $import->skippedDueToLimit > 0 && $maxQuestions !== null
                    ? "Question limit reached ({$existingCount}/{$maxQuestions}). No rows were imported."
                    : 'No valid rows were imported from the Excel file.';

                return back()
                    ->with('error', $errorMsg)
                    ->with('import_errors', $import->errors);
            }

            $skippedNote = !empty($import->errors)
                ? ', ' . count($import->errors) . ' note(s)'
                : '';

            $redirect = back()->with('success', "Imported {$import->importedCount} question(s) successfully{$skippedNote}.");
            if (!empty($import->errors)) {
                $redirect->with('import_errors', $import->errors);
            }

            return $redirect;
        } catch (\Throwable $th) {
            Log::error('Bulk question import failed: ' . $th->getMessage(), ['trace' => $th->getTraceAsString()]);
            return back()->with('error', 'Import failed: ' . $th->getMessage());
        }
    }

    /**
     * Download sample import template (.docx or .xlsx).
     */
    public function downloadSample(string $type)
    {
        if ($type === 'xlsx') {
            $path = 'sample-files/question_upload.xlsx';
            if (!Storage::disk('public')->exists($path)) {
                abort(404, 'Sample Excel file not found.');
            }
            return Storage::disk('public')->download($path, 'question_upload_sample.xlsx');
        }

        if ($type === 'docx') {
            $phpWord = new PhpWord();
            $section = $phpWord->addSection();

            $sampleLines = [
                '{QUESTION BEGINS}',
                '{QUESTION TEXT} This is sample question text. You need to replace it with your question text. You can directly copy paste images in the question or options.',
                '{OPTION 1} This is sample option text.',
                '{OPTION 2} This is second option text.',
                '{OPTION 3} You can even use images in these options',
                '{OPTION 4} D',
                '{RIGHT ANSWER} 2',
                '{EXPLANATION} No explanation available',
                '{QUESTION ENDS}',
                '',
                '{QUESTION BEGINS}',
                '{QUESTION TEXT} Which of the following is the chemical formula of water?',
                '{OPTION 1} CO2',
                '{OPTION 2} H2O',
                '{OPTION 3} O2',
                '{OPTION 4} NaCl',
                '{RIGHT ANSWER} 2',
                '{EXPLANATION} Water is made of two hydrogen atoms and one oxygen atom (H2O).',
                '{QUESTION ENDS}',
            ];

            foreach ($sampleLines as $line) {
                $section->addText($line);
            }

            $tempFile = tempnam(sys_get_temp_dir(), 'sample_docx_') . '.docx';
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tempFile);

            return response()->download($tempFile, 'question_upload_sample.docx')->deleteFileAfterSend(true);
        }

        abort(404);
    }
}

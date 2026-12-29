<?php

namespace App\Imports;

use App\Models\options;
use App\Models\questions;
use App\Models\Quizze;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionsImport implements ToCollection, WithHeadingRow
{
    protected int $quizId;
    protected string $defaultType;
    protected int $defaultMarks;
    protected ?int $maxQuestions;

    public int $importedCount = 0;
    public int $skippedDueToLimit = 0;
    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(int $quizId, string $defaultType = 'mcq', int $defaultMarks = 1, ?int $maxQuestions = null)
    {
        $this->quizId = $quizId;
        $this->defaultType = in_array($defaultType, ['mcq', 'pyq'], true) ? $defaultType : 'mcq';
        $this->defaultMarks = max(1, $defaultMarks);
        $this->maxQuestions = ($maxQuestions !== null && $maxQuestions > 0) ? $maxQuestions : null;
    }

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            $quiz = Quizze::whereKey($this->quizId)->lockForUpdate()->first();
            $maxAllowed = ($quiz && $quiz->total_questions !== null && $quiz->total_questions > 0)
                ? (int) $quiz->total_questions
                : $this->maxQuestions;
            $currentCount = questions::where('quiz_id', $this->quizId)->count();
            $remaining = $maxAllowed !== null ? max(0, $maxAllowed - $currentCount) : null;

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // heading row is row 1
                $questionText = trim((string) ($row['question'] ?? ''));

                $optionValues = [
                    'A' => trim((string) ($row['a'] ?? ($row['option_1'] ?? ''))),
                    'B' => trim((string) ($row['b'] ?? ($row['option_2'] ?? ''))),
                    'C' => trim((string) ($row['c'] ?? ($row['option_3'] ?? ''))),
                    'D' => trim((string) ($row['d'] ?? ($row['option_4'] ?? ''))),
                ];

                // Skip completely blank trailing rows
                if ($questionText === '' && implode('', $optionValues) === '') {
                    continue;
                }

                if ($remaining !== null && $remaining <= 0) {
                    $this->skippedDueToLimit++;
                    continue;
                }

                if ($questionText === '') {
                    $this->errors[] = "Row {$rowNumber}: Missing question text.";
                    continue;
                }

                $nonEmptyOptions = array_filter($optionValues, fn ($v) => $v !== '');
                if (count($nonEmptyOptions) < 2) {
                    $this->errors[] = "Row {$rowNumber}: At least 2 options are required.";
                    continue;
                }

                $rawCorrect = strtoupper(trim((string) ($row['correct'] ?? ($row['answer'] ?? ''))));
                $correctAnswers = $this->parseCorrect($rawCorrect, array_keys($nonEmptyOptions));
                if (empty($correctAnswers)) {
                    $this->errors[] = "Row {$rowNumber}: Invalid or missing correct answer ('{$rawCorrect}').";
                    continue;
                }

                $type = strtolower(trim((string) ($row['question_type'] ?? ($row['type'] ?? ''))));
                $questionType = in_array($type, ['mcq', 'pyq'], true) ? $type : $this->defaultType;

                $rawMarks = $row['marks'] ?? null;
                $marks = (is_numeric($rawMarks) && (int) $rawMarks > 0) ? (int) $rawMarks : $this->defaultMarks;

                $explanation = trim((string) ($row['explanation'] ?? ''));

                $question = questions::create([
                    'quiz_id' => $this->quizId,
                    'question_text' => $questionText,
                    'question_type' => $questionType,
                    'marks' => $marks,
                    'explanation' => $explanation !== '' ? $explanation : null,
                ]);

                foreach ($nonEmptyOptions as $letter => $val) {
                    options::create([
                        'question_id' => $question->id,
                        'option_text' => $letter,
                        'option_value' => $val,
                        'is_correct' => in_array($letter, $correctAnswers, true) ? 1 : 0,
                    ]);
                }

                $this->importedCount++;
                if ($remaining !== null) {
                    $remaining--;
                }
            }

            if ($this->skippedDueToLimit > 0 && $maxAllowed !== null) {
                $this->errors[] = "Question limit reached ({$maxAllowed}). {$this->skippedDueToLimit} row(s) were not imported.";
            }
        });
    }

    /**
     * @param array<int, string> $available
     * @return array<int, string>
     */
    private function parseCorrect(string $raw, array $available): array
    {
        if ($raw === '') {
            return [];
        }

        $tokens = preg_split('/[\s,;\/&]+/', $raw) ?: [];
        $correct = [];

        foreach ($tokens as $token) {
            $clean = trim($token, '()[]{}.:- ');
            if ($clean === '') {
                continue;
            }
            if (ctype_digit($clean)) {
                $num = (int) $clean;
                $letter = ($num >= 1 && $num <= 26) ? chr(64 + $num) : $clean;
            } else {
                $letter = strtoupper($clean);
            }
            if (in_array($letter, $available, true) && !in_array($letter, $correct, true)) {
                $correct[] = $letter;
            }
        }

        return $correct;
    }
}

<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class DocxQuestionParser
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const V_NS = 'urn:schemas-microsoft-com:vml';
    private const M_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
    private const MC_NS = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    private const MARKER_ALIASES = [
        'QUESTION BEGINS' => 'BEGIN',
        'QUESTION BEGIN' => 'BEGIN',
        'QUESTION START' => 'BEGIN',
        'QUESTION STARTS' => 'BEGIN',
        'QUESTION ENDS' => 'END',
        'QUESTION END' => 'END',
        'END' => 'END',
        'QUESTION TEXT' => 'QUESTION',
        'QUESTION' => 'QUESTION',
        'RIGHT ANSWER' => 'ANSWER',
        'CORRECT ANSWER' => 'ANSWER',
        'ANSWER' => 'ANSWER',
        'ANS' => 'ANSWER',
        'EXPLANATION' => 'EXPLANATION',
        'SOLUTION' => 'EXPLANATION',
        'QUESTION TYPE' => 'TYPE',
        'TYPE' => 'TYPE',
        'MARKS' => 'MARKS',
        'MARK' => 'MARKS',
    ];

    /** @var array<string, string> rId => zip-internal path (e.g. word/media/image1.png) */
    private array $imageRels = [];

    /** @var array<int, array{zip_path: string, ext: string, mime: string}> */
    private array $images = [];

    /** @var array<string, string> sha1 => public URL (deduplication within one import) */
    private array $savedImageCache = [];

    /** @var array<int, string> */
    private array $warnings = [];

    private ?ZipArchive $zip = null;

    /**
     * Parse a .docx file and extract validated question records + stored images.
     *
     * @return array{
     *   questions: array<int, array{
     *     question_text: string,
     *     question_type: string,
     *     marks: int,
     *     explanation: ?string,
     *     options: array<string, string>,
     *     correct_answers: array<int, string>
     *   }>,
     *   errors: array<int, string>,
     *   warnings: array<int, string>,
     *   images_saved: int,
     *   total_blocks: int
     * }
     */
    public function parseAndStoreImages(
        string $filePath,
        int $quizId,
        string $defaultType = 'mcq',
        int $defaultMarks = 1
    ): array {
        $this->imageRels = [];
        $this->images = [];
        $this->savedImageCache = [];
        $this->warnings = [];

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open the uploaded .docx file. Please make sure it is a valid Microsoft Word (.docx) document.');
        }

        $this->zip = $zip;

        try {
            $documentXml = $zip->getFromName('word/document.xml');
            if ($documentXml === false) {
                throw new RuntimeException('Invalid .docx file: word/document.xml was not found inside the archive.');
            }

            $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
            if ($relsXml !== false) {
                $this->loadRelationships($relsXml);
            }

            $dom = new DOMDocument();
            $dom->preserveWhiteSpace = true;
            $loaded = $dom->loadXML($documentXml, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT | LIBXML_PARSEHUGE);
            if (!$loaded) {
                throw new RuntimeException('Unable to read XML content from the .docx file.');
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', self::W_NS);
            $xpath->registerNamespace('r', self::R_NS);
            $xpath->registerNamespace('a', self::A_NS);
            $xpath->registerNamespace('v', self::V_NS);
            $xpath->registerNamespace('m', self::M_NS);
            $xpath->registerNamespace('mc', self::MC_NS);

            $body = $xpath->query('/w:document/w:body')->item(0);
            if (!$body) {
                throw new RuntimeException('Invalid .docx file: document body is missing.');
            }

            $lines = [];
            $this->extractContainerNodes($body, $xpath, $lines);

            $fullStream = implode("\n", $lines);
            $fullStream = $this->normalizeInlineMarkers($fullStream);

            return $this->parseQuestionBlocks($fullStream, $quizId, $defaultType, $defaultMarks);
        } finally {
            $zip->close();
            $this->zip = null;
        }
    }

    /**
     * Load image relationships from word/_rels/document.xml.rels.
     */
    private function loadRelationships(string $relsXml): void
    {
        $dom = new DOMDocument();
        if (!$dom->loadXML($relsXml, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
            return;
        }

        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            if (!$rel instanceof DOMElement) {
                continue;
            }

            $id = $rel->getAttribute('Id');
            $type = $rel->getAttribute('Type');
            $target = $rel->getAttribute('Target');
            $targetMode = strtolower($rel->getAttribute('TargetMode'));

            if ($id === '' || $target === '' || $targetMode === 'external') {
                continue;
            }

            if (stripos($type, '/image') === false && stripos($target, 'media/') === false) {
                continue;
            }

            $normalized = str_replace('\\', '/', ltrim($target, '/'));
            while (str_starts_with($normalized, '../')) {
                $normalized = substr($normalized, 3);
            }
            if (!str_starts_with($normalized, 'word/')) {
                $normalized = 'word/' . $normalized;
            }

            $this->imageRels[$id] = $normalized;
        }
    }

    /**
     * Walk block-level elements (paragraphs, tables, SDTs) in exact document order.
     *
     * @param array<int, string> $lines
     */
    private function extractContainerNodes(DOMNode $container, DOMXPath $xpath, array &$lines): void
    {
        foreach ($container->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            $local = $child->localName;
            $ns = $child->namespaceURI;

            if ($ns === self::W_NS && $local === 'p') {
                $lines[] = $this->extractParagraph($child, $xpath);
            } elseif ($ns === self::W_NS && $local === 'tbl') {
                foreach ($xpath->query('./w:tr', $child) as $row) {
                    $cellTexts = [];
                    foreach ($xpath->query('./w:tc', $row) as $cell) {
                        $cellLines = [];
                        $this->extractContainerNodes($cell, $xpath, $cellLines);
                        $cellJoined = trim(implode("\n", array_filter($cellLines, fn($l) => trim($l) !== '')));
                        if ($cellJoined !== '') {
                            $cellTexts[] = $cellJoined;
                        }
                    }
                    if (!empty($cellTexts)) {
                        $lines[] = implode("\n", $cellTexts);
                    }
                }
            } elseif ($ns === self::W_NS && $local === 'sdt') {
                $sdtContent = $xpath->query('./w:sdtContent', $child)->item(0);
                if ($sdtContent) {
                    $this->extractContainerNodes($sdtContent, $xpath, $lines);
                }
            }
        }
    }

    /**
     * Extract HTML + image placeholders from a single paragraph.
     */
    private function extractParagraph(DOMElement $paragraph, DOMXPath $xpath): string
    {
        $html = '';

        foreach ($paragraph->childNodes as $child) {
            $html .= $this->extractInlineNode($child, $xpath);
        }

        return $html;
    }

    private function extractInlineNode(DOMNode $node, DOMXPath $xpath): string
    {
        if (!$node instanceof DOMElement) {
            return '';
        }

        $ns = $node->namespaceURI;
        $local = $node->localName;

        if ($ns === self::W_NS && $local === 'del') {
            return '';
        }

        if ($ns === self::MC_NS && $local === 'AlternateContent') {
            $choice = $xpath->query('./mc:Choice', $node)->item(0);
            if ($choice instanceof DOMElement) {
                $choiceContent = '';
                foreach ($choice->childNodes as $child) {
                    $choiceContent .= $this->extractInlineNode($child, $xpath);
                }
                if ($choiceContent !== '') {
                    return $choiceContent;
                }
            }
            $fallback = $xpath->query('./mc:Fallback', $node)->item(0);
            if ($fallback instanceof DOMElement) {
                $fallbackContent = '';
                foreach ($fallback->childNodes as $child) {
                    $fallbackContent .= $this->extractInlineNode($child, $xpath);
                }
                return $fallbackContent;
            }
            return '';
        }

        if ($ns === self::W_NS && $local === 'r') {
            return $this->extractRun($node, $xpath);
        }

        if ($ns === self::W_NS && in_array($local, ['hyperlink', 'ins', 'smartTag', 'fldSimple', 'sdtContent', 'sdt'], true)) {
            $out = '';
            foreach ($node->childNodes as $child) {
                $out .= $this->extractInlineNode($child, $xpath);
            }
            return $out;
        }

        if ($ns === self::M_NS && in_array($local, ['oMathPara', 'oMath'], true)) {
            return $this->extractMathNode($node);
        }

        if ($ns === self::W_NS && ($local === 'drawing' || $local === 'pict' || $local === 'object')) {
            return $this->extractImagesFromNode($node, $xpath);
        }

        return '';
    }

    /**
     * Extract formatted text, line breaks, and embedded images from a w:r run.
     */
    private function extractRun(DOMElement $run, DOMXPath $xpath): string
    {
        $bold = false;
        $italic = false;
        $underline = false;
        $strike = false;
        $vertAlign = null;

        $rPr = $xpath->query('./w:rPr', $run)->item(0);
        if ($rPr instanceof DOMElement) {
            $bNode = $xpath->query('./w:b', $rPr)->item(0);
            if ($bNode instanceof DOMElement && !$this->isXmlFalse($bNode->getAttributeNS(self::W_NS, 'val'))) {
                $bold = true;
            }

            $iNode = $xpath->query('./w:i', $rPr)->item(0);
            if ($iNode instanceof DOMElement && !$this->isXmlFalse($iNode->getAttributeNS(self::W_NS, 'val'))) {
                $italic = true;
            }

            $uNode = $xpath->query('./w:u', $rPr)->item(0);
            if ($uNode instanceof DOMElement) {
                $uVal = strtolower($uNode->getAttributeNS(self::W_NS, 'val'));
                if ($uVal !== 'none' && $uVal !== '0' && $uVal !== 'false') {
                    $underline = true;
                }
            }

            $sNode = $xpath->query('./w:strike', $rPr)->item(0);
            if ($sNode instanceof DOMElement && !$this->isXmlFalse($sNode->getAttributeNS(self::W_NS, 'val'))) {
                $strike = true;
            }

            $vNode = $xpath->query('./w:vertAlign', $rPr)->item(0);
            if ($vNode instanceof DOMElement) {
                $vVal = strtolower($vNode->getAttributeNS(self::W_NS, 'val'));
                if (in_array($vVal, ['superscript', 'subscript'], true)) {
                    $vertAlign = $vVal;
                }
            }
        }

        $segments = [];
        $textBuffer = '';

        $flushText = function () use (&$segments, &$textBuffer, $bold, $italic, $underline, $strike, $vertAlign) {
            if ($textBuffer === '') {
                return;
            }
            $segments[] = $this->applyRunFormatting($textBuffer, $bold, $italic, $underline, $strike, $vertAlign);
            $textBuffer = '';
        };

        foreach ($run->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            $ns = $child->namespaceURI;
            $local = $child->localName;

            if ($ns === self::W_NS && $local === 't') {
                $textBuffer .= htmlspecialchars($child->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            } elseif ($ns === self::W_NS && $local === 'tab') {
                $textBuffer .= ' ';
            } elseif ($ns === self::W_NS && ($local === 'br' || $local === 'cr')) {
                $flushText();
                $segments[] = "\n";
            } elseif ($ns === self::W_NS && $local === 'noBreakHyphen') {
                $textBuffer .= '-';
            } elseif ($ns === self::W_NS && ($local === 'drawing' || $local === 'pict' || $local === 'object')) {
                $flushText();
                $segments[] = $this->extractImagesFromNode($child, $xpath);
            } elseif ($ns === self::MC_NS && $local === 'AlternateContent') {
                $flushText();
                $segments[] = $this->extractInlineNode($child, $xpath);
            } elseif ($ns === self::M_NS && in_array($local, ['oMathPara', 'oMath'], true)) {
                $flushText();
                $segments[] = $this->extractMathNode($child);
            }
        }

        $flushText();

        return implode('', $segments);
    }

    private function applyRunFormatting(
        string $escapedText,
        bool $bold,
        bool $italic,
        bool $underline,
        bool $strike,
        ?string $vertAlign
    ): string {
        if (trim(html_entity_decode($escapedText, ENT_QUOTES, 'UTF-8')) === '') {
            return $escapedText;
        }

        // Preserve leading/trailing spaces outside formatting tags for clean HTML
        preg_match('/^(\s*)(.*?)(\s*)$/s', $escapedText, $m);
        $lead = $m[1] ?? '';
        $core = $m[2] ?? $escapedText;
        $trail = $m[3] ?? '';

        if ($core === '') {
            return $escapedText;
        }

        if ($vertAlign === 'superscript') {
            $core = '<sup>' . $core . '</sup>';
        } elseif ($vertAlign === 'subscript') {
            $core = '<sub>' . $core . '</sub>';
        }
        if ($strike) {
            $core = '<s>' . $core . '</s>';
        }
        if ($underline) {
            $core = '<u>' . $core . '</u>';
        }
        if ($italic) {
            $core = '<em>' . $core . '</em>';
        }
        if ($bold) {
            $core = '<strong>' . $core . '</strong>';
        }

        return $lead . $core . $trail;
    }

    /**
     * Extract embedded image placeholders from DrawingML / VML nodes.
     */
    private function extractImagesFromNode(DOMElement $node, DOMXPath $xpath): string
    {
        $tokens = [];

        // DrawingML images (modern Word .docx)
        foreach ($xpath->query('.//a:blip', $node) as $blip) {
            if (!$blip instanceof DOMElement) {
                continue;
            }
            $rId = $blip->getAttributeNS(self::R_NS, 'embed');
            if ($rId !== '') {
                $token = $this->registerImage($rId);
                if ($token !== null) {
                    $tokens[] = $token;
                }
            }
        }

        // VML images (legacy / pasted / Equation image fallbacks)
        if (empty($tokens)) {
            foreach ($xpath->query('.//v:imagedata', $node) as $imgData) {
                if (!$imgData instanceof DOMElement) {
                    continue;
                }
                $rId = $imgData->getAttributeNS(self::R_NS, 'id');
                if ($rId !== '') {
                    $token = $this->registerImage($rId);
                    if ($token !== null) {
                        $tokens[] = $token;
                    }
                }
            }
        }

        return implode(' ', $tokens);
    }

    private function registerImage(string $rId): ?string
    {
        if (!isset($this->imageRels[$rId])) {
            return null;
        }

        $zipPath = $this->imageRels[$rId];
        $ext = strtolower(pathinfo($zipPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            'svg' => 'image/svg+xml',
            'emf' => 'image/emf',
            'wmf' => 'image/wmf',
        ];

        $index = count($this->images);
        $this->images[$index] = [
            'zip_path' => $zipPath,
            'ext' => $ext ?: 'png',
            'mime' => $mimeMap[$ext] ?? 'application/octet-stream',
        ];

        return '[[__DOCX_IMG_' . $index . '__]]';
    }

    /**
     * Extract Word OMML math nodes into readable HTML/text (fractions, powers, subscripts, roots).
     */
    private function extractMathNode(DOMNode $node): string
    {
        if (!$node instanceof DOMElement) {
            return '';
        }

        $local = $node->localName;

        if ($node->namespaceURI === self::M_NS) {
            if ($local === 't') {
                return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            if ($local === 'f') {
                $num = $this->childByLocalName($node, 'num');
                $den = $this->childByLocalName($node, 'den');
                $numStr = $num ? $this->extractMathChildren($num) : '';
                $denStr = $den ? $this->extractMathChildren($den) : '';
                return '(' . $numStr . ')/(' . $denStr . ')';
            }

            if ($local === 'sSup') {
                $base = $this->childByLocalName($node, 'e');
                $sup = $this->childByLocalName($node, 'sup');
                return ($base ? $this->extractMathChildren($base) : '')
                    . '<sup>' . ($sup ? $this->extractMathChildren($sup) : '') . '</sup>';
            }

            if ($local === 'sSub') {
                $base = $this->childByLocalName($node, 'e');
                $sub = $this->childByLocalName($node, 'sub');
                return ($base ? $this->extractMathChildren($base) : '')
                    . '<sub>' . ($sub ? $this->extractMathChildren($sub) : '') . '</sub>';
            }

            if ($local === 'sSubSup') {
                $base = $this->childByLocalName($node, 'e');
                $sub = $this->childByLocalName($node, 'sub');
                $sup = $this->childByLocalName($node, 'sup');
                return ($base ? $this->extractMathChildren($base) : '')
                    . '<sub>' . ($sub ? $this->extractMathChildren($sub) : '') . '</sub>'
                    . '<sup>' . ($sup ? $this->extractMathChildren($sup) : '') . '</sup>';
            }

            if ($local === 'rad') {
                $deg = $this->childByLocalName($node, 'deg');
                $base = $this->childByLocalName($node, 'e');
                $degStr = $deg ? trim($this->extractMathChildren($deg)) : '';
                $baseStr = $base ? $this->extractMathChildren($base) : '';
                return ($degStr !== '' ? '<sup>' . $degStr . '</sup>' : '') . '&radic;(' . $baseStr . ')';
            }

            if (in_array($local, ['rPr', 'fPr', 'sSupPr', 'sSubPr', 'radPr', 'ctrlPr', 'oMathParaPr'], true)) {
                return '';
            }
        }

        return $this->extractMathChildren($node);
    }

    private function extractMathChildren(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= $this->extractMathNode($child);
        }
        return $out;
    }

    private function childByLocalName(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }
        return null;
    }

    /**
     * Strip accidental formatting HTML tags inside known {MARKER} delimiters so
     * Word split-runs (like <b>{QUESTION</b> <b>TEXT}</b>) always match cleanly.
     */
    private function normalizeInlineMarkers(string $stream): string
    {
        return preg_replace_callback('/\{((?:(?!\{|\}).){1,80})\}/s', function (array $match) {
            $inner = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $inner = strtoupper(trim(preg_replace('/\s+/', ' ', $inner)));

            if (isset(self::MARKER_ALIASES[$inner])) {
                return '{' . $inner . '}';
            }

            if (preg_match('/^OPTION\s*([1-9][0-9]?|[A-F])$/', $inner, $optMatch)) {
                return '{OPTION ' . $optMatch[1] . '}';
            }

            return $match[0];
        }, $stream) ?? $stream;
    }

    /**
     * Split normalized document stream into structured question records.
     *
     * @return array{
     *   questions: array<int, array<string, mixed>>,
     *   errors: array<int, string>,
     *   warnings: array<int, string>,
     *   images_saved: int,
     *   total_blocks: int
     * }
     */
    private function parseQuestionBlocks(
        string $fullStream,
        int $quizId,
        string $defaultType,
        int $defaultMarks
    ): array {
        $markerPattern = '/\{('
            . 'QUESTION BEGINS|QUESTION BEGIN|QUESTION START|QUESTION STARTS|'
            . 'QUESTION ENDS|QUESTION END|END|'
            . 'QUESTION TEXT|QUESTION|'
            . 'OPTION\s+(?:[1-9][0-9]?|[A-F])|'
            . 'RIGHT ANSWER|CORRECT ANSWER|ANSWER|ANS|'
            . 'EXPLANATION|SOLUTION|'
            . 'QUESTION TYPE|TYPE|'
            . 'MARKS|MARK'
            . ')\}/i';

        $blocks = $this->splitIntoBlocks($fullStream);

        $parsedQuestions = [];
        $errors = [];

        foreach ($blocks as $blockIndex => $block) {
            $qNumber = $blockIndex + 1;

            if (trim(strip_tags($block)) === '' && !str_contains($block, '[[__DOCX_IMG_')) {
                continue;
            }

            preg_match_all($markerPattern, $block, $matches, PREG_OFFSET_CAPTURE);

            if (empty($matches[0])) {
                continue;
            }

            $sections = [
                'QUESTION' => '',
                'OPTIONS' => [],
                'ANSWER' => '',
                'EXPLANATION' => '',
                'TYPE' => '',
                'MARKS' => '',
            ];

            $count = count($matches[0]);
            for ($i = 0; $i < $count; $i++) {
                $fullTag = $matches[0][$i][0];
                $tagOffset = $matches[0][$i][1];
                $rawName = strtoupper(trim(preg_replace('/\s+/', ' ', $matches[1][$i][0])));

                $contentStart = $tagOffset + strlen($fullTag);
                $contentEnd = ($i + 1 < $count) ? $matches[0][$i + 1][1] : strlen($block);
                $rawContent = substr($block, $contentStart, $contentEnd - $contentStart);

                if (preg_match('/^OPTION\s+([1-9][0-9]?|[A-F])$/', $rawName, $optMatch)) {
                    $letter = $this->optionIdentifierToLetter($optMatch[1]);
                    $sections['OPTIONS'][$letter] = $rawContent;
                    continue;
                }

                $canonical = self::MARKER_ALIASES[$rawName] ?? null;
                if ($canonical === null || $canonical === 'BEGIN' || $canonical === 'END') {
                    continue;
                }

                if ($canonical === 'QUESTION') {
                    $sections['QUESTION'] .= ($sections['QUESTION'] !== '' ? "\n" : '') . $rawContent;
                } else {
                    $sections[$canonical] = $rawContent;
                }
            }

            $questionCleanRaw = $this->trimRichContent($sections['QUESTION']);
            if ($questionCleanRaw === '') {
                $errors[] = "Question #{$qNumber}: Missing {QUESTION TEXT}.";
                continue;
            }

            if (count($sections['OPTIONS']) < 2) {
                $errors[] = "Question #{$qNumber}: Found only " . count($sections['OPTIONS']) . ' option(s). At least 2 options are required.';
                continue;
            }

            ksort($sections['OPTIONS']);
            $cleanedOptionsRaw = [];
            foreach ($sections['OPTIONS'] as $letter => $optRaw) {
                $cleaned = $this->trimRichContent($optRaw);
                if ($cleaned === '') {
                    $errors[] = "Question #{$qNumber}: Option {$letter} is empty.";
                    continue 2;
                }
                $cleanedOptionsRaw[$letter] = $cleaned;
            }

            $correctAnswers = $this->parseCorrectAnswers($sections['ANSWER'], array_keys($cleanedOptionsRaw));
            if (empty($correctAnswers)) {
                $answerDisplay = trim(strip_tags($sections['ANSWER']));
                $errors[] = "Question #{$qNumber}: Invalid or missing {RIGHT ANSWER} ('{$answerDisplay}'). Expected 1-" . count($cleanedOptionsRaw) . ' or ' . implode('/', array_keys($cleanedOptionsRaw)) . '.';
                continue;
            }

            // Question type
            $typeText = strtolower(trim(strip_tags($sections['TYPE'])));
            $questionType = in_array($typeText, ['mcq', 'pyq'], true) ? $typeText : $defaultType;

            // Marks
            $marksText = trim(strip_tags($sections['MARKS']));
            $marks = (is_numeric($marksText) && (int) $marksText > 0) ? (int) $marksText : $defaultMarks;

            // Explanation (optional)
            $explanationRaw = $this->trimRichContent($sections['EXPLANATION']);

            // Store images ONLY now that the question passed validation
            $questionHtml = $this->formatAsHtml($this->replaceImagePlaceholders($questionCleanRaw, $quizId, $qNumber));
            $optionsHtml = [];
            foreach ($cleanedOptionsRaw as $letter => $optRaw) {
                $optionsHtml[$letter] = $this->formatAsHtml($this->replaceImagePlaceholders($optRaw, $quizId, $qNumber));
            }
            $explanationHtml = $explanationRaw !== ''
                ? $this->formatAsHtml($this->replaceImagePlaceholders($explanationRaw, $quizId, $qNumber))
                : null;

            $parsedQuestions[] = [
                'question_text' => $questionHtml,
                'question_type' => $questionType,
                'marks' => $marks,
                'explanation' => $explanationHtml,
                'options' => $optionsHtml,
                'correct_answers' => $correctAnswers,
            ];
        }

        return [
            'questions' => $parsedQuestions,
            'errors' => $errors,
            'warnings' => $this->warnings,
            'images_saved' => count($this->savedImageCache),
            'total_blocks' => count($blocks),
        ];
    }

    /**
     * Split full document text into question blocks using {QUESTION BEGINS}/{QUESTION ENDS}
     * (with safe fallback if END is omitted or only {QUESTION TEXT} markers exist).
     *
     * @return array<int, string>
     */
    private function splitIntoBlocks(string $fullStream): array
    {
        if (preg_match('/\{(?:QUESTION BEGINS|QUESTION BEGIN|QUESTION START|QUESTION STARTS)\}/i', $fullStream)) {
            $parts = preg_split(
                '/\{(?:QUESTION BEGINS|QUESTION BEGIN|QUESTION START|QUESTION STARTS)\}/i',
                $fullStream
            );

            $blocks = [];
            // Skip preamble before the first {QUESTION BEGINS}
            foreach (array_slice($parts ?: [], 1) as $part) {
                $endSplit = preg_split('/\{(?:QUESTION ENDS|QUESTION END|END)\}/i', $part, 2);
                $block = $endSplit[0] ?? $part;
                if (trim(strip_tags($block)) !== '' || str_contains($block, '[[__DOCX_IMG_')) {
                    $blocks[] = $block;
                }
            }
            return $blocks;
        }

        // Fallback: split by {QUESTION TEXT} / {QUESTION} if user omitted BEGINS/ENDS
        if (preg_match('/\{QUESTION TEXT\}/i', $fullStream)) {
            $parts = preg_split('/(?=\{QUESTION TEXT\})/i', $fullStream);
            $blocks = [];
            foreach ($parts ?: [] as $part) {
                if (stripos($part, '{QUESTION TEXT}') !== false) {
                    $endSplit = preg_split('/\{(?:QUESTION ENDS|QUESTION END|END)\}/i', $part, 2);
                    $blocks[] = $endSplit[0] ?? $part;
                }
            }
            return $blocks;
        }

        return [];
    }

    private function optionIdentifierToLetter(string $identifier): string
    {
        $id = strtoupper(trim($identifier));
        if (ctype_digit($id)) {
            $num = (int) $id;
            if ($num >= 1 && $num <= 26) {
                return chr(64 + $num);
            }
        }
        return $id;
    }

    /**
     * Parse right answer marker value into array of option letters (e.g. ['B'] or ['A', 'C']).
     *
     * @param array<int, string> $availableLetters
     * @return array<int, string>
     */
    private function parseCorrectAnswers(string $rawAnswer, array $availableLetters): array
    {
        $plain = html_entity_decode(strip_tags($rawAnswer), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = strtoupper(trim($plain));

        if ($plain === '') {
            return [];
        }

        // Strip common prefixes like "ANSWER:", "OPTION", "OPT"
        $plain = preg_replace('/\b(OPTION|OPT|ANS|ANSWER)\b\.?\s*:?/i', '', $plain) ?? $plain;

        $tokens = preg_split('/[\s,;\/&]+/', trim($plain)) ?: [];
        $correct = [];

        foreach ($tokens as $token) {
            $clean = trim($token, "()[]{}.:- \t\n\r\0\x0B");
            if ($clean === '') {
                continue;
            }

            $letter = ctype_digit($clean) ? $this->optionIdentifierToLetter($clean) : $clean;
            if (in_array($letter, $availableLetters, true) && !in_array($letter, $correct, true)) {
                $correct[] = $letter;
            }
        }

        return $correct;
    }

    /**
     * Replace [[__DOCX_IMG_N__]] placeholders with stored public <img> tags.
     */
    private function replaceImagePlaceholders(string $content, int $quizId, int $qNumber): string
    {
        return preg_replace_callback('/\[\[__DOCX_IMG_(\d+)__\]\]/', function (array $m) use ($quizId, $qNumber) {
            $idx = (int) $m[1];
            if (!isset($this->images[$idx]) || !$this->zip) {
                return '';
            }

            $meta = $this->images[$idx];
            $binary = $this->zip->getFromName($meta['zip_path']);
            if ($binary === false || $binary === '') {
                $this->warnings[] = "Question #{$qNumber}: Embedded image ({$meta['zip_path']}) could not be extracted.";
                return '';
            }

            $ext = strtolower($meta['ext']);
            if (in_array($ext, ['emf', 'wmf'], true)) {
                $this->warnings[] = "Question #{$qNumber}: Image ({$meta['zip_path']}) is in .{$ext} vector format which browsers cannot display directly. Convert it to PNG/JPG in Word for best display.";
            }

            $hash = sha1($binary);
            if (!isset($this->savedImageCache[$hash])) {
                $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'png';
                $relativePath = 'question-imports/quiz-' . $quizId . '/' . Str::uuid()->toString() . '.' . $safeExt;
                Storage::disk('public')->put($relativePath, $binary);
                $this->savedImageCache[$hash] = asset('storage/' . $relativePath);
            }

            $url = htmlspecialchars($this->savedImageCache[$hash], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return '<img src="' . $url . '" alt="Question image" class="max-w-full h-auto rounded-lg my-2" />';
        }, $content) ?? $content;
    }

    private function trimRichContent(string $raw): string
    {
        // Remove leading/trailing whitespace, non-breaking spaces, and empty lines
        $clean = preg_replace("/\r\n|\r/", "\n", $raw) ?? $raw;
        $clean = trim($clean, " \t\n\r\0\x0B");
        $clean = preg_replace("/^(\x{00A0}|&nbsp;|\s)+|(\x{00A0}|&nbsp;|\s)+$/u", '', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Format clean rich content with paragraphs/line breaks suitable for Quill and web/mobile APIs.
     */
    private function formatAsHtml(string $content): string
    {
        $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;
        $lines = explode("\n", $content);
        $paragraphs = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            $paragraphs[] = '<p>' . $trimmed . '</p>';
        }

        if (empty($paragraphs)) {
            return '';
        }

        return implode('', $paragraphs);
    }

    private function isXmlFalse(string $val): bool
    {
        $v = strtolower(trim($val));
        return in_array($v, ['0', 'false', 'off', 'none'], true);
    }
}

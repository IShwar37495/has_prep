<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable(['quiz_id', 'number', 'question', 'options', 'correct_option', 'explanation'])]
class Question extends Model
{
    protected $casts = [
        'options' => 'array',
        'number' => 'integer',
        'correct_option' => 'integer',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    protected function question(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : static::normalizeFormattedText($value),
        );
    }

    protected function explanation(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : static::normalizeFormattedText($value),
        );
    }

    /**
     * Inject line breaks before common UPSC/HAS list markers so a question pasted
     * as one long line (e.g. "... ? 1. Foo 2. Bar 3. Baz") renders as a tidy
     * multi-line block. Idempotent: text that already has \n in the right places
     * is left untouched.
     */
    public static function normalizeFormattedText(string $text): string
    {
        $text = \str_replace(["\r\n", "\r"], "\n", $text);

        $breakBefore = [
            '\d{1,2}[.)]\s+',
            '\([a-z]\)\s+',
            '\([ivx]{1,5}\)\s+',
            'Statement[\s-]+\d+',
            'List\s*[-\x{2013}\x{2014}]\s*[IVX]+',
            'Column\s+[IVX]+',
            'Which\s+(?:of|one)\b',
            'How\s+many\b',
            'Select\s+the\b',
            'Choose\s+the\b',
            'Consider\s+the\s+following\b',
            'Assertion\s*\(\s*A\s*\)',
            'Reason\s*\(\s*R\s*\)',
        ];

        foreach ($breakBefore as $pattern) {
            $text = \preg_replace('/(?<=\S)[ \t]+(?=' . $pattern . ')/u', "\n", $text);
        }

        $text = \preg_replace("/\n{3,}/", "\n\n", $text);

        return \trim($text);
    }

    /**
     * Parse a JSON string of questions into rows ready for createMany().
     *
     * Expected shape: array of objects, each with:
     *  - number (int, unique within payload)
     *  - question (non-empty string)
     *  - options (array of >=2 non-empty strings)
     *  - answer (int, 1-based index into options)
     *  - explanation (optional string)
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException keyed against `questions_json`.
     */
    public static function parseQuestionsJson(?string $json): array
    {
        $raw = (string) $json;

        $decoded = \json_decode($raw, true);

        if ($decoded === null && \json_last_error() !== \JSON_ERROR_NONE) {
            $repaired = static::repairJson($raw);
            $decoded = \json_decode($repaired, true);

            if ($decoded === null && \json_last_error() !== \JSON_ERROR_NONE) {
                static::fail(
                    'Could not parse JSON: ' . \json_last_error_msg()
                    . '. Check for mismatched brackets, missing commas, or single quotes used in place of double quotes.'
                );
            }
        }

        if (! \is_array($decoded) || ! \array_is_list($decoded) || $decoded === []) {
            static::fail('Questions JSON must be a non-empty array.');
        }

        $rows = [];
        $seenNumbers = [];

        foreach ($decoded as $i => $item) {
            $pos = $i + 1;

            if (! \is_array($item)) {
                static::fail("Item #{$pos} must be an object.");
            }

            $number = $item['number'] ?? null;
            $question = $item['question'] ?? null;
            $options = $item['options'] ?? null;
            $answer = $item['answer'] ?? null;
            $explanation = $item['explanation'] ?? null;

            if (! \is_int($number) || $number < 1) {
                static::fail("Item #{$pos}: `number` must be a positive integer.");
            }
            if (isset($seenNumbers[$number])) {
                static::fail("Item #{$pos}: `number` {$number} is duplicated.");
            }
            $seenNumbers[$number] = true;

            if (! \is_string($question) || \trim($question) === '') {
                static::fail("Item #{$pos}: `question` must be a non-empty string.");
            }
            if (! \is_array($options) || ! \array_is_list($options) || \count($options) < 2) {
                static::fail("Item #{$pos}: `options` must be an array of at least 2 strings.");
            }
            foreach ($options as $opt) {
                if (! \is_string($opt) || \trim($opt) === '') {
                    static::fail("Item #{$pos}: every option must be a non-empty string.");
                }
            }
            if (! \is_int($answer) || $answer < 1 || $answer > \count($options)) {
                static::fail("Item #{$pos}: `answer` must be a 1-based index within options.");
            }
            if ($explanation !== null && ! \is_string($explanation)) {
                static::fail("Item #{$pos}: `explanation` must be a string when provided.");
            }

            $rows[] = [
                'number' => $number,
                'question' => \trim($question),
                'options' => $options,
                'correct_option' => $answer,
                'explanation' => $explanation !== null ? \trim($explanation) : null,
            ];
        }

        return $rows;
    }

    private static function fail(string $message): void
    {
        throw ValidationException::withMessages(['data.questions_json' => $message]);
    }

    /**
     * Try to repair common JSON pasting mistakes: markdown code fences, BOMs,
     * smart quotes, JS-style comments, and trailing commas. Never touches
     * content inside string literals.
     */
    private static function repairJson(string $json): string
    {
        if (\str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = \substr($json, 3);
        }

        $json = \trim($json);

        $json = \preg_replace('/^```(?:json|JSON)?[ \t]*\r?\n?/', '', $json);
        $json = \preg_replace('/\r?\n?[ \t]*```\s*$/', '', $json);
        $json = \trim($json);

        $json = \strtr($json, [
            "\u{201C}" => '"',
            "\u{201D}" => '"',
            "\u{2018}" => "'",
            "\u{2019}" => "'",
            "\u{2013}" => '-',
            "\u{2014}" => '-',
            "\u{00A0}" => ' ',
        ]);

        return static::stripJsonExtras($json);
    }

    /**
     * Single-pass walker that strips //-line comments, /*-block comments and
     * trailing commas before `]` / `}`, while leaving string-literal content
     * (including any of those characters appearing inside strings) untouched.
     */
    private static function stripJsonExtras(string $json): string
    {
        $out = '';
        $i = 0;
        $len = \strlen($json);
        $inString = false;

        while ($i < $len) {
            $c = $json[$i];
            $n = $i + 1 < $len ? $json[$i + 1] : '';

            if ($inString) {
                if ($c === '\\' && $i + 1 < $len) {
                    $out .= $c . $n;
                    $i += 2;
                    continue;
                }
                if ($c === '"') {
                    $inString = false;
                }
                $out .= $c;
                $i++;
                continue;
            }

            if ($c === '"') {
                $inString = true;
                $out .= $c;
                $i++;
                continue;
            }

            if ($c === '/' && $n === '/') {
                $i += 2;
                while ($i < $len && $json[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($c === '/' && $n === '*') {
                $i += 2;
                while ($i + 1 < $len && ! ($json[$i] === '*' && $json[$i + 1] === '/')) {
                    $i++;
                }
                $i += 2;
                continue;
            }

            if ($c === ',') {
                $j = $i + 1;
                while ($j < $len && \ctype_space($json[$j])) {
                    $j++;
                }
                if ($j < $len && ($json[$j] === ']' || $json[$j] === '}')) {
                    $i++;
                    continue;
                }
            }

            $out .= $c;
            $i++;
        }

        return $out;
    }
}

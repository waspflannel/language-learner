<?php

namespace App\Services;

use App\Enums\PartOfSpeech;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CsvImporter
{
    private const COLUMNS = ['word', 'romanized', 'translation', 'part_of_speech'];

    private const MAX_LENGTH = 255;

    /**
     * @return list<array{line:int, word:string, romanized:?string, translation:string, part_of_speech:?string, status:'ok'|'duplicate'|'error', error:?string}>
     */
    public function preview(Deck $deck, string $csvText): array
    {
        $existingWords = array_flip($deck->cards()->pluck('word')->all());
        $seenWords = [];
        $rows = [];

        foreach ($this->parseRows($csvText) as $line => $cells) {
            $row = $this->toRow($line, $cells);
            $word = $row['word'];

            if ($row['status'] === 'ok' && (isset($existingWords[$word]) || isset($seenWords[$word]))) {
                $row['status'] = 'duplicate';
            }

            if ($word !== '') {
                $seenWords[$word] = true;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Imports only rows whose preview status is 'ok'.
     *
     * @return array{created:int, duplicates:int, errors:int}
     */
    public function import(Deck $deck, string $csvText): array
    {
        $rows = $this->preview($deck, $csvText);
        $okRows = array_filter($rows, fn (array $row) => $row['status'] === 'ok');

        DB::transaction(function () use ($deck, $okRows) {
            foreach ($okRows as $row) {
                $deck->cards()->save(new Card([
                    'word' => $row['word'],
                    'romanized' => $row['romanized'],
                    'translation' => $row['translation'],
                    'part_of_speech' => $row['part_of_speech'],
                ]));
            }
        });

        return [
            'created' => count($okRows),
            'duplicates' => count(array_filter($rows, fn (array $row) => $row['status'] === 'duplicate')),
            'errors' => count(array_filter($rows, fn (array $row) => $row['status'] === 'error')),
        ];
    }

    /**
     * Excel's "Unicode text" export is UTF-16 with a BOM, so convert that. Any other
     * non-UTF-8 encoding (e.g. Windows-1256) can't be guessed reliably, so ask for UTF-8.
     *
     * @throws ValidationException
     */
    public function toUtf8(string $csvText): string
    {
        $csvText = match (true) {
            str_starts_with($csvText, "\xFF\xFE") => mb_convert_encoding(substr($csvText, 2), 'UTF-8', 'UTF-16LE'),
            str_starts_with($csvText, "\xFE\xFF") => mb_convert_encoding(substr($csvText, 2), 'UTF-8', 'UTF-16BE'),
            default => $csvText,
        };

        if (! mb_check_encoding($csvText, 'UTF-8')) {
            throw ValidationException::withMessages([
                'csv' => 'This file isn\'t UTF-8 text. Save the file as CSV UTF-8 (in Excel: File > Save As > "CSV UTF-8") and try again.',
            ]);
        }

        return str_starts_with($csvText, "\xEF\xBB\xBF") ? substr($csvText, 3) : $csvText;
    }

    /**
     * Splits CSV text into trimmed cells keyed by the physical line each record
     * starts on, skipping blank lines and an optional header row.
     *
     * @return array<int, list<string>>
     */
    private function parseRows(string $csvText): array
    {
        $csvText = str_replace(["\r\n", "\r"], "\n", $this->toUtf8($csvText));

        // fgetcsv on a stream keeps quoted fields containing commas or newlines intact.
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Could not open a temporary stream to parse the CSV.');
        }
        fwrite($stream, $csvText);
        rewind($stream);

        $rows = [];
        $nextLine = 1;

        while (($cells = fgetcsv($stream, escape: '')) !== false) {
            // A quoted field may span several lines; its embedded newlines are the extra lines consumed.
            $line = $nextLine;
            $nextLine += 1 + substr_count(implode('', $cells), "\n");
            $cells = array_map(fn (?string $cell) => trim((string) $cell), $cells);

            if (implode('', $cells) === '') {
                continue;
            }

            if ($rows === [] && $this->isHeaderRow($cells)) {
                continue;
            }

            $rows[$line] = $cells;
        }

        fclose($stream);

        return $rows;
    }

    /**
     * @param  list<string>  $cells
     */
    private function isHeaderRow(array $cells): bool
    {
        return strtolower($cells[0]) === 'word';
    }

    /**
     * @param  list<string>  $cells
     * @return array{line:int, word:string, romanized:?string, translation:string, part_of_speech:?string, status:'ok'|'duplicate'|'error', error:?string}
     */
    private function toRow(int $line, array $cells): array
    {
        $error = $this->validateRow($cells);

        return [
            'line' => $line,
            'word' => $cells[0] ?? '',
            'romanized' => ($cells[1] ?? '') ?: null,
            'translation' => $cells[2] ?? '',
            'part_of_speech' => PartOfSpeech::normalize($cells[3] ?? null),
            'status' => $error === null ? 'ok' : 'error',
            'error' => $error,
        ];
    }

    /**
     * @param  list<string>  $cells
     */
    private function validateRow(array $cells): ?string
    {
        if (count($cells) > count(self::COLUMNS)) {
            return 'Too many columns (expected at most '.count(self::COLUMNS).').';
        }

        if (($cells[0] ?? '') === '') {
            return 'Missing word.';
        }

        if (($cells[2] ?? '') === '') {
            return 'Missing translation.';
        }

        foreach ($cells as $index => $cell) {
            if (mb_strlen($cell) > self::MAX_LENGTH) {
                $column = str_replace('_', ' ', self::COLUMNS[$index]);

                return ucfirst($column).' is longer than '.self::MAX_LENGTH.' characters.';
            }
        }

        return null;
    }
}

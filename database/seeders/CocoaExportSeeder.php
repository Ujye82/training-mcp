<?php

namespace Database\Seeders;

use App\Models\CocoaExport;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;
use SplFileObject;

class CocoaExportSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $path = base_path('SampelData.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV file not found: {$path}");
        }

        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::DROP_NEW_LINE);

        $now = now();
        $rows = [];

        foreach ($file as $index => $line) {
            if ($index < 2) {
                continue;
            }

            if (! is_string($line)) {
                continue;
            }

            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $tokens = str_getcsv($line);

            if (! is_array($tokens) || $tokens === []) {
                continue;
            }

            $row = self::parseTokens($tokens, $line);

            $year = self::toInt($row[0]);

            if (! $year) {
                continue;
            }

            $rows[] = [
                'year' => $year,
                'cocoa_beans_quantity_ton' => self::toInt($row[1]),
                'cocoa_beans_value_rm_thousand' => self::toInt($row[2]),
                'cocoa_beans_fob_rm_per_ton' => self::toInt($row[3]),
                'cocoa_shell_quantity_ton' => self::toInt($row[4]),
                'cocoa_shell_value_rm_thousand' => self::toInt($row[5]),
                'cocoa_shell_fob_rm_per_ton' => self::toInt($row[6]),
                'cocoa_cake_undefatted_quantity_ton' => self::toInt($row[7]),
                'cocoa_cake_undefatted_value_rm_thousand' => self::toInt($row[8]),
                'cocoa_cake_undefatted_fob_rm_per_ton' => self::toInt($row[9]),
                'cocoa_cake_defatted_quantity_ton' => self::toInt($row[10]),
                'cocoa_cake_defatted_value_rm_thousand' => self::toInt($row[11]),
                'cocoa_cake_defatted_fob_rm_per_ton' => self::toInt($row[12]),
                'cocoa_butter_quantity_ton' => self::toInt($row[13]),
                'cocoa_butter_value_rm_thousand' => self::toInt($row[14]),
                'cocoa_butter_fob_rm_per_ton' => self::toInt($row[15]),
                'cocoa_powder_quantity_ton' => self::toInt($row[16]),
                'cocoa_powder_value_rm_thousand' => self::toInt($row[17]),
                'cocoa_powder_fob_rm_per_ton' => self::toInt($row[18]),
                'chocolate_quantity_ton' => self::toInt($row[19]),
                'chocolate_value_rm_thousand' => self::toInt($row[20]),
                'chocolate_fob_rm_per_ton' => self::toInt($row[21]),
                'total_value_rm_thousand' => self::toInt($row[22]),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows === []) {
            return;
        }

        $updateColumns = array_values(array_diff(array_keys($rows[0]), ['year', 'created_at']));

        CocoaExport::query()->upsert($rows, ['year'], $updateColumns);
    }

    private static function parseTokens(array $tokens, string $line): array
    {
        $tokens = array_values(array_map(
            static fn (mixed $value): string => trim((string) $value),
            $tokens,
        ));

        $fieldTypes = self::fieldTypes();
        $memo = [];

        $parse = function (int $fieldIndex, int $tokenIndex) use (&$parse, $tokens, $fieldTypes, &$memo): ?array {
            $memoKey = $fieldIndex.':'.$tokenIndex;

            if (array_key_exists($memoKey, $memo)) {
                return $memo[$memoKey];
            }

            if ($fieldIndex === count($fieldTypes)) {
                return $memo[$memoKey] = ($tokenIndex === count($tokens)) ? [] : null;
            }

            if ($tokenIndex >= count($tokens)) {
                return $memo[$memoKey] = null;
            }

            $remainingFields = count($fieldTypes) - $fieldIndex - 1;
            $candidates = self::candidates($tokens, $tokenIndex, $fieldTypes[$fieldIndex], $remainingFields);

            foreach ($candidates as [$value, $nextTokenIndex]) {
                $rest = $parse($fieldIndex + 1, $nextTokenIndex);

                if ($rest !== null) {
                    return $memo[$memoKey] = array_merge([$value], $rest);
                }
            }

            return $memo[$memoKey] = null;
        };

        $parsed = $parse(0, 0);

        if ($parsed === null || count($parsed) !== 23) {
            throw new RuntimeException('Unable to parse row into 23 fields. Line: '.$line);
        }

        return $parsed;
    }

    private static function fieldTypes(): array
    {
        $types = ['year'];

        for ($i = 0; $i < 7; $i++) {
            $types[] = 'quantity';
            $types[] = 'value';
            $types[] = 'fob';
        }

        $types[] = 'total';

        return $types;
    }

    private static function candidates(array $tokens, int $tokenIndex, string $type, int $remainingFields): array
    {
        $tokenCount = count($tokens);
        $token = $tokens[$tokenIndex] ?? '';
        $results = [];

        if ($type === 'year') {
            if (preg_match('/^\d{4}$/', $token) !== 1) {
                return [];
            }

            $nextIndex = $tokenIndex + 1;

            if (($tokenCount - $nextIndex) < $remainingFields) {
                return [];
            }

            return [[$token, $nextIndex]];
        }

        if ($token === '' || $token === '-') {
            $nextIndex = $tokenIndex + 1;

            if (($tokenCount - $nextIndex) >= $remainingFields) {
                $results[] = [null, $nextIndex];
            }

            return $results;
        }

        if (preg_match('/^\d+(?:,\d{3})+$/', $token) === 1) {
            $nextIndex = $tokenIndex + 1;
            $intValue = self::toInt($token);

            if ($intValue !== null && self::isPlausible($intValue, $type)) {
                if (($tokenCount - $nextIndex) >= $remainingFields) {
                    $results[] = [$token, $nextIndex];
                }
            }

            return $results;
        }

        if (! preg_match('/^\d+$/', $token)) {
            return [];
        }

        $parts = [$token];
        $nextIndex = $tokenIndex + 1;

        while (true) {
            $joined = implode(',', $parts);
            $intValue = self::toInt($joined);

            if ($intValue !== null && self::isPlausible($intValue, $type)) {
                if (($tokenCount - $nextIndex) >= $remainingFields) {
                    $results[] = [$joined, $nextIndex];
                }
            }

            if ($nextIndex >= $tokenCount) {
                break;
            }

            $nextToken = $tokens[$nextIndex] ?? '';

            if (preg_match('/^\d{3}$/', $nextToken) !== 1) {
                break;
            }

            $parts[] = $nextToken;
            $nextIndex++;
        }

        return $results;
    }

    private static function isPlausible(int $value, string $type): bool
    {
        if ($value < 0) {
            return false;
        }

        return match ($type) {
            'quantity' => $value <= 1_000_000_000,
            'value' => $value <= 100_000_000_000,
            'fob' => $value <= 100_000,
            'total' => $value <= 100_000_000_000,
            default => true,
        };
    }

    private static function toInt(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '' || $value === '-') {
            return null;
        }

        $value = str_replace(',', '', $value);

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}

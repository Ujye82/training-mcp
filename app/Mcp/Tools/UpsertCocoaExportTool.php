<?php

namespace App\Mcp\Tools;

use App\Models\CocoaExport;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('cocoa-exports-upsert')]
#[Title('Upsert Cocoa Export')]
#[Description('Creates or updates a cocoa_exports record for a year.')]
class UpsertCocoaExportTool extends Tool
{
    private const FIELDS = [
        'cocoa_beans_quantity_ton',
        'cocoa_beans_value_rm_thousand',
        'cocoa_beans_fob_rm_per_ton',
        'cocoa_shell_quantity_ton',
        'cocoa_shell_value_rm_thousand',
        'cocoa_shell_fob_rm_per_ton',
        'cocoa_cake_undefatted_quantity_ton',
        'cocoa_cake_undefatted_value_rm_thousand',
        'cocoa_cake_undefatted_fob_rm_per_ton',
        'cocoa_cake_defatted_quantity_ton',
        'cocoa_cake_defatted_value_rm_thousand',
        'cocoa_cake_defatted_fob_rm_per_ton',
        'cocoa_butter_quantity_ton',
        'cocoa_butter_value_rm_thousand',
        'cocoa_butter_fob_rm_per_ton',
        'cocoa_powder_quantity_ton',
        'cocoa_powder_value_rm_thousand',
        'cocoa_powder_fob_rm_per_ton',
        'chocolate_quantity_ton',
        'chocolate_value_rm_thousand',
        'chocolate_fob_rm_per_ton',
        'total_value_rm_thousand',
    ];

    public function handle(Request $request): Response|ResponseFactory
    {
        $rules = [
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
        ];

        foreach (self::FIELDS as $field) {
            $rules[$field] = ['nullable', 'integer', 'min:0'];
        }

        $validated = $request->validate($rules);

        $year = (int) $validated['year'];

        $attributes = [];
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $validated)) {
                $attributes[$field] = $validated[$field];
            }
        }

        $record = CocoaExport::query()->updateOrCreate(
            ['year' => $year],
            $attributes,
        );

        return Response::structured([
            'saved' => true,
            'row' => $record->fresh()->toArray(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        $properties = [
            'year' => $schema->integer()->description('Year (unique key).')->required(),
        ];

        foreach (self::FIELDS as $field) {
            $properties[$field] = $schema->integer()->description("Value for {$field}.")->nullable();
        }

        return $properties;
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'saved' => $schema->boolean()->required(),
            'row' => $schema->object()->required(),
        ];
    }
}


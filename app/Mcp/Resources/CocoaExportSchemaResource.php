<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('cocoa-export-schema')]
#[Title('Cocoa Exports Schema')]
#[Description('Describes the cocoa_exports dataset fields and units.')]
#[Uri('file://resources/cocoa-exports/schema.json')]
#[MimeType('application/json')]
class CocoaExportSchemaResource extends Resource
{
    public function handle(): Response
    {
        return Response::json([
            'table' => 'cocoa_exports',
            'primary_key' => 'id',
            'unique_key' => 'year',
            'units' => [
                'quantity_ton' => 'tons',
                'value_rm_thousand' => "RM'000",
                'fob_rm_per_ton' => 'RM per ton',
            ],
            'fields' => [
                'year' => 'integer',
                'cocoa_beans_quantity_ton' => 'integer|null',
                'cocoa_beans_value_rm_thousand' => 'integer|null',
                'cocoa_beans_fob_rm_per_ton' => 'integer|null',
                'cocoa_shell_quantity_ton' => 'integer|null',
                'cocoa_shell_value_rm_thousand' => 'integer|null',
                'cocoa_shell_fob_rm_per_ton' => 'integer|null',
                'cocoa_cake_undefatted_quantity_ton' => 'integer|null',
                'cocoa_cake_undefatted_value_rm_thousand' => 'integer|null',
                'cocoa_cake_undefatted_fob_rm_per_ton' => 'integer|null',
                'cocoa_cake_defatted_quantity_ton' => 'integer|null',
                'cocoa_cake_defatted_value_rm_thousand' => 'integer|null',
                'cocoa_cake_defatted_fob_rm_per_ton' => 'integer|null',
                'cocoa_butter_quantity_ton' => 'integer|null',
                'cocoa_butter_value_rm_thousand' => 'integer|null',
                'cocoa_butter_fob_rm_per_ton' => 'integer|null',
                'cocoa_powder_quantity_ton' => 'integer|null',
                'cocoa_powder_value_rm_thousand' => 'integer|null',
                'cocoa_powder_fob_rm_per_ton' => 'integer|null',
                'chocolate_quantity_ton' => 'integer|null',
                'chocolate_value_rm_thousand' => 'integer|null',
                'chocolate_fob_rm_per_ton' => 'integer|null',
                'total_value_rm_thousand' => 'integer|null',
            ],
            'source_csv' => 'SampelData.csv',
        ]);
    }
}


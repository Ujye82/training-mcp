<?php

namespace App\Mcp\Tools;

use Database\Seeders\CocoaExportSeeder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Artisan;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('cocoa-exports-refresh-from-sample-csv')]
#[Title('Refresh Cocoa Exports From Sample CSV')]
#[Description('Re-imports the cocoa_exports dataset from SampelData.csv using CocoaExportSeeder (destructive upsert).')]
class RefreshCocoaExportsFromSampleCsvTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'confirm' => ['required', 'string', 'in:IMPORT'],
        ], [
            'confirm.in' => 'To run this import, set confirm to "IMPORT".',
        ]);

        Artisan::call('db:seed', [
            '--class' => CocoaExportSeeder::class,
            '--force' => true,
        ]);

        $output = trim((string) Artisan::output());

        return Response::structured([
            'imported' => true,
            'confirm' => $validated['confirm'],
            'artisan_output' => $output !== '' ? $output : null,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'confirm' => $schema->string()
                ->enum(['IMPORT'])
                ->description('Safety check. Must be exactly "IMPORT" to run.')
                ->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'imported' => $schema->boolean()->required(),
            'confirm' => $schema->string()->required(),
            'artisan_output' => $schema->string()->nullable(),
        ];
    }
}


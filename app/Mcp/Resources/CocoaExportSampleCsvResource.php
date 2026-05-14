<?php

namespace App\Mcp\Resources;

use Illuminate\Support\Facades\File;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;
use RuntimeException;

#[Name('cocoa-export-sample-csv')]
#[Title('Cocoa Exports Sample CSV')]
#[Description('Raw dataset source (SampelData.csv) as text/csv.')]
#[Uri('file://resources/cocoa-exports/sample.csv')]
#[MimeType('text/csv')]
class CocoaExportSampleCsvResource extends Resource
{
    public function handle(): Response
    {
        $path = base_path('SampelData.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV file not found: {$path}");
        }

        return Response::text(File::get($path));
    }
}


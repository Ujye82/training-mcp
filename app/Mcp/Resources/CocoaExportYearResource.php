<?php

namespace App\Mcp\Resources;

use App\Models\CocoaExport;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Contracts\HasUriTemplate;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Support\UriTemplate;

#[Name('cocoa-export-year')]
#[Title('Cocoa Exports By Year')]
#[Description('Fetches a cocoa_exports record for a year via a URI template.')]
#[MimeType('application/json')]
class CocoaExportYearResource extends Resource implements HasUriTemplate
{
    public function uriTemplate(): UriTemplate
    {
        return new UriTemplate('file://resources/cocoa-exports/year/{year}');
    }

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
        ]);

        $year = (int) $validated['year'];

        $row = CocoaExport::query()->where('year', $year)->first();

        if ($row === null) {
            return Response::error("No cocoa export record found for year {$year}.");
        }

        return Response::json($row->toArray());
    }
}


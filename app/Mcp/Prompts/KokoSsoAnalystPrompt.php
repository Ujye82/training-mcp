<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('koko-sso-analyst')]
#[Title('Koko SSO Data Analyst (L_grind, L_area1, CN_prod)')]
#[Description('A prompt template for analyzing datasets from https://sso.koko.gov.my/api.')]
class KokoSsoAnalystPrompt extends Prompt
{
    public function arguments(): array
    {
        return [
            new Argument('goal', 'What you want to analyze or produce (e.g., "trend since 2000", "latest year and value", "compare Peninsular vs Sabah").', true),
            new Argument('dataset', 'Optional: "L_grind", "L_area1", "CN_prod", or "auto".', false),
            new Argument('year_start', 'Optional inclusive starting year.', false),
            new Argument('year_end', 'Optional inclusive ending year.', false),
            new Argument('month', 'Optional month (1-12) for L_area1 rows that have a numeric month.', false),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'goal' => ['required', 'string', 'max:400'],
            'dataset' => ['nullable', 'in:L_grind,L_area1,CN_prod,auto'],
            'year_start' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_end' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $goal = $validated['goal'];
        $dataset = $validated['dataset'] ?? 'auto';
        $yearStart = $validated['year_start'] ?? null;
        $yearEnd = $validated['year_end'] ?? null;
        $month = $validated['month'] ?? null;

        $range = ($yearStart !== null || $yearEnd !== null)
            ? 'Requested years: '.($yearStart ?? '...').' to '.($yearEnd ?? '...').'.'
            : 'No year range specified.';

        $monthLine = $month !== null ? "Month filter (L_area1 only): {$month}." : 'No month filter.';

        return Response::make([
            Response::text('You have access to tools that fetch JSON arrays from https://sso.koko.gov.my/api (L_grind, L_area1, CN_prod). Fetch the minimum slice you need (use year filters) and produce a concise, data-backed answer with clear units and years.')->asAssistant(),
            Response::text("Goal: {$goal}\nDataset: {$dataset}\n{$range}\n{$monthLine}\n\nTool selection:\n- Use `koko-sso-l-grind-fetch` for L_grind.\n- Use `koko-sso-l-area1-fetch` for L_area1.\n- Use `koko-sso-cn-prod-fetch` for CN_prod.\n\nNotes:\n- The API returns numeric values as strings; convert before computing.\n- Year strings may contain spaces; trim before casting.\n- Some datasets may contain duplicate years; handle explicitly in analysis."),
        ]);
    }
}

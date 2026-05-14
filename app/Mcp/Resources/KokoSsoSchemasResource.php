<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('koko-sso-schemas')]
#[Title('sso.koko.gov.my Dataset Schemas (Observed)')]
#[Description('Observed field lists and types for L_grind, L_area1, and CN_prod based on live responses.')]
#[Uri('file://resources/koko-sso/schemas.json')]
#[MimeType('application/json')]
class KokoSsoSchemasResource extends Resource
{
    public function handle(): Response
    {
        return Response::json([
            'notes' => [
                'Schemas are inferred from live responses and may change.',
                'Most numeric values are returned as strings.',
            ],
            'datasets' => [
                'L_grind' => [
                    'endpoint' => 'https://sso.koko.gov.my/api/L_grind',
                    'record_shape' => [
                        'year' => 'string (numeric; trim before casting)',
                        'ntotground' => 'string (numeric)',
                        'infostat' => 'string|null',
                        'NoteBI' => 'string|null',
                        'NoteBM' => 'string|null',
                    ],
                ],
                'L_area1' => [
                    'endpoint' => 'https://sso.koko.gov.my/api/L_area1',
                    'record_shape' => [
                        'year' => 'string (numeric; trim before casting)',
                        'month' => 'string|null (blank/space/numeric)',
                        'est_no12' => 'string (numeric)',
                        'est_ha12' => 'string (numeric)',
                        'smh_no12' => 'string (numeric)',
                        'smh_ha12' => 'string (numeric)',
                        'est_no13' => 'string (numeric)',
                        'est_ha13' => 'string (numeric)',
                        'smh_no13' => 'string (numeric)',
                        'smh_ha13' => 'string (numeric)',
                        'est_no01' => 'string (numeric)',
                        'est_ha01' => 'string (numeric)',
                        'smh_no01' => 'string (numeric)',
                        'smh_ha01' => 'string (numeric)',
                        'infostat' => 'string|null',
                        'dt_updated' => 'string (timestamp)',
                        'source' => 'string|null',
                        'NoteBI' => 'string|null',
                        'NoteBM' => 'string|null',
                    ],
                ],
                'CN_prod' => [
                    'endpoint' => 'https://sso.koko.gov.my/api/CN_prod',
                    'record_shape' => [
                        'year' => 'string (numeric; may include trailing spaces)',
                        'peninsular' => 'string (numeric)',
                        'sabah' => 'string (numeric)',
                        'sarawak' => 'string (numeric)',
                        'malaysia' => 'string (numeric)',
                        'infostat' => 'string|null',
                        'NoteBI' => 'string|null',
                        'NoteBM' => 'string|null',
                    ],
                ],
            ],
        ]);
    }
}

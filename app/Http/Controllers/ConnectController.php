<?php

namespace App\Http\Controllers;

use App\Support\DirectivePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\JsonSchema\JsonSchema;

class ConnectController extends Controller
{
    public function show(Request $request): Response
    {
        $baseUrl = rtrim(config('app.url'), '/');

        return response()->view('tasks.connect', [
            'url' => $baseUrl.'/mcp/todo',
            'openApiUrl' => $baseUrl.route('connect.openapi', absolute: false),
            'token' => session('plain_token'),
            'hasToken' => (bool) $request->user()->api_token,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function openApi(): JsonResponse
    {
        $payload = JsonSchema::object(DirectivePayload::schema(...))->toArray();
        $result = JsonSchema::object(DirectivePayload::resultSchema(...))->toArray();

        return response()->json([
            'openapi' => '3.1.0',
            'info' => ['title' => 'Todo AI', 'version' => '1.0.0'],
            'servers' => [['url' => rtrim(config('app.url'), '/')]],
            'paths' => [
                '/api/ai/directives' => [
                    'post' => [
                        'operationId' => 'saveDirective',
                        'summary' => 'Simpan draf arahan dan usulan checklist untuk ditinjau pemilik di Todo AI.',
                        'x-openai-isConsequential' => true,
                        'security' => [['bearerAuth' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content' => ['application/json' => ['schema' => $payload]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Draf atau arahan terbit dari impor yang sama sudah tersimpan.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/SavedDirective']]]],
                            '201' => ['description' => 'Draf baru siap ditinjau. Pemilik menerbitkan pilihan tugas melalui tautan yang dikembalikan.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/SavedDirective']]]],
                            '401' => ['description' => 'Token tidak valid.'],
                            '403' => ['description' => 'Akun tidak memiliki izin.'],
                            '422' => ['description' => 'Data arahan tidak valid.'],
                        ],
                    ],
                ],
            ],
            'components' => [
                'securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer']],
                'schemas' => ['SavedDirective' => $result],
            ],
        ], options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $plain = $request->user()->issueApiToken();

        return redirect()->route('connect')->with('plain_token', $plain);
    }

    public function revoke(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['api_token' => null])->save();

        return redirect()->route('connect')->with('status', 'Token dicabut.');
    }
}

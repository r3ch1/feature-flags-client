<?php

namespace R3ch1\FeatureFlags\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Laravel\Pennant\Feature;
use R3ch1\FeatureFlags\FeatureDiscovery;
use R3ch1\FeatureFlags\Models\FeatureFlag;

/**
 * Endpoints de feature flags DESTA app.
 *
 * Esta app é a fonte da verdade das suas flags (tabela feature_flags).
 * O backoffice central consome estes endpoints via REST para ler/alterar.
 * No código da app, o estado é consumido idiomaticamente via Laravel Pennant
 * (Feature::active('new-pricing')), que resolve a partir da mesma tabela.
 */
class FeatureFlagController extends Controller
{
    /**
     * GET /api/feature-flags
     * Lista as flags conhecidas desta app com o estado atual.
     */
    public function index(): JsonResponse
    {
        $this->ensureRows();

        $flags = FeatureFlag::orderBy('key')
            ->get()
            ->map(fn (FeatureFlag $flag) => $this->present($flag));

        return response()->json(['data' => $flags]);
    }

    /**
     * GET /api/feature-flags/{key}
     */
    public function show(string $key): JsonResponse
    {
        $flag = FeatureFlag::where('key', $key)->first();

        return response()->json([
            'data' => $flag ? $this->present($flag) : ['key' => $key, 'enabled' => false],
        ]);
    }

    /**
     * PUT /api/feature-flags/{key}
     * Altera o estado e persiste no banco desta app (fonte da verdade).
     */
    public function update(Request $request, string $key): JsonResponse
    {
        $validated = $request->validate([
            'enabled'    => 'required|boolean',
            'enabled_by' => 'nullable|string|max:255',
        ]);

        $flag = FeatureFlag::updateOrCreate(
            ['key' => $key],
            [
                'enabled'    => $validated['enabled'],
                'enabled_by' => $validated['enabled_by'] ?? null,
                'enabled_at' => now(),
            ]
        );

        // limpa qualquer cache resolvido do Pennant para refletir na hora
        Feature::flushCache();

        return response()->json(['data' => $this->present($flag)]);
    }

    /**
     * POST /api/feature-flags/sync
     * Garante uma linha para cada flag conhecida (auto-discovery de app/Features/
     * + config) e registra esta app no backoffice central (chamado no deploy).
     */
    public function sync(): JsonResponse
    {
        $this->ensureRows();

        $registered = false;
        $backofficeUrl = config('feature-flags.backoffice_url');

        if ($backofficeUrl) {
            $appKey = config('feature-flags.app_key');
            $response = Http::withHeaders([
                'X-Feature-Flags-Key' => (string) config('feature-flags.register_key'),
            ])->acceptJson()->timeout(8)->post(
                rtrim($backofficeUrl, '/') . "/api/apps/{$appKey}/register",
                [
                    'name'   => config('feature-flags.app_name'),
                    'url'    => config('feature-flags.app_url'),
                    'secret' => config('feature-flags.secret'),
                ]
            );
            $registered = $response->successful();
        }

        return response()->json([
            'data' => [
                'flags'                    => FeatureDiscovery::keys(),
                'registered_in_backoffice' => $registered,
            ],
        ]);
    }

    /* ---------------------------------------------------------------- */

    private function ensureRows(): void
    {
        foreach (FeatureDiscovery::keys() as $key) {
            FeatureFlag::firstOrCreate(['key' => $key], ['enabled' => false]);
        }
    }

    private function present(FeatureFlag $flag): array
    {
        return [
            'key'        => $flag->key,
            'enabled'    => $flag->enabled,
            'enabled_by' => $flag->enabled_by,
            'enabled_at' => $flag->enabled_at?->toIso8601String(),
            'updated_at' => $flag->updated_at?->toIso8601String(),
        ];
    }
}

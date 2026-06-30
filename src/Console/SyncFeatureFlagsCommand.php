<?php

namespace R3ch1\FeatureFlags\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use R3ch1\FeatureFlags\FeatureDiscovery;
use R3ch1\FeatureFlags\Models\FeatureFlag;

/**
 * Garante uma linha local para cada flag conhecida (auto-discovery de
 * app/Features/ + config feature-flags.features) e registra esta app no
 * backoffice central. Pensado para rodar no deploy.
 *
 * Equivalente em CLI ao endpoint POST /api/feature-flags/sync.
 */
class SyncFeatureFlagsCommand extends Command
{
    protected $signature = 'flags:sync';

    protected $description = 'Garante as flags locais e registra esta app no backoffice central de feature flags';

    public function handle(): int
    {
        $features = FeatureDiscovery::all();
        $keys = array_keys($features);

        foreach ($keys as $key) {
            FeatureFlag::firstOrCreate(['key' => $key], ['enabled' => false]);
        }

        $this->info(sprintf('%d flag(s) garantida(s): %s', count($keys), implode(', ', $keys) ?: '—'));

        $discovered = array_keys(FeatureDiscovery::discovered());
        if ($discovered) {
            $this->line('  ↳ auto-descobertas em app/Features/: ' . implode(', ', $discovered));
        }

        $backofficeUrl = config('feature-flags.backoffice_url');

        if (! $backofficeUrl) {
            $this->warn('feature-flags.backoffice_url não configurada — pulando auto-registro.');

            return self::SUCCESS;
        }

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

        if ($response->successful()) {
            $this->info("App '{$appKey}' registrada no backoffice ({$backofficeUrl}).");

            return self::SUCCESS;
        }

        $this->error("Falha ao registrar no backoffice (HTTP {$response->status()}).");

        return self::FAILURE;
    }
}

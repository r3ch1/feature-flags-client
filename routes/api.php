<?php

use Illuminate\Support\Facades\Route;
use R3ch1\FeatureFlags\Http\Controllers\FeatureFlagController;

/*
| Feature Flags — esta app é a fonte da verdade das suas flags.
| Consumido pelo backoffice central via REST. Rotas específicas antes de {key}.
| index/show/update exigem o shared secret do backoffice (X-Feature-Flags-Key).
|
| O prefixo e o middleware externo deste grupo são aplicados pelo
| FeatureFlagsServiceProvider (config feature-flags.route_prefix/route_middleware).
*/

Route::post('feature-flags/sync', [FeatureFlagController::class, 'sync']);

Route::middleware('feature-flags.key')->group(function () {
    Route::get('feature-flags', [FeatureFlagController::class, 'index']);
    Route::get('feature-flags/{key}', [FeatureFlagController::class, 'show']);
    Route::put('feature-flags/{key}', [FeatureFlagController::class, 'update']);
});

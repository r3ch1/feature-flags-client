<?php

namespace R3ch1\FeatureFlags\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida o shared secret enviado pelo backoffice central ao consumir os
 * endpoints de feature flags desta app (header X-Feature-Flags-Key).
 *
 * Rollout gradual: enquanto feature-flags.secret não estiver configurado,
 * os endpoints seguem abertos. Assim que o secret é definido aqui e no
 * registry do backoffice, a auth passa a ser exigida (fail-closed).
 */
class ValidateFeatureFlagsKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('feature-flags.secret');

        if ($expected === '') {
            return $next($request);
        }

        $provided = (string) $request->header('X-Feature-Flags-Key', '');

        abort_unless(hash_equals($expected, $provided), Response::HTTP_UNAUTHORIZED);

        return $next($request);
    }
}

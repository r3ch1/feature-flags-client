<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Identificação desta app no backoffice central de feature flags
    |--------------------------------------------------------------------------
    |
    | app_key é o identificador único desta app no registry do backoffice
    | (ex: "checkout"). app_name é o rótulo amigável exibido na UI.
    */
    'app_key'  => env('FEATURE_FLAGS_APP_KEY', env('APP_NAME', 'app')),
    'app_name' => env('FEATURE_FLAGS_APP_NAME', env('APP_NAME', 'App')),

    /*
    |--------------------------------------------------------------------------
    | URL pela qual o BACKOFFICE alcança esta app
    |--------------------------------------------------------------------------
    |
    | Usada no auto-registro: o backoffice guarda esta URL e a usa para fazer
    | proxy dos endpoints de feature flags. Em docker local costuma ser algo
    | como http://host.docker.internal:8080.
    */
    'app_url' => env('FEATURE_FLAGS_APP_URL', env('APP_URL')),

    /*
    |--------------------------------------------------------------------------
    | URL do backoffice para onde esta app se registra
    |--------------------------------------------------------------------------
    |
    | Alvo do auto-registro disparado por POST /api/feature-flags/sync (ou pelo
    | comando flags:sync). Vazio = não registra (apenas garante as linhas locais).
    */
    'backoffice_url' => env('FEATURE_FLAGS_BACKOFFICE_URL'),

    /*
    |--------------------------------------------------------------------------
    | Shared secret PRÓPRIO desta app
    |--------------------------------------------------------------------------
    |
    | O backoffice deve apresentá-lo (header X-Feature-Flags-Key) ao ler/alterar
    | as flags desta app. É enviado ao backoffice durante o auto-registro.
    | Vazio = endpoints abertos (modo compatibilidade / rollout gradual; ver
    | App\Http\Middleware\ValidateFeatureFlagsKey).
    */
    'secret' => env('FEATURE_FLAGS_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Shared secret GLOBAL de auto-registro
    |--------------------------------------------------------------------------
    |
    | Enviado no header do POST /api/apps/{appKey}/register do backoffice.
    | Deve casar com FEATURE_FLAGS_REGISTER_KEY configurado no backoffice.
    */
    'register_key' => env('FEATURE_FLAGS_REGISTER_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Roteamento
    |--------------------------------------------------------------------------
    |
    | prefix/middleware aplicados às rotas REST registradas pelo package.
    | Padrão segue a convenção Laravel (grupo "api").
    */
    'route_prefix'     => env('FEATURE_FLAGS_ROUTE_PREFIX', 'api'),
    'route_middleware' => 'api',

    /*
    |--------------------------------------------------------------------------
    | Flags conhecidas desta app
    |--------------------------------------------------------------------------
    |
    | Mapeia a chave da flag (usada no backoffice e em Feature::active('...'))
    | para o seu resolver:
    |
    |   'chave' => null              // flag simples: lê direto a tabela feature_flags
    |   'chave' => MinhaFeature::class // resolver custom (classe com método resolve(): bool)
    |
    | Um resolver custom recebe a app e pode aplicar regra de negócio
    | (segmentação, % rollout, etc) além do estado on/off persistido.
    */
    'features' => [
        // 'new-pricing'      => null,
        // 'express-checkout' => \App\Features\ExpressCheckout::class,
    ],
];

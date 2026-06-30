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
    | Auto-discovery de features (app/Features/)
    |--------------------------------------------------------------------------
    |
    | O package varre este diretório e registra automaticamente cada classe que
    | tenha um método resolve(): bool como resolver custom de uma flag. A chave
    | vem da propriedade pública $name da classe (fallback: kebab-case do nome
    | da classe — ExpressCheckout -> express-checkout). Assim flags com regra de
    | negócio própria não precisam ser listadas manualmente em 'features' abaixo.
    |
    | Mantém-se a convenção PSR-4 padrão do Laravel (app/ -> App\).
    */
    'features_path'      => null, // null = app_path('Features')
    'features_namespace' => 'App\\Features\\',

    /*
    |--------------------------------------------------------------------------
    | Flags declaradas manualmente
    |--------------------------------------------------------------------------
    |
    | Complementa o auto-discovery. Use para flags on/off SIMPLES, que não têm
    | classe resolver (o estado vem direto da tabela feature_flags):
    |
    |   'chave' => null              // flag simples: lê direto a tabela feature_flags
    |   'chave' => MinhaFeature::class // resolver custom explícito (tem precedência
    |                                  // sobre o auto-discovery da mesma chave)
    |
    | Um resolver custom pode aplicar regra de negócio (segmentação, % rollout,
    | etc) além do estado on/off persistido.
    */
    'features' => [
        // 'new-pricing' => null,
    ],
];

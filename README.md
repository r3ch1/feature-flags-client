# feature-flags-client

Cliente Laravel para **feature flags centralizadas** (Modelo B). A própria app é a
**fonte da verdade** das suas flags (via [Laravel Pennant](https://laravel.com/docs/pennant))
e expõe uma API REST consumida por um **backoffice central** que serve de console
de leitura/alteração.

```
backoffice (console/proxy)  ──REST──>  sua app (fonte da verdade)
   registry de apps                    feature_flags + Pennant  ← este package
```

> Se o backoffice cair, a app continua funcionando lendo o próprio banco. O Pennant
> permanece idiomático no consumidor (`Feature::active('minha-flag')`).

## O que o package entrega

- Migration da tabela `feature_flags` (estado: `key`, `enabled`, `enabled_by`, `enabled_at`).
- Model `R3ch1\FeatureFlags\Models\FeatureFlag`.
- API REST: `GET /api/feature-flags`, `GET/PUT /api/feature-flags/{key}`, `POST /api/feature-flags/sync`.
- Middleware de auth serviço-a-serviço (`feature-flags.key`, header `X-Feature-Flags-Key`).
- **Auto-discovery** das flags: varre `app/Features/` e registra cada classe com `resolve(): bool` — sem lista manual.
- Registro automático das flags no Pennant (descobertas + declaradas na config).
- Comando `php artisan flags:sync` (garante as flags locais e registra a app no backoffice).

## Requisitos

- PHP `^8.2`
- Laravel `^11.0 | ^12.0`
- `laravel/pennant` `^1.0`

## Instalação

### Via path repository (repo interno / desenvolvimento)

No `composer.json` da app consumidora:

```json
{
    "repositories": [
        { "type": "path", "url": "../feature-flags-client" }
    ],
    "require": {
        "r3ch1/feature-flags-client": "*"
    }
}
```

```bash
composer require r3ch1/feature-flags-client
```

### Via VCS (GitHub)

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/r3ch1/feature-flags-client" }
    ]
}
```

O ServiceProvider é auto-descoberto (package discovery). Em seguida:

```bash
php artisan vendor:publish --tag=feature-flags-config   # publica config/feature-flags.php
php artisan migrate                                     # cria a tabela feature_flags
```

## Configuração

Variáveis de ambiente (ver `config/feature-flags.php`):

```dotenv
# Identidade desta app no backoffice
FEATURE_FLAGS_APP_KEY=checkout
FEATURE_FLAGS_APP_NAME=Checkout

# URLs
FEATURE_FLAGS_APP_URL=http://host.docker.internal:8080   # como o backoffice alcança esta app
FEATURE_FLAGS_BACKOFFICE_URL=http://host.docker.internal  # para onde a app se registra

# Auth serviço-a-serviço
FEATURE_FLAGS_SECRET=troque-isto          # secret próprio desta app (vazio = endpoints abertos)
FEATURE_FLAGS_REGISTER_KEY=troque-isto    # secret global do auto-registro (casa com o backoffice)

# Pennant
PENNANT_STORE=database
```

### Flags com regra de negócio — auto-discovery (`app/Features/`)

Basta criar uma classe em `app/Features/` com um método `resolve(): bool`. O package
a descobre e registra sozinho — **sem listar nada na config**. A chave da flag vem da
propriedade pública `$name` (fallback: kebab-case do nome da classe, ex.
`ExpressCheckout` → `express-checkout`):

```php
namespace App\Features;

use R3ch1\FeatureFlags\Models\FeatureFlag;

class ExpressCheckout
{
    public string $name = 'express-checkout';

    public function resolve(): bool
    {
        return (bool) FeatureFlag::where('key', $this->name)->value('enabled');
        // ...ou aplique segmentação / % rollout aqui.
    }
}
```

O diretório/namespace são configuráveis (`feature-flags.features_path` /
`feature-flags.features_namespace`); o padrão segue a convenção PSR-4 (`app/Features` →
`App\Features\`).

### Flags on/off simples — config

Flags sem classe (estado vem direto da tabela `feature_flags`) ficam em
`config/feature-flags.php`. A config também tem **precedência** sobre o auto-discovery
da mesma chave (permite pinar ou forçar `null`):

```php
'features' => [
    // flag simples: o estado vem direto da tabela feature_flags
    'new-pricing' => null,
],
```

## Uso

No código da app, consuma idiomaticamente via Pennant:

```php
use Laravel\Pennant\Feature;

$price = Feature::active('new-pricing') ? 49000 : 59000;
```

No deploy, registre a app no backoffice e garanta as linhas locais:

```bash
php artisan flags:sync
```

## Segurança

- **Data-plane** (`index`/`show`/`update`): protegido pelo middleware `feature-flags.key`.
  Enquanto `FEATURE_FLAGS_SECRET` estiver vazio os endpoints ficam abertos (rollout
  gradual / compat); assim que o secret é definido aqui e no backoffice, a auth é exigida.
- **Auto-registro**: `POST /api/feature-flags/sync` envia o `FEATURE_FLAGS_REGISTER_KEY`
  no header `X-Feature-Flags-Key`; o backoffice valida contra a sua `register_key` global.
- Em hml/prod, troque os secrets e re-rode `flags:sync` ao alterá-los.

## Roteamento

Prefixo e middleware externo são configuráveis (`feature-flags.route_prefix`,
`feature-flags.route_middleware`; padrão `api`). As rotas internas usam o alias
`feature-flags.key`, registrado automaticamente pelo package.

## Licença

MIT © Heric Honkis

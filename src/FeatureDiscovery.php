<?php

namespace R3ch1\FeatureFlags;

use Illuminate\Support\Str;

/**
 * Fonte única da lista de flags conhecidas desta app.
 *
 * Combina duas origens, eliminando o drift "flag no código mas não na config":
 *
 *   1. Auto-discovery: varre app/Features/ e registra cada classe com método
 *      resolve(): bool (resolver custom — regra de negócio própria da app).
 *   2. Config: as flags declaradas em config('feature-flags.features'), úteis
 *      para flags on/off simples ('chave' => null) que não têm classe.
 *
 * A config tem precedência sobre a descoberta: declarar a mesma chave na config
 * sobrescreve o resolver descoberto (permite pinar ou forçar 'chave' => null).
 */
class FeatureDiscovery
{
    /**
     * Mapa final [chave => resolver] desta app (descoberto + config).
     *
     *   'chave' => null            -> lê direto a tabela feature_flags
     *   'chave' => Resolver::class  -> resolver custom (resolve(): bool)
     *
     * @return array<string, class-string|null>
     */
    public static function all(): array
    {
        return array_merge(static::discovered(), (array) config('feature-flags.features', []));
    }

    /**
     * Chaves de todas as flags conhecidas (atalho usado pelo sync/ensureRows).
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(static::all());
    }

    /**
     * Varre o diretório de features e devolve as classes que são resolvers.
     *
     * @return array<string, class-string>
     */
    public static function discovered(): array
    {
        $path = config('feature-flags.features_path') ?: (function_exists('app_path') ? app_path('Features') : null);
        $namespace = rtrim((string) (config('feature-flags.features_namespace') ?: 'App\\Features\\'), '\\') . '\\';

        if (! $path || ! is_dir($path)) {
            return [];
        }

        $features = [];

        foreach (glob(rtrim($path, '/') . '/*.php') ?: [] as $file) {
            $class = $namespace . pathinfo($file, PATHINFO_FILENAME);

            if (! class_exists($class) || ! method_exists($class, 'resolve')) {
                continue;
            }

            $features[static::keyFor($class)] = $class;
        }

        return $features;
    }

    /**
     * Deriva a chave da flag: a propriedade pública $name, se houver valor
     * padrão; senão o kebab-case do nome curto da classe (ExpressCheckout ->
     * express-checkout).
     *
     * @param class-string $class
     */
    protected static function keyFor(string $class): string
    {
        $name = get_class_vars($class)['name'] ?? null;

        if (is_string($name) && $name !== '') {
            return $name;
        }

        return Str::kebab(class_basename($class));
    }
}

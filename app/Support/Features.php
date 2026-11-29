<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * On/off switches for every platform feature (see config/features.php).
 * Stored as one JSON setting ("features") so a single cached read serves a request.
 */
class Features
{
    private ?array $overrides = null;

    public function definitions(): array
    {
        return config('features.features', []);
    }

    private function overrides(): array
    {
        if ($this->overrides === null) {
            try {
                $this->overrides = json_decode((string) Setting::get('features', '{}'), true) ?: [];
            } catch (\Throwable) {
                $this->overrides = [];
            }
        }

        return $this->overrides;
    }

    /** Own switch only (ignores parents). Unknown keys are treated as enabled. */
    public function isSwitchedOn(string $key): bool
    {
        $definition = $this->definitions()[$key] ?? null;
        if (! $definition) {
            return true;
        }

        return (bool) ($this->overrides()[$key] ?? ($definition['default'] ?? true));
    }

    /** Effective state: the feature and every feature it requires must be on. */
    public function enabled(string $key): bool
    {
        $seen = [];
        while ($key && ! isset($seen[$key])) {
            $seen[$key] = true;
            if (! $this->isSwitchedOn($key)) {
                return false;
            }
            $key = $this->definitions()[$key]['requires'] ?? null;
        }

        return true;
    }

    /** @param array<string, bool> $states */
    public function save(array $states): void
    {
        $known = array_intersect_key($states, $this->definitions());
        Setting::put(['features' => json_encode(array_map(fn ($v) => (bool) $v, $known))]);
        $this->overrides = null;
    }

    public function flush(): void
    {
        $this->overrides = null;
    }

    /** First disabled feature guarding the current route, or null. */
    public function blockingFeature(Request $request): ?string
    {
        $route = $request->route();
        if (! $route || ! $route->getName()) {
            return null;
        }
        $name = $route->getName();
        $resource = $route->parameter('resource');

        foreach ($this->definitions() as $key => $definition) {
            foreach ($definition['routes'] ?? [] as $pattern) {
                [$routePattern, $slug] = array_pad(explode(':', $pattern, 2), 2, null);
                if ($slug !== null && $resource !== $slug) {
                    continue;
                }
                if ($request->routeIs($routePattern) && ! $this->enabled($key)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** Course types currently offered on the site. */
    public function courseTypes(): array
    {
        return array_values(array_filter(['recorded', 'live', 'program'], fn ($t) => $this->enabled('type_'.$t)));
    }
}

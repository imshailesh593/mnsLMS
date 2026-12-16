<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Every route must point at a controller method that exists, and every middleware alias must be registered. */
class RouteIntegrityTest extends TestCase
{
    public function test_every_route_targets_an_existing_controller_method(): void
    {
        $missing = [];
        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');
            if (!is_string($action) || !str_contains($action, '@')) {
                continue;   // closures
            }
            [$class, $method] = explode('@', $action);
            if (!class_exists($class) || !method_exists($class, $method)) {
                $missing[] = $route->methods()[0] . ' /' . $route->uri() . ' -> ' . $action;
            }
        }
        $this->assertSame([], $missing, "Routes pointing at missing controllers/methods:\n" . implode("\n", $missing));
    }

    public function test_every_route_middleware_alias_is_registered(): void
    {
        $aliases = $this->app['router']->getMiddleware();
        $unknown = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $mw) {
                if (!is_string($mw)) {
                    continue;
                }
                $name = explode(':', $mw)[0];
                if (!class_exists($name) && !isset($aliases[$name]) && !array_key_exists($name, $this->app['router']->getMiddlewareGroups())) {
                    $unknown[$name] = '/' . $route->uri();
                }
            }
        }
        $this->assertSame([], $unknown, 'Unregistered middleware: ' . json_encode($unknown));
    }

    public function test_there_is_no_licence_or_purchase_code_machinery(): void
    {
        $hits = [];
        foreach (Route::getRoutes() as $route) {
            if (preg_match('/purchase_code|license|licence|activation|envato/i', $route->uri() . ' ' . ($route->getName() ?? ''))) {
                $hits[] = $route->uri();
            }
        }
        $this->assertSame([], $hits, 'Licence / purchase-code routes found: ' . implode(', ', $hits));
        $this->assertFileDoesNotExist(app_path('Http/Middleware/ActivationCheckMiddleware.php'));
    }
}

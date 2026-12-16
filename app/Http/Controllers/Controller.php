<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Gate for the generic "render a view by name" endpoints (modal/*, view/*).
     * Only whitelisted view namespaces are renderable, and role-specific
     * namespaces require the matching role.
     */
    protected function authorizeDynamicView(string $path): void
    {
        $path = trim($path);
        if ($path === '' || str_contains($path, '..') || str_contains($path, '/') || str_contains($path, '\\')) {
            abort(404);
        }

        $role = auth()->check() ? auth()->user()->role : null;

        if (str_starts_with($path, 'admin.')) {
            abort_unless($role === 'admin', 403);
        } elseif (str_starts_with($path, 'instructor.')) {
            abort_unless(in_array($role, ['admin', 'instructor'], true), 403);
        } elseif (str_starts_with($path, 'student.')) {
            abort_unless($role !== null, 403);
        } elseif (!(str_starts_with($path, 'frontend.') || str_starts_with($path, 'components.'))) {
            abort(404);
        }

        abort_unless(view()->exists($path), 404);
    }
}

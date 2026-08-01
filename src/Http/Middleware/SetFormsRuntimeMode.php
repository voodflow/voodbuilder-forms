<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetFormsRuntimeMode
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $mode = 'public'): Response
    {
        $request->attributes->set('voodbuilder_forms_mode', $mode === 'admin' ? 'admin' : 'public');

        return $next($request);
    }
}

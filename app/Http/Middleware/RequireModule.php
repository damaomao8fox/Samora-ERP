<?php

namespace App\Http\Middleware;

use App\Support\ModuleFlags;
use App\Helpers\RouteHelper;
use App\Models\Cms\Webpage\Webpage;
use Closure;
use Illuminate\Http\Request;

final class RequireModule
{
    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless(ModuleFlags::enabled($module), 404);
        // A persisted Livewire request uses the original route (including its
        // parameters). Recheck the page for *every* child, not only the CMS
        // parent: a core widget can be rendered inside a disabled special page.
        if ($module === 'cms' && $request->routeIs('website-webpage')) {
            $path = '/' . $request->route('permalink');
            abort_unless(RouteHelper::isPublicPermalink($path), 404);
            $page = Webpage::where('permalink', $path)->where('visibility', 'public')->first();
            abort_unless(RouteHelper::webpageEnabled($page), 404);
        }
        return $next($request);
    }
}

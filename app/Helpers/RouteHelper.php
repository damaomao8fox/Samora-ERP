<?php

namespace App\Helpers;

use App\Models\Cms\Webpage\Webpage;
use App\Support\ModuleFlags;

class RouteHelper
{
    /** Only local content paths, never application endpoints or schemes. */
    public static function isPublicPermalink(string $path): bool
    {
        if (!preg_match('#^/(?!/)[\pL\pM\pN\x20._~!$&()+,;=@/-]+$#uD', $path)) {
            return false;
        }
        if (preg_match('~(?:^|/)\.{1,2}(?:/|$)|//|/$~', $path)) {
            return false;
        }
        return !preg_match('~^/(?:dashboard|staff|cms|api|livewire|storage|build|vendor|login|logout|register|password|email|user|checkout|product|document|book-appointment|vacancy|o|write-testimonial)(?:/|$)~i', $path);
    }

    /** Shared between the route, CMS navigation, and Livewire updates of an open page. */
    public static function webpageEnabled(?Webpage $page): bool
    {
        if (!$page || $page->visibility !== 'public' || !self::isPublicPermalink((string) $page->permalink)
            || !ModuleFlags::enabled('cms')) {
            return false;
        }
        $module = match (strtolower((string) $page->name)) {
            'calendar' => 'collaboration',
            'contact us' => 'marketing',
            'downloads' => 'documents',
            'careers' => 'recruitment',
            'teams', 'sponsors', 'organizing committee', 'committee', 'fixtures' => 'events',
            default => null,
        };
        if ($module && !ModuleFlags::enabled($module)) {
            return false;
        }
        $byPath = match (strtolower((string) $page->permalink)) {
            '/calendar' => 'collaboration',
            '/contact-us' => 'marketing',
            default => null,
        };
        if ($byPath && !ModuleFlags::enabled($byPath)) {
            return false;
        }
        return ModuleFlags::enabled('appointments') || !$page->webpageTeams()->exists();
    }
}

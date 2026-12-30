<?php

namespace App\Support;

use App\Helpers\RouteHelper;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\RequireModule;
use App\Livewire\Cms\Website\WebpageDisplay;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Support\Str;
use Livewire\Livewire;

final class ModuleComponentGuard
{
    // Most components have a module-specific namespace. List cross-namespace
    // widgets explicitly rather than hiding the whole ecommerce/report area.
    private const OWNERS = [
        'cms.website.contact-component' => 'marketing',
        'cms.website.latest-notice-ticker' => 'collaboration',
        'cms.dashboard.notice-glance-component' => 'collaboration',
        'cms.dashboard.webpage-edit-team-teampage' => 'appointments',
        'cms.*' => 'cms',
        'webpage.*' => 'cms',
        'ecomm-website.menu' => 'cms',
        'carousal-component' => 'cms',
        'ecomm-website.subscribe-us' => 'marketing',
        'newsletter-subscription.*' => 'marketing',
        'contact-form.*' => 'marketing',
        'testimonial.*' => 'marketing',
        'educ.*' => 'education',
        'vacancy.*' => 'recruitment',
        'appointment.*' => 'appointments',
        'team.dashboard.team-member-appointment-*' => 'appointments',
        'team.dashboard.team-member-add-availability' => 'appointments',
        // Generic TeamDisplay is shared by the events and appointment routes:
        // original route middleware is reapplied on every Livewire update.
        'calendar.*' => 'collaboration',
        'todo.*' => 'collaboration',
        'notice.*' => 'collaboration',
        'document-file.*' => 'documents',
        'url-link.*' => 'documents',
        'customer.dashboard.customer-document-file-create' => 'documents',
        'accounting.*' => 'legacy_finance',
        'misc.vat-return' => 'legacy_finance',
        'cafe-sale.*' => 'catering',
        'seat-table.*' => 'catering',
        'takeaway.*' => 'catering',
        'record-book.dashboard.daybook-booking-display' => 'catering',
        'flash-card.flash-card-current-bookings' => 'catering',
        'flash-card.flash-card-total-bookings-today' => 'catering',
        'flash-card.flash-card-total-takeaways-today' => 'catering',
    ];

    public static function boot(): void
    {
        Livewire::addPersistentMiddleware([RequireModule::class, IsAdmin::class, EnsureEmailIsVerified::class]);

        // An optional widget embedded on a core page must disappear, not break
        // the surrounding page. No optional component is instantiated or run.
        \Livewire\after('pre-mount', function ($name, $params, $key, $parent, $replace) {
            if (!self::allowed($name)) {
                $replace('<span hidden></span>');
            }
        });

        // This hook runs after Livewire verifies its signed snapshot but before
        // hydrating properties, calling application code, or processing uploads.
        \Livewire\before('snapshot-verified', function ($snapshot) {
            abort_unless(self::allowed($snapshot['memo']['name']), 404);
        });

        // CMS pages can compose other modules. Re-evaluate the model's current
        // visibility and module requirements when a previously opened page updates.
        \Livewire\before('hydrate', function ($component) {
            if ($component instanceof WebpageDisplay) {
                abort_unless($component->webpage && RouteHelper::webpageEnabled($component->webpage), 404);
            }
        });
    }

    private static function allowed(string $name): bool
    {
        // Full class names are accepted by Livewire as well as its dot aliases.
        if (str_contains($name, '\\')) {
            $name = app(\Livewire\Mechanisms\ComponentRegistry::class)->getName($name);
        }
        foreach (self::OWNERS as $pattern => $module) {
            if (Str::is($pattern, $name)) {
                return ModuleFlags::enabled($module);
            }
        }
        return true;
    }
}

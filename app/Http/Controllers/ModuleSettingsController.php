<?php

namespace App\Http\Controllers;

use App\Support\ModuleFlags;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ModuleSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'can:is-verified-admin']);
    }

    public function index()
    {
        Gate::authorize('is-verified-admin');
        return response()->view('dashboard.modules', ['modules' => ModuleFlags::forDisplay()], 200, [
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function update(Request $request, string $module)
    {
        Gate::authorize('is-verified-admin');
        abort_unless(isset(ModuleFlags::catalog()[$module]), 404);
        $input = $request->validate(['enabled' => ['required', 'boolean']], [
            'enabled.*' => '请选择启用或关闭。',
        ]);
        $enabled = (bool) $input['enabled'];
        ModuleFlags::set($module, $enabled, (int) $request->user()->getAuthIdentifier());

        return redirect()->route('modules.index')->with('modules_status',
            ModuleFlags::catalog()[$module]['label'].($enabled ? '已启用。' : '已关闭，历史数据保留。'));
    }
}

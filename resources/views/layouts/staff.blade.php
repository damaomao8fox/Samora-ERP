<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', '岗位工作台') · {{ __('Samora ERP') }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-light">
@php($staffMenus = \App\Http\Controllers\StaffWorkspaceController::accessibleMenu(auth()->user(), app(\App\Services\Authorization\PositionAccess::class)))
<header class="bg-white border-bottom">
<div class="container-fluid py-2 d-flex flex-wrap align-items-center justify-content-between">
<a class="h5 mb-0 text-dark" href="{{ route('staff.index') }}">{{ __('Samora ERP') }} · 岗位工作台</a>
<div class="d-flex align-items-center">
<span class="text-muted mr-3">{{ auth()->user()->name }}</span>
<a href="{{ route('website-user-profile') }}" class="btn btn-outline-secondary btn-sm mr-2">个人中心</a>
@if(auth()->user()->role === 'admin')<a href="{{ route('dashboard') }}" class="btn btn-outline-primary btn-sm mr-2">管理后台</a>@endif
<form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-light btn-sm">退出登录</button></form>
</div></div>
<nav class="container-fluid py-2 d-flex flex-wrap" aria-label="授权业务菜单">
<a class="btn btn-sm btn-light mr-2 my-1" href="{{ route('staff.index') }}">岗位首页</a>
@foreach($staffMenus as $menu)
 <a class="btn btn-sm btn-outline-primary mr-2 my-1" href="{{ route($menu['route'], $menu['parameters']) }}">{{ $menu['title'] }}</a>
@endforeach
</nav></header>
<main class="container-fluid py-3">@yield('content')</main>
</body></html>

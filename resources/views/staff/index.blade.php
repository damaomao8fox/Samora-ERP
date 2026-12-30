@extends('layouts.staff')
@section('title','岗位工作台')
@section('content')
<h1 class="h4">岗位工作台</h1>
<p class="text-muted">以下是管理员为你分配的业务菜单。操作和数据范围以岗位授权为准。</p>
<div class="row">
@foreach($menus as $menu)
<div class="col-md-4 col-lg-3 mb-3"><div class="card h-100 shadow-sm"><div class="card-body">
<h2 class="h5">{{ $menu['title'] }}</h2><p class="text-muted">{{ $menu['description'] }}</p>
<a class="btn btn-primary btn-block" href="{{ route($menu['route'], $menu['parameters']) }}">进入</a>
</div></div></div>
@endforeach
</div>
@endsection

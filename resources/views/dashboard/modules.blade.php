@extends('layouts.app')
@section('content')
<main class="container-fluid py-4">
    <p class="text-muted mb-1">系统管理</p>
    <h1 class="h3 mb-3">模块管理</h1>
    <p>核心业务始终开启：商品、采购、销售、电商订单、库存、客户与供应商、中国财税、经营报表及系统管理。</p>
    @if(session('modules_status'))
        <div class="alert alert-success" role="status">{{ session('modules_status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h5 mt-2">可选模块</h2>
            <p class="mb-1 text-muted">默认全部关闭。开启后，有相应权限的用户才能访问。关闭会立即隐藏入口并停用相关页面，不会删除历史记录；重新开启即可继续使用。</p>
        </div>
        <ul class="list-group list-group-flush">
        @foreach($modules as $key => $module)
            <li class="list-group-item d-flex align-items-center justify-content-between flex-wrap">
                <div class="py-1 mr-3">
                    <strong>{{ $module['label'] }}</strong>
                    <span class="badge ml-2 {{ $module['enabled'] ? 'badge-success' : 'badge-secondary' }}">{{ $module['enabled'] ? '已开启' : '已关闭' }}</span>
                    <p class="text-muted mb-0">{{ $module['description'] }}</p>
                </div>
                <form method="post" action="{{ route('modules.update', ['module' => $key]) }}">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $module['enabled'] ? '0' : '1' }}">
                    <button class="btn btn-sm {{ $module['enabled'] ? 'btn-outline-secondary' : 'btn-outline-primary' }}"
                            type="submit" aria-label="{{ $module['enabled'] ? '关闭' : '开启' }}{{ $module['label'] }}">
                        {{ $module['enabled'] ? '关闭模块' : '开启模块' }}
                    </button>
                </form>
            </li>
        @endforeach
        </ul>
    </div>
</main>
@endsection

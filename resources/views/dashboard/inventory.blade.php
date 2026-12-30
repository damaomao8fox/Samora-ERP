@extends('layouts.app')
@section ('content')
  @can('is-verified-admin')
    <nav class="d-flex flex-wrap py-2 px-2" aria-label="库存业务">
      <a href="{{ route('inventory.warehouses') }}" class="btn btn-primary btn-sm mr-2 my-1">仓库作业台 · 出入库 / 调拨 / 盘点</a>
      <a href="{{ route('inventory.returns.index') }}" class="btn btn-outline-primary btn-sm my-1">按原单退货</a>
    </nav>
  @endcan
  @livewire('inventory.inventory-component')
@endsection

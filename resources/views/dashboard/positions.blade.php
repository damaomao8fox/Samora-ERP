<!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>岗位与权限 · {{ config('app.name') }}</title>
  <style>
    *{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#203045;font:16px/1.6 system-ui,"Microsoft YaHei",sans-serif}
    main{max-width:1000px;margin:auto;padding:24px 16px 44px}a{color:#185aa4}a:focus-visible,summary:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid #0476b8;outline-offset:2px}
    h1,h2,h3,p{margin:0 0 .6rem}h1{font-size:1.8rem}h2{font-size:1.3rem}h3{font-size:1.07rem}section,fieldset{min-width:0}
    section{background:white;border:1px solid #d6dfe9;border-radius:.7rem;padding:1.15rem;margin-top:1.1rem}
    .muted,.meta{color:#47596e;font-size:.94rem}.meta{margin:.2rem 0}.grid{display:grid;gap:.9rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr))}
    fieldset{border:1px solid #c9d4df;border-radius:.5rem;padding:.55rem .9rem;margin:.9rem 0}legend{font-weight:650;padding:0 .2rem}
    label.check{display:block;padding:.16rem 0;cursor:pointer}input[type=checkbox]{width:1rem;height:1rem;vertical-align:-.15rem}
    .field{display:block;margin:.65rem 0}.field>span{display:block;font-weight:600}.field input,.field select,.field textarea{font:inherit;max-width:100%;width:100%;border:1px solid #a6b3c1;border-radius:4px;padding:.3rem .5rem}
    .btn{display:inline-block;cursor:pointer;background:#235989;color:white;border:0;border-radius:.35rem;padding:.45rem .85rem;font:inherit}
    .notice,.error{padding:.65rem .9rem;margin:.9rem 0;border-left:4px solid #16704a;background:#eaf6ef}.error{border-color:#9e2b1f;background:#fff2ee}
    .entry{padding:.6rem 0;border-top:1px solid #e2e7ee}summary{cursor:pointer}.tag{background:#ebf1f8;color:#254968;padding:.12rem .4rem;border-radius:.3rem;font-size:.86rem}
    .bar{display:flex;gap:.8rem;align-items:baseline;flex-wrap:wrap}.actions{margin-top:.8rem}.anchor{scroll-margin-top:1rem}
  </style>
</head>
<body><main>
  <a href="{{ route('dashboard-users') }}">← 返回用户管理</a>
  <h1>岗位与权限</h1>
  <p class="muted">先设置岗位，再分配给普通账户。菜单决定能看到什么，操作决定能做什么，数据范围决定能处理哪些记录。</p>
  <nav class="bar" aria-label="页内导航"><a href="#position-list">已有岗位</a><a href="#position-editor">岗位设置</a><a href="#members">账户分配</a></nav>
  @if(session('positions_status'))<p class="notice" role="status">{{ session('positions_status') }}</p>@endif
  @if($errors->any())
    <div class="error" role="alert"><strong>未保存，请检查：</strong><ul>@foreach($errors->all() as $msg)<li>{{ $msg }}</li>@endforeach</ul></div>
  @endif
  @php
    $positionMap = $positions->keyBy('id');
    $warehouseNames = $warehouses->pluck('name','id');
    $positionIds = fn($userId) => $assignments->get($userId, collect())->pluck('position_id')->map(fn($v) => (int)$v)->all();
    $permissionKeys = fn($id) => $grants->get($id, collect())->pluck('permission_key')->all();
    $warehouseIds = fn($id) => $locations->get($id, collect())->pluck('warehouse_id')->map(fn($v) => (int)$v)->all();
    $positionContext = 'position:'.($position->id ?? 'new');
    $retry = old('_form') === $positionContext;
    $field = function($key,$fallback) use($retry) { $v = $retry ? old($key,$fallback) : $fallback; return is_scalar($v) ? $v : ''; };
    $checked = fn($key,$fallback,$retry) => $retry ? array_filter((array)old($key,[]),'is_scalar') : $fallback;
    $selectedKeys = $checked('permissions', $permissionKeys($position->id ?? 0), $retry);
    $selectedWarehouses = array_map('intval',$checked('warehouse_ids', $warehouseIds($position->id ?? 0), $retry));
  @endphp
  <section id="position-list" class="anchor">
    <div class="bar"><h2>已有岗位</h2><a href="{{ route('positions.index') }}#position-editor">新建岗位</a></div>
    @forelse($positions as $p)
      @php
        $applied = $permissionKeys($p->id);
        $lists = ['menu'=>[], 'operation'=>[]];
        foreach ($catalog as $key => $perm) {if (in_array($key,$applied,true)) {$lists[$perm['kind']][]=$perm['label'];}}
        $placeNames = array_filter(array_map(fn($id) => $warehouseNames->get($id), $warehouseIds($p->id)));
      @endphp
      <details class="entry">
        <summary><strong>{{ $p->name }}</strong> <span class="tag">{{ $p->is_active ? '启用' : '暂停' }}</span></summary>
        @if($p->description)<p class="meta">{{ $p->description }}</p>@endif
        <p class="meta">菜单：{{ implode('、', $lists['menu']) ?: '无' }}<br>操作：{{ implode('、', $lists['operation']) ?: '无' }}</p>
        <p class="meta">单据：{{ $p->owner_scope === 'all' ? '全部人员' : '本人创建' }}；仓库：{{ $p->warehouse_scope === 'all' ? '全部仓库' : (implode('、', $placeNames) ?: '未授权任何仓库') }}</p>
        <a href="{{ route('positions.index',['edit'=>$p->id]) }}#position-editor">编辑此岗位</a>
      </details>
    @empty
      <p>还没有岗位。新建岗位后，普通账户才可以获得相应权限。</p>
    @endforelse
  </section>

  <section id="position-editor" class="anchor">
    <h2>{{ $position ? '编辑岗位：'.$position->name : '新建岗位' }}</h2>
    <form method="post" action="{{ $position ? route('positions.update',['position'=>$position->id]) : route('positions.store') }}">
      @csrf
      <input type="hidden" name="_form" value="{{ $positionContext }}">
      <div class="grid">
        <label class="field"><span>岗位名称（必填）</span><input name="name" maxlength="100" required placeholder="例如：华东仓库员" value="{{ $field('name',$position->name ?? '') }}"></label>
        <label class="field"><span>状态</span><select name="is_active"><option value="1" @selected((string)$field('is_active',$position->is_active ?? 1)==='1')>启用</option><option value="0" @selected((string)$field('is_active',$position->is_active ?? 1)==='0')>暂停（立即停止授权）</option></select></label>
      </div>
      <label class="field"><span>说明（选填）</span><textarea name="description" maxlength="500" rows="2">{{ $field('description',$position->description ?? '') }}</textarea></label>
      <div class="grid">
      @foreach(['menu'=>'菜单权限','operation'=>'操作权限'] as $kind=>$caption)
        <fieldset><legend>{{ $caption }}</legend>
        @foreach($catalog as $key => $perm)
          @if($perm['kind'] === $kind)
            <label class="check"><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key,$selectedKeys,true))> {{ $perm['label'] }}
              @if($perm['requires'])<small class="muted">（需 {{ implode('、',array_map(fn($k)=>$catalog[$k]['label'],$perm['requires'])) }}）</small>@endif
            </label>
          @endif
        @endforeach
        </fieldset>
      @endforeach
      </div>
      <fieldset><legend>数据权限</legend>
        <div class="grid"><label class="field"><span>单据范围</span><select name="owner_scope">
          <option value="own" @selected($field('owner_scope',$position->owner_scope ?? 'own')==='own')>仅本人创建的记录</option>
          <option value="all" @selected($field('owner_scope',$position->owner_scope ?? 'own')==='all')>全部人员的记录</option>
        </select></label>
        <label class="field"><span>仓库范围</span><select name="warehouse_scope">
          <option value="selected" @selected($field('warehouse_scope',$position->warehouse_scope ?? 'selected')==='selected')>仅指定仓库</option>
          <option value="all" @selected($field('warehouse_scope',$position->warehouse_scope ?? 'selected')==='all')>全部仓库（含以后新增）</option>
        </select></label></div>
        <p class="muted">选择“仅指定仓库”时，未勾选任何仓库即无仓库数据权限。选择“全部仓库”时，下方勾选不生效。只有全部仓库岗位可获“新建仓库”权限。</p>
        <div class="grid">
          @forelse($warehouses as $w)
            <label class="check"><input type="checkbox" name="warehouse_ids[]" value="{{ $w->id }}" @checked(in_array((int)$w->id,$selectedWarehouses,true))> {{ $w->name }}（{{ $w->code }}）</label>
          @empty<span class="muted">暂无可选仓库。</span>@endforelse
        </div>
      </fieldset>
      <button class="btn" type="submit">{{ $position ? '保存岗位' : '创建岗位' }}</button>
    </form>
  </section>

  <section id="members" class="anchor">
    <h2>普通账户的岗位分配</h2>
    <p class="muted">一个账户可兼任多个岗位。一次操作所需的菜单、操作及数据范围必须由同一个岗位满足。分配岗位不会把普通账户变成管理员。</p>
    @if($member)
      @php
        $assigned = array_map('intval',$checked('position_ids',$positionIds($member->id),old('_form')==='member:'.$member->id));
      @endphp
      <form method="post" action="{{ route('positions.assign') }}">
        @csrf
        <input type="hidden" name="_form" value="member:{{ $member->id }}">
        <input type="hidden" name="user_id" value="{{ $member->id }}">
        <fieldset><legend>为 {{ $member->name }} 分配岗位</legend>
          <p class="meta">{{ $member->email }}</p>
          @forelse($positions->where('is_active',true) as $p)
            <label class="check"><input type="checkbox" name="position_ids[]" value="{{ $p->id }}" @checked(in_array((int)$p->id,$assigned,true))> {{ $p->name }}</label>
          @empty<p>暂无启用的岗位。</p>@endforelse
          <p class="muted">保存时将以本次勾选为准，原来分配的暂停岗位也会移除。全部取消勾选并保存，即撤销此账户的所有岗位，不会删除账户。</p>
          <button class="btn" type="submit">保存此账户的岗位</button>
        </fieldset>
      </form>
    @endif
    @forelse($members as $u)
      @php
        $names=[];
        foreach ($positionIds($u->id) as $pid) { $jp=$positionMap->get($pid); if($jp){$names[]=$jp->name.($jp->is_active?'':'（暂停）');}}
      @endphp
      <div class="entry"><div class="bar"><strong>{{ $u->name }}</strong><span class="meta">{{ $u->email }}</span><a href="{{ route('positions.index',['member'=>$u->id,'page'=>$members->currentPage()]) }}#members">分配岗位</a></div>
      <p class="meta">当前岗位：{{ implode('、',$names) ?: '尚未分配' }}</p></div>
    @empty<p>暂无普通账户。</p>@endforelse
    <nav class="bar actions" aria-label="账户分页">
      @if($members->previousPageUrl())<a href="{{ $members->previousPageUrl() }}#members">上一页</a>@endif
      @if($members->nextPageUrl())<a href="{{ $members->nextPageUrl() }}#members">下一页</a>@endif
    </nav>
  </section>
</main></body></html>

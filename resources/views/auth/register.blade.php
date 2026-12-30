<!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>注册账户 · {{ config('app.name') }}</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm"><div class="card-body">
          <div class="small text-muted mb-2">{{ __('Samora ERP') }}</div>
          <h1 class="h4">注册账户</h1>
          <p class="text-muted">普通账户可直接注册；管理员账户需要现有管理员邀请。</p>
          @if ($errors->any())
            <div class="alert alert-danger" role="alert"><ul class="mb-0">
              @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul></div>
          @endif
          <form method="post" action="{{ route('register.store') }}">
            @csrf
            <div class="form-group">
              <label for="name">姓名</label>
              <input class="form-control" id="name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="255" required autocomplete="name">
            </div>
            <div class="form-group">
              <label for="email">邮箱</label>
              <input class="form-control" id="email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" maxlength="255" required autocomplete="email">
            </div>
            <div class="form-group">
              <label for="account_type">账户类型</label>
              <select class="form-control" name="account_type" id="account_type" required>
                <option value="standard" @selected(old('account_type') !== 'admin')>普通账户</option>
                <option value="admin" @selected(old('account_type') === 'admin')>管理员账户（需要邀请）</option>
              </select>
            </div>
            <div id="invite-group" class="form-group">
              <label for="invitation_code">管理员邀请码</label>
              <input class="form-control" id="invitation_code" name="invitation_code" type="password" maxlength="64" autocomplete="off" spellcheck="false" aria-describedby="invite-help">
              <small id="invite-help" class="form-text text-muted">仅注册管理员时填写。请使用受邀邮箱；邀请码在 24 小时内有效，只能使用一次。</small>
            </div>
            <div class="form-group">
              <label for="password">密码（至少 8 个字符）</label>
              <input class="form-control" id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
            </div>
            <div class="form-group">
              <label for="password_confirmation">确认密码</label>
              <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <p class="small text-muted">
              @if ($localDesktop) 桌面版账户仅保存在此设备，无需收取验证邮件。
              @else 注册后请打开邮箱中的验证链接，完成账户验证。 @endif
            </p>
            <button class="btn btn-primary btn-block" type="submit">注册账户</button>
          </form>
          <p class="mb-0 mt-3">已有账户？<a href="{{ route('login') }}">返回登录</a></p>
        </div></div>
      </div>
    </div>
  </main>
  <script>
    const type = document.getElementById('account_type');
    const code = document.getElementById('invitation_code');
    function updateInvite() {
      const invited = type.value === 'admin';
      document.getElementById('invite-group').hidden = !invited;
      code.required = invited;
      code.disabled = !invited;
      if (!invited) code.value = '';
    }
    type.addEventListener('change', updateInvite);
    updateInvite();
  </script>
</body>
</html>

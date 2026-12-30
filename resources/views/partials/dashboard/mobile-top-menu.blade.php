<header class="bg-white border-bottom px-3 py-2">
    <div class="d-flex align-items-center justify-content-between">
        <a class="font-weight-bold text-dark" href="{{ route('dashboard') }}">钐合ERP</a>
        @auth
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-link btn-sm" type="submit">退出登录</button></form>
        @endauth
    </div>
    @can('is-verified-admin')
    <details><summary class="py-2">业务导航</summary>
        @include('partials.dashboard.business-navigation')
        <a class="d-block p-2" href="{{ route('dashboard-user-own-profile') }}">个人资料</a>
        <a class="d-block p-2" href="{{ route('dashboard-change-password') }}">修改密码</a>
    </details>
    @endcan
</header>

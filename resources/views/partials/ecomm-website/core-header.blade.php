<header class="bg-white border-bottom">
    <nav class="container d-flex align-items-center justify-content-between flex-wrap py-3" aria-label="商城导航">
        <a class="h5 mb-0 text-dark font-weight-bold" href="{{ route('website-home') }}">{{ $company->name }}</a>
        <div class="d-flex align-items-center flex-wrap">
            <a class="px-2" href="{{ route('website-home') }}">商城首页</a>
            <a class="px-2" href="{{ route('website-checkout') }}">购物车</a>
            @auth
                <a class="px-2" href="{{ route('website-user-profile') }}">个人中心</a>
                @can('is-verified-admin')
                    <a class="px-2" href="{{ route('dashboard') }}">经营工作台</a>
                @else
                    <a class="px-2" href="{{ route('staff.index') }}">岗位工作台</a>
                @endcan
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-link btn-sm" type="submit">退出登录</button></form>
            @else
                <a class="px-2" href="{{ route('login') }}">登录</a>
                <a class="px-2" href="{{ route('register') }}">注册</a>
            @endauth
        </div>
    </nav>
</header>

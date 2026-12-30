{{-- Desktop and mobile share one catalog; only verified administrators see these links. --}}
@can('is-verified-admin')
@php
    $coreNavigation = [
        '商品与库存' => [
            'product' => '商品', 'product-category' => '商品分类', 'product-vendor' => '商品供应关系',
            'dashboard-inventory' => '库存总览', 'inventory.warehouses' => '仓库与库存流水',
            'inventory.returns.index' => '采购与销售退货',
        ],
        '采购与销售' => [
            'dashboard-purchase' => '采购单', 'sale' => '销售单', 'dashboard-sale-quotation' => '报价单',
            'customer' => '客户', 'dashboard-vendor' => '供应商', 'online-order' => '电商订单',
            'product-question' => '商品咨询', 'website-home' => '查看商城',
        ],
        '财务与经营报表' => [
            'cn.accounting.index' => '中国财务账套', 'china-vat.index' => '中国增值税',
            'dashboard-expense' => '费用', 'daybook' => '日记账', 'weekbook' => '周报', 'dashboard-report' => '经营报表',
        ],
        '系统管理' => [
            'modules.index' => '模块管理', 'positions.index' => '岗位与权限', 'admin-invitations.index' => '管理员邀请',
            'dashboard-users' => '用户管理', 'dashboard-user-group' => '用户组',
            'company' => '企业资料', 'dashboard-settings' => '系统设置', 'dashboard-help' => '帮助',
        ],
    ];
    $optionalNavigation = [
        'education' => ['教育招生', ['dashboard-educ-institution' => '院校与专业']],
        'events' => ['活动管理', ['dashboard-organizing-committee' => '组委会', 'dashboard-sponsors' => '赞助商', 'dashboard-quick-contacts' => '活动联系人']],
        'cms' => ['网站内容', ['dashboard-cms-webpage' => '网页', 'dashboard-cms-post' => '文章', 'dashboard-cms-nav-menu' => '网站导航', 'dashboard-cms-gallery' => '图库', 'dashboard-cms-theme' => '主题']],
        'marketing' => ['营销与反馈', ['dashboard-contact-form' => '联系留言', 'dashboard-newsletter-subscription' => '邮件订阅', 'dashboard-testimonial' => '客户评价']],
        'catering' => ['餐饮管理', ['cafesale' => '堂食与桌台', 'takeaway' => '外卖']],
        'recruitment' => ['招聘管理', ['dashboard-vacancy' => '招聘岗位']],
        'appointments' => ['预约管理', ['dashboard-appointment' => '预约记录', 'dashboard-team' => '预约团队']],
        'collaboration' => ['办公协作', ['dashboard-calendar' => '日历', 'dashboard-calendar-group' => '日历分组', 'dashboard-todo' => '待办']],
        'documents' => ['资料库', ['dashboard-document-file' => '文件资料', 'dashboard-document-url-link' => '网址资料']],
        'legacy_finance' => ['历史财税', ['dashboard-accounting' => '旧版账簿', 'dashboard-vat' => '旧版增值税']],
    ];
    foreach ($optionalNavigation as $key => [$label, $links]) {
        if (\App\Support\ModuleFlags::enabled($key)) {
            $coreNavigation[$label] = $links;
        }
    }
@endphp
<nav class="bg-white text-dark px-3 py-2" aria-label="管理后台业务菜单">
    <a href="{{ route('dashboard') }}" class="d-block py-2 font-weight-bold text-dark">经营工作台</a>
    @foreach ($coreNavigation as $section => $links)
        <details class="border-top py-2" @if(array_key_exists(request()->route()?->getName() ?? '', $links)) open @endif>
            <summary class="font-weight-bold" style="cursor: pointer">{{ $section }}</summary>
            <div class="pt-1 pl-3">
            @foreach ($links as $name => $title)
                <a class="d-block py-1 @if(request()->routeIs($name)) font-weight-bold @endif"
                   @if(request()->routeIs($name)) aria-current="page" @endif href="{{ route($name) }}">{{ $title }}</a>
            @endforeach
            </div>
        </details>
    @endforeach
</nav>
@endcan

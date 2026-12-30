{{-- Show only in bigger screens --}}
<div class="d-none d-md-block">

  {{-- Top most button in the left menu. --}}

  @if (has_module('dashboard'))
    @include ('partials.dashboard.app-left-menu-button',
        [
            'btnRoute' => 'dashboard',
            'iconFaClass' => 'fas fa-tv',
            'btnText' => __('Dashboard'),
        ])
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
      @if (config('app.cmp_type') === 'shop')
        @include ('partials.dashboard.app-left-menu-button',
            [
                'btnRoute' => 'sale',
                'iconFaClass' => 'fas fa-dice-d6',
                'btnText' => __('Sales'),
            ])
      @else
        @include ('partials.dashboard.app-left-menu-button',
            [
                'btnRoute' => 'sale',
                'iconFaClass' => 'fas fa-skating',
                'btnText' => __('Takeaway'),
            ])
      @endif
    @endcan

    @if (config('app.cmp_type') === 'cafe')
      @include ('partials.dashboard.app-left-menu-button',
          [
              'btnRoute' => 'cafesale',
              'iconFaClass' => 'fas fa-table', 'btnText' => __('Tables'), ])
    @endif

    @include ('partials.dashboard.app-left-menu-button',
        [
            'btnRoute' => 'customer',
            'iconFaClass' => 'fas fa-users',
            'btnText' => __('Customer'),
        ])

    @include ('partials.dashboard.app-left-menu-button',
        [
            'btnRoute' => 'dashboard-purchase',
            'iconFaClass' => 'fas fa-shopping-cart',
            'btnText' => __('Purchase'),
        ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-vendor',
      'iconFaClass' => 'fas fa-users',
      'btnText' => __('Vendors'),
    ])

    @include ('partials.dashboard.app-left-menu-button',
        [
            'btnRoute' => 'dashboard-expense',
            'iconFaClass' => 'fas fa-tools',
            'btnText' => __('Expense'),
        ])
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
      @if (config('app.cmp_type') === 'cafe')
        @include ('partials.dashboard.app-left-menu-button',
            [
                'btnRoute' => 'menu',
                'iconFaClass' => 'fas fa-list',
                'btnText' => __('Menu'),
            ])
      @else
        @include ('partials.dashboard.app-left-menu-button',
            [
                'btnRoute' => 'menu',
                'iconFaClass' => 'fas fa-list',
                'btnText' => __('Products'),
            ])
      @endif
    @endcan

    @can ('is-admin')
      @include ('partials.dashboard.app-left-menu-button',
          [
              'btnRoute' => 'daybook',
              'iconFaClass' => 'fas fa-book',
              'btnText' => __('Daybook'),
          ])

      @include ('partials.dashboard.app-left-menu-button',
          [
              'btnRoute' => 'weekbook',
              'iconFaClass' => 'fas fa-book',
              'btnText' => __('Weekbook'),
          ])

    @endcan

    @can ('is-admin')
      @include ('partials.dashboard.app-left-menu-button',
          [
              'btnRoute' => 'online-order',
              'iconFaClass' => 'fas fa-cloud-download-alt',
              'btnText' => __('Weborder'),
          ])
    @endcan
  @endif

  @if (has_module('shop'))
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-report',
      'iconFaClass' => 'fas fa-chart-line',
      'btnText' => __('Report'),
    ])
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-inventory',
      'iconFaClass' => 'fas fa-dolly',
      'btnText' => __('Inventory'),
    ])
    @if (config('app.has_vat') == true)
      @include ('partials.dashboard.app-left-menu-button', [
        'btnRoute' => 'dashboard-vat',
        'iconFaClass' => 'fas fa-solar-panel',
        'btnText' => __('VAT'),
      ])
    @endif
  @endif


  {{--
  |
  |
  | CMS route buttons
  |
  |
  --}}

  @if (has_module('cms'))
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-cms-webpage',
      'iconFaClass' => 'fas fa-globe',
      'btnText' => __('Pages'),
    ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-cms-post',
      'iconFaClass' => 'fas fa-book',
      'btnText' => __('Posts'),
    ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-cms-nav-menu',
      'iconFaClass' => 'fas fa-book',
      'btnText' => __('Nav menu'),
    ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-cms-gallery',
      'iconFaClass' => 'fas fa-image',
      'btnText' => __('Gallery'),
    ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-team',
      'iconFaClass' => 'fas fa-users',
      'btnText' => __('Team'),
    ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-quick-contacts',
      'iconFaClass' => 'fas fa-users',
      'btnText' => __('Quick contacts'),
    ])
  @endif

  {{--
  |
  |
  | BGC route buttons
  |
  |
  --}}

  @if (has_module('bgc'))
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-organizing-committee',
      'iconFaClass' => 'fas fa-users',
      'btnText' => __('Organizing committee'),
    ])

    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-sponsors',
      'iconFaClass' => 'fas fa-users',
      'btnText' => __('Sponsors'),
    ])
  @endif


  {{--
  |
  |
  | Misc modules
  | 
  |
  --}}

  @can ('is-admin')
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'company',
      'iconFaClass' => 'fas fa-home',
      'btnText' => __('Company'),
    ])
  @endcan

  @can ('is-admin')
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-settings',
      'iconFaClass' => 'fas fa-cog',
      'btnText' => __('Settings'),
    ])
  @endcan

  @if (has_module('todo'))
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-todo',
      'iconFaClass' => 'fas fa-tasks',
      'btnText' => __('Todo'),
    ])
  @endif

  @can ('is-admin')
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'cn.accounting.index',
      'iconFaClass' => 'fas fa-book',
      'btnText' => '中国财务账套',
    ])
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'china-vat.index',
      'iconFaClass' => 'fas fa-calculator',
      'btnText' => '中国增值税',
    ])
  @endcan
  @if (has_module('accounting'))
    @include ('partials.dashboard.app-left-menu-button', [
      'btnRoute' => 'dashboard-accounting',
      'iconFaClass' => 'fas fa-book',
      'btnText' => __('Accounting'),
    ])
  @endif
</div>

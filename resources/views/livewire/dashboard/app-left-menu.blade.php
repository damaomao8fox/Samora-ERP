<div class="w-100">

  <div class="d-none d-md-block">
    <div>
      @if (false)
      @include ('partials.dashboard.app-left-menu-button',
          [
              'btnRoute' => 'dashboard',
              'iconFaClass' => 'fas fa-tv',
              'btnText' => __('Dashboard'),
              'bordered' => 'yes',
          ])
      @endif
      <div>
        <a href="{{ route('dashboard') }}"
            class="btn w-100 h-100 py-3 o-heading text-left rounded-0
              @if(Route::current()->getName() == 'dashboard')
                o-app-left-menu-hl-color-bg o-app-left-menu-hl-color-text
              @else
              @endif
            "
            style="
              @if(Route::current()->getName() == 'dashboard')
                background-color: {{ config('app.app_left_menu_hl_color_bg') }};
                color: {{ config('app.app_left_menu_hl_color_text') }};
              @else
                background-color: {{ config('app.app_left_menu_bg_color') }};
                color: {{ config('app.app_left_menu_text_color') }};
              @endif
            "
            >
      
          <div class="d-flex">
            <div class="d-flex justify-content-center mr-2 mt-1">
              <i class="fas fa-tv {{ config('app.app_menu_dropdown_button_text_color') }}-rm"></i>
            </div>
            <div class="d-flex justify-content-center o-heading-rm {{ config('app.app_left_menu_hl_color_text') }}-rm"
            style="
            ">
              <strong>
              {{ __('Dashboard') }}
              </strong>
            </div>
          </div>
      
        </a>
      </div>
    </div>
  
    @can ('is-verified-admin')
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
    @if (has_module('product'))
      @if ($modes['product'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('product')",
            'btnIconFaClass' => 'fas fa-dice-d6',
            'btnText' => __('Product'),
            'btnCheckMode' => 'product',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('product')",
            'btnIconFaClass' => 'fas fa-dice-d6',
            'btnText' => __('Product'),
            'btnCheckMode' => 'product',
        ])
      @endif
  
      @if ($modes['product'])

        {{--
        |
        |
        | Product route buttons
        |
        |
        --}}
  
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'product',
                    'iconFaClass' => 'fas fa-dice-d6',
                    'btnText' => __('Products'),
                ])
  
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'product-category',
                    'iconFaClass' => 'fas fa-folder-open',
                    'btnText' => __('Product category'),
                ])
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'product-vendor',
                    'iconFaClass' => 'fas fa-users',
                    'btnText' => __('Product vendor'),
                ])
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'product-question',
                    'iconFaClass' => 'fas fa-question',
                    'btnText' => __('Product question'),
                ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-inventory',
              'iconFaClass' => 'fas fa-dolly',
              'btnText' => __('Inventory'),
            ])
          </div>
        </div>
  
      @endif
    @endif
  
    @if (has_module('shop'))
      @if ($modes['shop'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('shop')",
            'btnIconFaClass' => 'fas fa-shopping-cart',
            'btnText' => __('Shop'),
            'btnCheckMode' => 'shop',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('shop')",
            'btnIconFaClass' => 'fas fa-shopping-cart',
            'btnText' => __('Shop'),
            'btnCheckMode' => 'shop',
        ])
      @endif
  
      @if ($modes['shop'])

        {{--
        |
        |
        | Shop route buttons
        |
        |
        --}}
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'sale',
                    'iconFaClass' => 'fas fa-dice-d6',
                    'btnText' => __('Sales'),
                ])
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'dashboard-purchase',
                    'iconFaClass' => 'fas fa-shopping-cart',
                    'btnText' => __('Purchase'),
                ])
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'dashboard-expense',
                    'iconFaClass' => 'fas fa-tools',
                    'btnText' => __('Expense'),
                ])
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'online-order',
                    'iconFaClass' => 'fas fa-cloud-download-alt',
                    'btnText' => __('Online order'),
                ])
            @if (config('app.has_vat') == true)
              @include ('partials.dashboard.app-left-menu-button', [
                'btnRoute' => 'dashboard-vat',
                'iconFaClass' => 'fas fa-solar-panel',
                'btnText' => __('VAT'),
              ])
            @endif
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-sale-quotation',
              'iconFaClass' => 'fas fa-edit',
              'btnText' => __('Quotation'),
            ])
            @if (config('app.cmp_type') === 'cafe')
              @include ('partials.dashboard.app-left-menu-button',
                  [
                      'btnRoute' => 'cafesale',
                      'iconFaClass' => 'fas fa-table', 'btnText' => __('Tables'), ])
            @endif
          </div>
        </div>
      @endif
    @endif
  
    @if (has_module('cms'))
      @if ($modes['cms'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('cms')",
            'btnIconFaClass' => 'fas fa-book',
            'btnText' => __('CMS'),
            'btnCheckMode' => 'cms',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('cms')",
            'btnIconFaClass' => 'fas fa-book',
            'btnText' => __('CMS'),
            'btnCheckMode' => 'cms',
        ])
      @endif

      @if ($modes['cms'])
        {{--
        |
        |
        | CMS route buttons
        |
        |
        --}}
  
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-cms-webpage',
              'iconFaClass' => 'fas fa-clone',
              'btnText' => __('Pages'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-cms-post',
              'iconFaClass' => 'fas fa-edit',
              'btnText' => __('Posts'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-cms-gallery',
              'iconFaClass' => 'fas fa-image',
              'btnText' => __('Gallery'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-cms-nav-menu',
              'iconFaClass' => 'fas fa-link',
              'btnText' => __('Nav menu'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-cms-theme',
              'iconFaClass' => 'fas fa-sliders',
              'btnText' => __('Appearence'),
            ])
          </div>
        </div>
      @endif
    @endif

    @if (has_module('crm'))
      @if ($modes['crm'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('crm')",
            'btnIconFaClass' => 'fas fa-users',
            'btnText' => __('CRM'),
            'btnCheckMode' => 'crm',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('crm')",
            'btnIconFaClass' => 'fas fa-users',
            'btnText' => __('CRM'),
            'btnCheckMode' => 'crm',
        ])
      @endif
  
      @if ($modes['crm'])
  
        {{--
        |
        |
        | CRM route buttons
        |
        |
        --}}
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'customer',
                    'iconFaClass' => 'fas fa-users',
                    'btnText' => __('Customer'),
                ])
            @include ('partials.dashboard.app-left-menu-button',
            [
              'btnRoute' => 'dashboard-vendor',
              'iconFaClass' => 'fas fa-users',
              'btnText' => __('Vendors'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-contact-form',
              'iconFaClass' => 'fas fa-sms',
              'btnText' => __('Contact message'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-appointment',
              'iconFaClass' => 'fas fa-paste',
              'btnText' => __('Appointment'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-newsletter-subscription',
              'iconFaClass' => 'fas fa-envelope',
              'btnText' => __('Newsletter subscription'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-testimonial',
              'iconFaClass' => 'fas fa-sms',
              'btnText' => __('Testimonial'),
            ])
          </div>
        </div>
      @endif
    @endif
  
    @if (has_module('calendar'))
      @if ($modes['calendar'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('calendar')",
            'btnIconFaClass' => 'fas fa-calendar',
            'btnText' => __('Calendar'),
            'btnCheckMode' => 'calendar',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('calendar')",
            'btnIconFaClass' => 'fas fa-calendar',
            'btnText' => __('Calendar'),
            'btnCheckMode' => 'calendar',
        ])
      @endif
  
      @if ($modes['calendar'])
  
        {{--
        |
        |
        | School route buttons
        |
        |
        --}}
  
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-calendar',
              'iconFaClass' => 'fas fa-calendar',
              'btnText' => __('Calendar'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-calendar-group',
              'iconFaClass' => 'fas fa-users',
              'btnText' => __('Calendar group'),
            ])
  
          </div>
        </div>
      @endif
    @endif
  
    @if (has_module('team'))
      @if ($modes['team'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('team')",
            'btnIconFaClass' => 'fas fa-users',
            'btnText' => __('Team'),
            'btnCheckMode' => 'team',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('team')",
            'btnIconFaClass' => 'fas fa-users',
            'btnText' => __('Team'),
            'btnCheckMode' => 'team',
        ])
      @endif
  
      @if ($modes['team'])
  
        {{--
        |
        |
        | Team route buttons
        |
        |
        --}}
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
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
          </div>
        </div>
      @endif
    @endif

  
    @if (has_module('hr'))
      @if ($modes['hr'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('hr')",
            'btnIconFaClass' => 'fas fa-users',
            'btnText' => __('HR'),
            'btnCheckMode' => 'hr',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('hr')",
            'btnIconFaClass' => 'fas fa-users',
            'btnText' => __('HR'),
            'btnCheckMode' => 'hr',
        ])
      @endif
  
      @if ($modes['hr'])
  
        {{--
        |
        |
        | HR route buttons
        |
        |
        --}}
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-vacancy',
              'iconFaClass' => 'fas fa-edit',
              'btnText' => __('Vacancy'),
            ])
          </div>
        </div>
      @endif
    @endif
  
    @if (has_module('project'))
      @if ($modes['project'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('project')",
            'btnIconFaClass' => 'fas fa-th',
            'btnText' => __('Project'),
            'btnCheckMode' => 'project',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('project')",
            'btnIconFaClass' => 'fas fa-th',
            'btnText' => __('Project'),
            'btnCheckMode' => 'project',
        ])
      @endif
  
      @if ($modes['project'])
  
        {{--
        |
        |
        | Project route buttons
        |
        |
        --}}
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-todo',
              'iconFaClass' => 'fas fa-tasks',
              'btnText' => __('Tasks'),
            ])
          </div>
        </div>
      @endif
    @endif
  
    @if (has_module('document'))
      @if ($modes['document'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('document')",
            'btnIconFaClass' => 'fas fa-folder-open',
            'btnText' => __('Document'),
            'btnCheckMode' => 'document',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('document')",
            'btnIconFaClass' => 'fas fa-folder-open',
            'btnText' => __('Document'),
            'btnCheckMode' => 'document',
        ])
      @endif
  
      @if ($modes['document'])
  
        {{--
        |
        |
        | Document route buttons
        |
        |
        --}}
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-document-url-link',
              'iconFaClass' => 'fas fa-link',
              'btnText' => __('Link'),
            ])
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-document-file',
              'iconFaClass' => 'fas fa-file',
              'btnText' => __('File'),
            ])
          </div>
        </div>
      @endif
    @endif
  
    @if ($modes['bgc'])
      {{--
      |
      |
      | BGC route buttons
      |
      |
      --}}
  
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
  
    @if (has_module('report'))
      @if ($modes['report'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('report')",
            'btnIconFaClass' => 'fas fa-chart-line',
            'btnText' => __('Report'),
            'btnCheckMode' => 'report',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('report')",
            'btnIconFaClass' => 'fas fa-chart-line',
            'btnText' => __('Report'),
            'btnCheckMode' => 'report',
        ])
      @endif
  
      @if ($modes['report'])
  
        {{--
        |
        |
        | Report route buttons
        |
        |
        --}}
  
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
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
  
            @include ('partials.dashboard.app-left-menu-button', [
              'btnRoute' => 'dashboard-report',
              'iconFaClass' => 'fas fa-chart-line',
              'btnText' => __('Report'),
            ])
          </div>
        </div>
      @endif
    @endif
  
    @if (has_module('educ'))
  
      @if ($modes['educ'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('educ')",
            'btnIconFaClass' => 'fas fa-book',
            'btnText' => __('Education Consultancy'),
            'btnCheckMode' => 'educ',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('educ')",
            'btnIconFaClass' => 'fas fa-book',
            'btnText' => __('Education Consultancy'),
            'btnCheckMode' => 'educ',
        ])
      @endif
  
      @if ($modes['educ'])
  
        {{--
        |
        |
        | Educ route buttons
        |
        |
        --}}
  
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'dashboard-educ-institution',
                    'iconFaClass' => 'fas fa-building',
                    'btnText' => __('Institution'),
                ])
  
            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'weekbook',
                    'iconFaClass' => 'fas fa-book',
                    'btnText' => __('Program'),
                ])
          </div>
        </div>
      @endif
    @endif

    @if (has_module('accounting'))
      @if ($modes['accounting'])
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "exitMode('accounting')",
            'btnIconFaClass' => 'fas fa-book',
            'btnText' => __('Accounting'),
            'btnCheckMode' => 'accounting',
        ])
      @else
        @include ('partials.dashboard.app-left-menu-button-lw', [
            'btnClickMethod' => "enterModeSilent('accounting')",
            'btnIconFaClass' => 'fas fa-book',
            'btnText' => __('Accounting'),
            'btnCheckMode' => 'accounting',
        ])
      @endif
  
      @if ($modes['accounting'])
  
        {{--
        |
        |
        | Accounting route buttons
        |
        |
        --}}
  
        <div class="p-3 mb-3">
          <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">

            @include ('partials.dashboard.app-left-menu-button',
                [
                    'btnRoute' => 'dashboard-accounting',
                    'iconFaClass' => 'fas fa-book',
                    'btnText' => __('Accounting'),
                ])
          </div>
        </div>
      @endif
    @endif

    @if ($modes['more'])
      @include ('partials.dashboard.app-left-menu-button-lw', [
          'btnClickMethod' => "exitMode('more')",
          'btnIconFaClass' => 'fas fa-th-large',
          'btnText' => __('More'),
          'btnCheckMode' => 'more',
      ])
    @else
      @include ('partials.dashboard.app-left-menu-button-lw', [
          'btnClickMethod' => "enterModeSilent('more')",
          'btnIconFaClass' => 'fas fa-th-large',
          'btnText' => __('More'),
          'btnCheckMode' => 'more',
      ])
    @endif
  
    @if ($modes['more'])

      {{--
      |
      |
      | More route buttons
      |
      |
      --}}
  
      <div class="p-3 mb-3">
        <div class="py-3" style="background-color: rgba(0, 0, 0, 0.2); border-radius: 15px;">
          @include ('partials.dashboard.app-left-menu-button',
              [
                  'btnRoute' => 'company',
                  'iconFaClass' => 'fas fa-th',
                  'btnText' => __('Company'),
              ])

          @include ('partials.dashboard.app-left-menu-button',
              [
                  'btnRoute' => 'dashboard-users',
                  'iconFaClass' => 'fas fa-users',
                  'btnText' => __('Users'),
              ])

          @include ('partials.dashboard.app-left-menu-button',
              [
                  'btnRoute' => 'dashboard-settings',
                  'iconFaClass' => 'fas fa-cogs',
                  'btnText' => __('Settings'),
              ])
        </div>
      </div>
    @endif
  </div>

</div>

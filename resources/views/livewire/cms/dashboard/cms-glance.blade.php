<div class="bg-white border">

  <div class="row" style="margin: auto;">
    <div class="col-md-6 m-0 p-0" role="button">
      @include ('partials.misc.glance-card', [
          'bsBgClass' => 'bg-white',
          'btnRoute' => 'dashboard-cms-post',
          'iconFaClass' => 'fas fa-edit',
          'btnTextPrimary' => __('Posts'),
          'btnTextSecondary' => $postCount,
      ])
    </div>

    <div class="col-md-6 m-0" role="button">
      @include ('partials.misc.glance-card', [
          'bsBgClass' => 'bg-white',
          'btnRoute' => 'dashboard-cms-webpage',
          'iconFaClass' => 'fas fa-clone',
          'btnTextPrimary' => __('Pages'),
          'btnTextSecondary' => $webpageCount,
      ])
    </div>
  </div>

</div>

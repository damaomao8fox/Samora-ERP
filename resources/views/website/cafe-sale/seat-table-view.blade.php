@extends ('website.cms.base')

@section ('pageTitleTag')
  <title>{{ $seatTable->name }} {{ env ('CMP_NAME', '') }}</title>
@endsection

@section ('googleAnalyticsTag')
@endsection

@section ('pageDescriptionTag')
  <meta name="description" content="{{ $seatTable->name }}">
@endsection

@section ('fbOgMetaTags')
  <meta property="og:url"                content="{{ Request::url() }}" />
  <meta property="og:type"               content="article" />
  <meta property="og:title"              content="{{ $seatTable->name }}" />
  <meta property="og:description"        content="{{ $seatTable->name }}" />
  <meta property="og:image"              content="{{ asset($company?->logo_image_path ? 'storage/' . $company->logo_image_path : 'favicon.ico') }}" />
@endsection

@section ('content')
  <div class="container-fluid" style="background-color: #eee;">
    <div class="container p-3">
      <section class="card border-0 shadow-sm">
        <div class="card-body">
          <p class="text-muted mb-1">堂食桌台</p>
          <h1 class="h4">{{ $seatTable->name }}</h1>
          <p class="mb-0">当前状态：{{ $seatTable->isBooked() ? '使用中' : '空闲' }}</p>
        </div>
      </section>
    </div>
  </div>
@endsection

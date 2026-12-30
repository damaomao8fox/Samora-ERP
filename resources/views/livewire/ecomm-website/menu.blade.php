<div>

  @foreach ($webpages as $webpage)
        @continue(! \App\Helpers\RouteHelper::webpageEnabled($webpage))
    <a href="{{ route('website-webpage', ['permalink' => ltrim($webpage->permalink, '/')]) }}">
      {{ $webpage->permalink }}
    </a>
  @endforeach

</div>

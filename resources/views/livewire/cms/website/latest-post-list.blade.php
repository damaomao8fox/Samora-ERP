<div class="border bg-white">

  <div class="table-responsive">
    <table class="table">
      <tr>
        <th class="bg-light text-dark font-weight-bold">
          {{ __('Latest posts') }}
        </th>
      </tr>
      @foreach ($webpages as $webpage)
        @continue(! \App\Helpers\RouteHelper::webpageEnabled($webpage))
      <tr>
        <td>
          <a href="{{ route('website-webpage', ['permalink' => ltrim($webpage->permalink, '/')]) }}" class="text-reset text-decoration-none">
            {{ \App\Support\UiLabels::display($webpage->name) }}
          </a>
        </td>
      </tr>
      @endforeach
    </table>
  </div>

</div>

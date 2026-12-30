@if($pg->previousPageUrl() || $pg->nextPageUrl())
<nav class="pager" aria-label="翻页">
@if($pg->previousPageUrl())<a href="{{ $pg->previousPageUrl() }}">上一页</a>@endif <span>第 {{ $pg->currentPage() }} 页</span>
@if($pg->nextPageUrl())<a href="{{ $pg->nextPageUrl() }}">下一页</a>@endif
</nav>@endif

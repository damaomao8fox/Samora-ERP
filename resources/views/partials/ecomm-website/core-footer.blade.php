<footer class="border-top bg-light mt-4 py-3">
    <div class="container">
        @module('marketing')
            <div class="mb-2">
                <a href="{{ route('website-write-testimonial') }}">提交客户评价</a>
                @livewire('ecomm-website.subscribe-us')
            </div>
        @endmodule
        <small class="text-muted">&copy; {{ date('Y') }} {{ $company->name }} · 钐合ERP</small>
    </div>
</footer>

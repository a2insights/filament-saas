<div class="prose prose-sm max-w-none dark:prose-invert">
    @if (\Illuminate\Support\Facades\View::exists($page))
        @include($page)
    @else
        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ $page }}
        </p>
    @endif
</div>

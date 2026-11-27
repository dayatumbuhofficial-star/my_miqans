@php
    $content = $widget->settings['content'] ?? '';
@endphp

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 prose dark:prose-invert max-w-none">
    {!! $content !!}
</div>

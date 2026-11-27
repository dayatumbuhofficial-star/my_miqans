@php
    $mediaType = $widget->settings['media_type'] ?? 'image';
    $image = $widget->settings['image'] ?? null;
    $imageUrl = $image ? (str_starts_with($image, 'http') ? $image : asset('storage/' . $image)) : null;
    $youtubeUrl = $widget->settings['youtube_url'] ?? null;
    $caption = $widget->settings['caption'] ?? null;

    $embedUrl = null;
    if ($mediaType === 'youtube_url' && filled($youtubeUrl)) {
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/', $youtubeUrl, $matches)) {
            $embedUrl = 'https://www.youtube.com/embed/' . $matches[1];
        }
    }
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 text-center">
    @if($mediaType === 'image' && $imageUrl)
        <div class="rounded-3xl overflow-hidden shadow-xl border border-slate-200 dark:border-white/10 mx-auto inline-block max-w-full">
            <img src="{{ $imageUrl }}" alt="{{ $caption ?? 'Media' }}" class="w-full h-auto object-cover max-h-[500px]">
        </div>
    @elseif($mediaType === 'youtube_url' && $embedUrl)
        <div class="aspect-video w-full rounded-3xl overflow-hidden shadow-2xl border border-slate-200 dark:border-white/10">
            <iframe class="w-full h-full" src="{{ $embedUrl }}" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
    @endif

    @if(filled($caption))
        <p class="mt-3 text-xs sm:text-sm italic opacity-75">
            {{ $caption }}
        </p>
    @endif
</div>

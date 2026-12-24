@extends('layouts.storefront')

@section('title', ($page->meta_title ?: $page->title) . ' — ' . app(\App\Services\SiteSettingService::class)->get('brand_name', 'My MIQANS'))

@section('content')
    <div class="cms-page-wrapper">
        @if ($page->visibleSections->isEmpty() && $page->is_homepage)
            <x-storefront.intensive-class-section />
        @endif

        @forelse($page->visibleSections as $section)
            <x-cms.section-renderer :section="$section" :page="$page" />
            @if ($loop->first && $page->is_homepage)
                <x-storefront.intensive-class-section />
            @endif
        @empty
            @if (! $page->is_homepage)
                <div class="max-w-3xl mx-auto py-24 text-center px-4">
                    <h1 class="text-3xl font-extrabold mb-4">{{ $page->title }}</h1>
                    <p class="text-sm opacity-70">Halaman ini belum memiliki section aktif.</p>
                </div>
            @endif
        @endforelse
    </div>
@endsection

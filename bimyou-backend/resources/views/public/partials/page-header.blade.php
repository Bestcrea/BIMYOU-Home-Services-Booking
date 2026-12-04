<section class="border-b border-bimyon-line bg-gradient-to-b from-bimyon-soft to-white">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <h1 class="text-3xl font-bold leading-snug text-bimyon-ink md:text-4xl">{{ $pageTitle }}</h1>
        <span class="mt-3 block h-1 w-14 rounded-full bg-bimyon-gold" aria-hidden="true"></span>
        @if (! empty($pageSubtitle))
            <p class="mt-4 max-w-2xl text-bimyon-muted">{{ $pageSubtitle }}</p>
        @endif
    </div>
</section>

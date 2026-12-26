<main class="page">
    <h1>{{ $locale === 'ar' ? 'من يبيع ما تبحث عنه، وبكم؟' : 'Who sells it nearby, and for how much?' }}</h1>
    <ul>
        @foreach ($shops as $shop)
            <li><a href="/{{ $locale }}/shops/{{ $shop->slug }}">{{ $shop["name_$locale"] }}, {{ $shop["area_$locale"] }}</a></li>
        @endforeach
    </ul>
</main>

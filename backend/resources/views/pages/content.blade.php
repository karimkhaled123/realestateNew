<main class="page">
    <h1>{{ $content['title'] }}</h1>
    @foreach ($content['sections'] as $section)
        <h2>{{ $section['heading'] }}</h2>
        @foreach ($section['paragraphs'] as $paragraph)
            <p>{{ $paragraph }}</p>
        @endforeach
    @endforeach
</main>

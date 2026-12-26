@php($ar = $locale === 'ar')
<main class="page">
    <h1>{{ $shop["name_$locale"] }}</h1>
    @if ($shop->is_sample)
        <p>{{ $ar ? 'مثال، وليس متجراً حقيقياً' : 'Sample, not a real shop' }}</p>
    @endif
    <p>{{ $shop["address_$locale"] }}, {{ $shop["area_$locale"] }}</p>
    @foreach ($shop->items->groupBy("section_$locale") as $section => $items)
        <h2>{{ $section }}</h2>
        <ul>
            @foreach ($items as $item)
                <li>{{ $item["name_$locale"] }}: {{ number_format($item->price, $item->currency === 'USD' ? 2 : 0) }} {{ $item->currency }} ({{ $ar ? 'تاريخ التحقّق' : 'checked' }} {{ $item->price_checked_at->toDateString() }})</li>
            @endforeach
        </ul>
    @endforeach
    <p>{{ $ar ? 'يُرجى تأكيد السعر مع المتجر.' : 'Please confirm the price with the shop.' }}</p>
</main>

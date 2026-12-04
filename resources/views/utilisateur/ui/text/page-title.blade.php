{{-- Grand titre de page, animé mot par mot. Usage : <x-ui::text.page-title text="Exports RACC / SAV" /> --}}
@props(['text'])
<h1 {{ $attributes->merge(['class' => 'u-page-title']) }}>
    @foreach (preg_split('/\s+/', trim($text)) as $word)
        <span class="u-word" style="--w: {{ $loop->index }}">{{ $word }}</span>
    @endforeach
</h1>

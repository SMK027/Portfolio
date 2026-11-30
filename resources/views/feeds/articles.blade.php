{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <title>{{ __('Veille') }} — {{ $profile->fullName() }}{{ $theme ? ' · '.$theme->name : '' }}</title>
    <id>{{ route('articles.feed', $theme ? ['theme' => $theme->slug] : []) }}</id>
    <link rel="self" type="application/atom+xml" href="{{ route('articles.feed', $theme ? ['theme' => $theme->slug] : []) }}"/>
    <link rel="alternate" type="text/html" href="{{ route('articles.index', $theme ? ['theme' => $theme->slug] : []) }}"/>
    <updated>{{ $updated->toAtomString() }}</updated>
    <author><name>{{ $profile->fullName() }}</name></author>
    <generator>{{ config('app.name') }}</generator>
@foreach ($articles as $article)
    <entry>
        <title>{{ $article->title }}</title>
        <id>{{ route('articles.show', $article) }}</id>
        <link rel="alternate" type="text/html" href="{{ route('articles.show', $article) }}"/>
        <published>{{ $article->published_at->toAtomString() }}</published>
        <updated>{{ $article->updated_at->toAtomString() }}</updated>
        <author><name>{{ $article->author?->name ?? $profile->fullName() }}</name></author>
@foreach ($article->themes as $t)
        <category term="{{ $t->slug }}" label="{{ $t->name }}"/>
@endforeach
@if ($article->excerpt)
        <summary type="text">{{ $article->excerpt }}</summary>
@endif
@if ($article->thumbnailUrl())
        <link rel="enclosure" href="{{ url($article->thumbnailUrl()) }}"/>
@endif
    </entry>
@endforeach
</feed>

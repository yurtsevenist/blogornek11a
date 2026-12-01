@extends('layouts.master')

@section('content')
<main class="article-page container-shell">
    @if (!empty($isPreview))
        <div role="status" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;padding:12px 16px;border:1px solid #d8c59f;border-radius:10px;background:#fff8e7;color:#574522;font-size:13px">
            <span><strong>Önizleme:</strong> Bu yazı ziyaretçilere açık değil.</span>
            <a href="{{ route('admin.posts.edit', $post) }}" style="font-weight:700;text-decoration:underline">Düzenlemeye dön</a>
        </div>
    @endif
    <a class="back-link" href="{{ route('post') }}"><span aria-hidden="true">←</span> Tüm yazılar</a>
    <header class="article-header">
        <span class="category-pill">{{ mb_strtoupper($post->categories->pluck('name')->join(', ') ?: 'Genel', 'UTF-8') }}</span>
        <h1>{{ $post->title }}</h1>
        <p class="article-deck">{{ $post->excerpt }}</p>
        <div class="author-row"><span class="avatar">{{ mb_substr($post->author_name ?? 'Y', 0, 1, 'UTF-8') }}</span><div><strong>{{ $post->author_name ?? 'Yazıhane ekibi' }}</strong><span>{{ optional($post->published_at)->format('d.m.Y') ?? 'Tarih belirtilmedi' }} · {{ $post->read_time ?? 1 }} dk okuma</span></div></div>
    </header>
    <div class="article-cover article-cover--{{ ['sage', 'peach', 'lilac'][$post->id % 3] }}" role="img" aria-label="{{ $post->title }} illüstrasyonu" @if ($post->cover_image) style="background-image: linear-gradient(135deg, rgba(39,43,42,.08), rgba(39,43,42,.22)), url('{{ \Illuminate\Support\Str::startsWith($post->cover_image, 'posts/covers/') ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image) : (\Illuminate\Support\Str::startsWith($post->cover_image, ['http://', 'https://']) ? $post->cover_image : asset($post->cover_image)) }}')" @endif>
        @if ($post->id % 3 === 1)
            <span class="art-sun"></span><span class="art-plant">✳</span>
        @elseif ($post->id % 3 === 2)
            <span class="art-moon">☾</span><span class="art-window"><i></i><i></i><i></i><i></i></span>
        @else
            <span class="art-scribble">~</span><span class="art-flower">✿</span>
        @endif
        <span class="art-note">{{ $post->categories->pluck('name')->join(' · ') }}</span>
    </div>
    <article class="prose article-body">
        @if (preg_match('/<\/?[a-z][^>]*>/i', $post->body))
            {!! $post->body !!}
        @else
            @foreach (preg_split('/\R{2,}/', trim($post->body)) as $index => $paragraph)
                <p @if ($index === 0) class="lead" @endif>{{ $paragraph }}</p>
            @endforeach
        @endif
    </article>
    <div class="article-end"><span>Bu yazı sana iyi geldiyse paylaş.</span><a class="read-link" href="{{ route('post') }}">Başka yazılar keşfet <span aria-hidden="true">→</span></a></div>
</main>
@endsection

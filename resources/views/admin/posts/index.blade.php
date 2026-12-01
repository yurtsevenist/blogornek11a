@extends('admin.layouts.master')

@section('title', 'Blog yazıları')

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid d-flex justify-content-between align-items-center">
        <div><h1 class="fs-3 mb-1">Blog yazıları</h1><p class="text-secondary mb-0">Yazılarını oluştur ve yönet.</p></div>
        <a href="{{ route('admin.posts.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni yazı</a>
    </div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Başlık</th><th>Kategori</th><th>Durum</th><th>Yayın tarihi</th><th class="text-end">İşlemler</th></tr></thead>
            <tbody>
            @forelse ($posts as $post)
                <tr>
                    <td><div class="fw-semibold">{{ $post->title }}</div><small class="text-secondary">{{ $post->slug }}</small></td>
                    <td>{{ $post->categories->pluck('name')->join(', ') ?: '—' }}</td>
                    <td><span class="badge {{ $post->is_published ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $post->is_published ? 'Yayında' : 'Taslak' }}</span></td>
                    <td>{{ $post->published_at ? $post->published_at->format('d.m.Y H:i') : '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" aria-label="Önizle"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-sm btn-outline-primary" aria-label="Düzenle"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="d-inline" data-swal-confirm="delete-post" data-swal-message="{{ $post->title }} yazısı kalıcı olarak silinecek.">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Sil"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">Henüz blog yazısı yok.</td></tr>
            @endforelse
            </tbody>
        </table></div><div class="card-footer">{{ $posts->links('pagination::bootstrap-5') }}</div></div>
    </div></div>
</main>
@endsection

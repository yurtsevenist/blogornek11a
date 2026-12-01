@extends('admin.layouts.master')

@section('title', 'Hata kayıtları')

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center">
        <div class="col-sm-7"><h1 class="mb-0 fs-3">Hata kayıtları</h1><p class="text-secondary mb-0 mt-1">Uygulamada oluşan sunucu hataları</p></div>
        <div class="col-sm-5"><ol class="breadcrumb float-sm-end mb-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Hata kayıtları</li></ol></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="row g-3 mb-3">
            <div class="col-sm-6"><div class="small-box text-bg-danger"><div class="inner"><h3>{{ $totalCount }}</h3><p>Toplam hata kaydı</p></div><i class="small-box-icon bi bi-bug"></i></div></div>
            <div class="col-sm-6"><div class="small-box text-bg-warning"><div class="inner"><h3>{{ $todayCount }}</h3><p>Bugünkü hata</p></div><i class="small-box-icon bi bi-calendar2-day"></i></div></div>
        </div>
        <div class="card"><div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title fw-semibold">Son kayıtlar</h3>
            <form method="GET" class="d-flex gap-2"><select name="status" class="form-select form-select-sm" aria-label="Çözüm durumu"><option value="">Tüm durumlar</option><option value="open" @selected(request('status') === 'open')>Açık</option><option value="resolved" @selected(request('status') === 'resolved')>Çözüldü</option></select><button class="btn btn-sm btn-outline-primary">Filtrele</button></form>
        </div>
        <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Tarih</th><th>Durum</th><th>Hata türü</th><th>Mesaj</th><th>İstek</th><th>Cihaz</th><th>Kullanıcı</th><th></th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr><td class="text-nowrap">{{ $log->created_at->format('d.m.Y H:i:s') }}</td><td><span class="badge {{ $log->status === 'resolved' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $log->status === 'resolved' ? 'Çözüldü' : 'Açık' }}</span></td><td><span class="badge text-bg-danger">{{ class_basename($log->exception) }}</span></td><td style="min-width:260px">{{ \Illuminate\Support\Str::limit($log->message, 140) }}</td><td>{{ $log->method }} {{ $log->url ? parse_url($log->url, PHP_URL_PATH) : '—' }}</td><td>{{ $log->device_type ?? 'Bilinmiyor' }}<br><small class="text-secondary">{{ $log->platform }} · {{ $log->browser }}</small></td><td>{{ $log->user_name ?? 'Anonim' }}<br><small class="text-secondary">{{ $log->user_email }}</small></td><td><a href="{{ route('admin.logs.show', $log) }}" class="btn btn-sm btn-outline-secondary">Detay</a></td></tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5"><i class="bi bi-check-circle fs-3 d-block mb-2"></i>Henüz hata kaydı yok.</td></tr>
            @endforelse
            </tbody>
        </table></div></div>
        @if($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
        </div>
    </div></div>
</main>
@endsection

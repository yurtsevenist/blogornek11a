@extends('admin.layouts.master')

@section('title', 'Hata detayı')

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="d-flex justify-content-between align-items-center"><div><h1 class="mb-0 fs-3">Hata detayı</h1><p class="text-secondary mb-0 mt-1">{{ $log->created_at->format('d.m.Y H:i:s') }}</p></div><div class="d-flex gap-2"><button type="button" class="btn btn-primary" id="copy-error-log"><i class="bi bi-clipboard me-1"></i>Hata kaydını kopyala</button><a href="{{ route('admin.logs.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kayıtlara dön</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @if($log->status === 'resolved')
                <form method="POST" action="{{ route('admin.logs.reopen', $log) }}">@csrf @method('PATCH')<button class="btn btn-outline-warning"><i class="bi bi-arrow-counterclockwise me-1"></i>Yeniden aç</button></form>
            @else
                <form method="POST" action="{{ route('admin.logs.resolve', $log) }}">@csrf @method('PATCH')<button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Çözüldü olarak işaretle</button></form>
            @endif
            <form method="POST" action="{{ route('admin.logs.destroy', $log) }}" data-swal-confirm="delete-log" data-swal-message="Bu hata kaydı kalıcı olarak silinecek.">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Sil</button></form>
        </div>
        <div class="card"><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Durum</dt><dd class="col-sm-9"><span class="badge {{ $log->status === 'resolved' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $log->status === 'resolved' ? 'Çözüldü' : 'Açık' }}</span>@if($log->resolved_at) <span class="text-secondary ms-2">{{ $log->resolved_at->format('d.m.Y H:i') }} · {{ $log->resolved_by ? 'Kullanıcı ID ' . $log->resolved_by : '' }}</span>@endif</dd>
                <dt class="col-sm-3">Hata türü</dt><dd class="col-sm-9"><code>{{ $log->exception }}</code></dd>
                <dt class="col-sm-3">Mesaj</dt><dd class="col-sm-9"><pre class="text-wrap mb-0">{{ $log->message }}</pre></dd>
                <dt class="col-sm-3">Dosya ve satır</dt><dd class="col-sm-9"><code>{{ $log->file }}:{{ $log->line }}</code></dd>
                <dt class="col-sm-3">İstek</dt><dd class="col-sm-9">{{ $log->method }} {{ $log->url }}</dd>
                <dt class="col-sm-3">Kullanıcı</dt><dd class="col-sm-9">{{ $log->user_name ?? 'Anonim' }}{{ $log->user_email ? ' · ' . $log->user_email : '' }}{{ $log->user_id ? ' (ID: ' . $log->user_id . ')' : '' }}</dd>
                <dt class="col-sm-3">IP adresi</dt><dd class="col-sm-9">{{ $log->ip_address ?? '—' }}</dd>
                <dt class="col-sm-3">Cihaz</dt><dd class="col-sm-9">{{ $log->device_type ?? 'Bilinmiyor' }} · {{ $log->platform ?? 'Bilinmiyor' }} · {{ $log->browser ?? 'Bilinmiyor' }}</dd>
                <dt class="col-sm-3">User-Agent</dt><dd class="col-sm-9"><small>{{ $log->user_agent ?? '—' }}</small></dd>
                <dt class="col-sm-3">Dil / ortam</dt><dd class="col-sm-9">{{ $log->accept_language ?? '—' }} / {{ $log->environment ?? '—' }}</dd>
                <dt class="col-sm-3">Önceki sayfa</dt><dd class="col-sm-9">{{ $log->referer ?? '—' }}</dd>
                <dt class="col-sm-3">Rota adı</dt><dd class="col-sm-9">{{ $log->route_name ?? '—' }}</dd>
                <dt class="col-sm-3">Stack trace</dt><dd class="col-sm-9"><pre class="bg-body-tertiary p-3 rounded text-wrap mb-0">{{ $log->trace }}</pre></dd>
            </dl>
        </div></div>
    </div></div>
</main>
<textarea id="error-log-copy-source" readonly style="position:fixed;left:-10000px;top:0" aria-hidden="true">HATA KAYDI
Zaman: {{ $log->created_at->format('d.m.Y H:i:s T') }}
Tür: {{ $log->exception }}
Mesaj: {{ $log->message }}
Dosya: {{ $log->file }}:{{ $log->line }}
İstek: {{ $log->method }} {{ $log->url }}
Rota: {{ $log->route_name ?? '—' }}
Kullanıcı: {{ $log->user_name ?? 'Anonim' }}{{ $log->user_email ? ' · ' . $log->user_email : '' }}{{ $log->user_id ? ' (ID: ' . $log->user_id . ')' : '' }}
IP: {{ $log->ip_address ?? '—' }}
Cihaz: {{ $log->device_type ?? 'Bilinmiyor' }} · {{ $log->platform ?? 'Bilinmiyor' }} · {{ $log->browser ?? 'Bilinmiyor' }}
User-Agent: {{ $log->user_agent ?? '—' }}
Dil: {{ $log->accept_language ?? '—' }}
Önceki sayfa: {{ $log->referer ?? '—' }}
Ortam: {{ $log->environment ?? '—' }}

Stack trace:
{{ $log->trace }}</textarea>
@endsection

@push('scripts')
<script>
    document.getElementById('copy-error-log').addEventListener('click', async function () {
        const source = document.getElementById('error-log-copy-source');
        try {
            await navigator.clipboard.writeText(source.value);
        } catch (error) {
            source.style.position = 'static';
            source.select();
            document.execCommand('copy');
            source.style.position = 'fixed';
            source.style.left = '-10000px';
        }
        toastr.success('Hata kaydı panoya kopyalandı.');
    });
</script>
@endpush

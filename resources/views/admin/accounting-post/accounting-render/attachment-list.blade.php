@if(!empty($attachments))
    <section class="wijha-attachment-list no-print" data-print-hide aria-label="{{ $isEnglish ? 'Attachments' : 'المرفقات' }}">
        <div class="wijha-attachment-list-head">
            <div><small>{{ $isEnglish ? 'Supporting documents' : 'المستندات المرفقة' }}</small><h2>{{ $isEnglish ? 'Attachments' : 'المرفقات' }}</h2></div>
            <span>{{ count($attachments) }}</span>
        </div>
        <div class="wijha-attachment-list-grid">
            @foreach($attachments as $attachment)
                <a class="wijha-attachment-link" href="{{ route('admin.accounting.attachment', ['publicId' => $attachment['public_id']]) }}">
                    <span class="wijha-attachment-filemark">{{ strtoupper(pathinfo($attachment['original_name'], PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                    <span class="wijha-attachment-meta"><strong>{{ $attachment['original_name'] }}</strong><small>{{ number_format(((int) $attachment['size_bytes']) / 1048576, 2) }} MB · {{ $isEnglish ? 'Download' : 'تنزيل' }}</small></span>
                    <span class="wijha-attachment-download" aria-hidden="true">↓</span>
                </a>
            @endforeach
        </div>
    </section>
    <style>
    .wijha-attachment-list{--wal-bg:#f4f8fa;--wal-card:#fff;--wal-line:#d5e4ea;--wal-ink:#173d53;--wal-muted:#678395;--wal-accent:#087d98;margin:18px 0;padding:17px;border:1px solid var(--wal-line);border-radius:15px;background:var(--wal-bg);color:var(--wal-ink)}[data-theme=dark] .wijha-attachment-list{--wal-bg:#102f40;--wal-card:#173d50;--wal-line:#355d70;--wal-ink:#eff8fb;--wal-muted:#adc5cf;--wal-accent:#67d4de}.wijha-attachment-list-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.wijha-attachment-list-head small,.wijha-attachment-meta small{color:var(--wal-muted)}.wijha-attachment-list-head h2{margin:3px 0 0;font-size:17px}.wijha-attachment-list-head>span{min-width:30px;height:30px;display:grid;place-items:center;border-radius:999px;background:var(--wal-card);color:var(--wal-accent);font-weight:800}.wijha-attachment-list-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:9px}.wijha-attachment-link{display:flex;align-items:center;gap:10px;min-width:0;padding:10px;border:1px solid var(--wal-line);border-radius:12px;background:var(--wal-card);color:var(--wal-ink);text-decoration:none}.wijha-attachment-link .wijha-attachment-filemark{width:40px;height:40px;flex-basis:40px}.wijha-attachment-link .wijha-attachment-meta{flex:1}.wijha-attachment-link .wijha-attachment-meta strong{display:block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px}.wijha-attachment-download{color:var(--wal-accent);font-size:20px;font-weight:800}
    </style>
@endif

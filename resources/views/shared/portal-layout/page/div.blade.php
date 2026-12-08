{{-- @preserve-markup --}}
<div data-notification data-type="{{ $pendingNoticeType ?? 'success' }}" role="{{ ($pendingNoticeType ?? 'success') === 'error' ? 'alert' : 'status' }}">{{ $pendingNotice }}
</div>

{{-- @preserve-markup --}}
<article class="box admin-chart-card admin-donut-card">
    <div class="admin-chart-heading">
        <div>
            <span class="eyebrow dark">{{ $eyebrow }}
            </span>
            <h2>{{ $title }}
            </h2>
            <small>{{ $note }}
            </small>
        </div>
        <span class="admin-chart-mark">{!! $adminIcon($icon) !!}
        </span>
    </div>
    <div class="admin-donut-layout">
        <div class="admin-donut-visual">
            <svg viewBox="0 0 120 120" role="img" aria-label="{{ $title }}" class="admin-donut-svg">
                <circle class="admin-donut-track" cx="60" cy="60" r="44" pathLength="100"/>
                <g transform="rotate(-90 60 60)">

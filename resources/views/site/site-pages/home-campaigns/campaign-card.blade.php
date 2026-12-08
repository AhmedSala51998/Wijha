{{-- @preserve-markup --}}
<a class="campaign-card" href="{{ $target }}">
    <div class="campaign-card-visual campaign-{{ $c[0] }}">
        <span class="campaign-pill">{{ $campaignEn ? $c[3] : $c[2] }}
        </span>
        <span class="campaign-card-icon" aria-hidden="true">{{ $c[1] }}
        </span>
        <span class="campaign-wordmark">WIJHA
        </span>
        <span class="campaign-visual-line" aria-hidden="true">
        </span>
    </div>
    <div class="campaign-card-copy">
        <h3>{{ $campaignEn ? $c[5] : $c[4] }}
        </h3>
        <p>{{ $campaignEn ? $c[7] : $c[6] }}
        </p>
        <strong>{{ $campaignEn ? $c[9] : $c[8] }} 
            <span aria-hidden="true">↗
            </span>
        </strong>
    </div>
</a>

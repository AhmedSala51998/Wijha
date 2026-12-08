{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<span class="airline-logo" style="--airline-color:{{ $f['color'] }}">
    <img src="{{ $f['logo'] }}" alt="{{ $catalog->display($f['airline_name'] ?? '', $f['airline_name_en'] ?? null) }}" loading="lazy" 
        onerror="this.hidden=true;this.nextElementSibling.hidden=false">
    <span hidden>{{ $f['airline'] }}
    </span>
</span>

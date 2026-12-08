{{-- @preserve-markup --}}
<details>
    <summary>{{ $en ? $item[1] : $item[0] }}
        <svg class="home-faq-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="m5.5 7.5 4.5 4.5 4.5-4.5"/>
        </svg>
    </summary>
    <p>{{ $en ? $item[3] : $item[2] }}
    </p>
</details>

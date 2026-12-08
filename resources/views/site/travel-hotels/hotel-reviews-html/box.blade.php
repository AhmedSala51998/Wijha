{{-- @preserve-markup --}}
<article class="box">
    <strong>{{ $review["name"] }} · {{ $review["rating"] }}/5
    </strong>
    <p>{{ $review["review_text"] }}
    </p>
    <small>{{ $review["created_at"] }}
    </small>
</article>

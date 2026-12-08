{{-- @preserve-markup --}}
<div class="box">
    <h2>{{ $english ? 'Hotel and room management' : 'إدارة الفنادق والغرف' }}
    </h2>
    @if($english)
    <p>Add the hotel, its city, and main photo from Offers, then complete its details and rooms here. The main photo and gallery should show the same hotel when entering real data.
    </p>
    @else
    <p>أضف الفندق واسمه ومدينته وصورته الرئيسية من تبويب العروض، ثم أكمل بياناته وغرفه هنا. الصورة الرئيسية 
        ومعرض الصور يجب أن يكونا للفندق نفسه عند إدخال بيانات فعلية.
    </p>
    @endif

    <form method="get" class="admin-filter" action="/admin/hotels">
        <label>{{ $english ? 'Hotel' : 'الفندق' }}
            <select name="hotel">

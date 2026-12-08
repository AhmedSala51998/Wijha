{{-- @preserve-markup --}}
</fieldset>
<script src="/assets/flight-search-controls.js?v=5" defer>
</script>
<fieldset class="search-fields" 
    data-search="hotel" hidden disabled>{!! $hotelsService->hotelSearchControls() !!}
</fieldset>
</form>
<script>(()=>{const form=document.querySelector('.search-panel');const 
    groups=form.querySelectorAll('[data-search]');const sync=()=>{const 
    mode=form.querySelector('input[name="kind"]:checked').value;for(const group of groups){const 
    show=group.dataset.search===mode;group.hidden=!show;group.disabled=!show;}form.dataset.mode=mode;};
    form.querySelectorAll('input[name="kind"]').forEach(r=>r.addEventListener('change',sync));
    form.addEventListener('submit',e=>{if(form.dataset.mode==='hotel'){const 
    a=form.querySelector('[data-search="hotel"] 
    input[name="date"]').value,b=form.querySelector('[data-search="hotel"] 
    input[name="end"]').value;if(a&&b&&b<=a){e.preventDefault();alert('تاريخ المغادرة يجب أن يكون بعد تاريخ 
    الوصول.');}}});sync();})();
</script>
</div>

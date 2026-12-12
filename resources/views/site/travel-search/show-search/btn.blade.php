{{-- @preserve-markup --}}
</select>
</label>
</fieldset>
<button class="btn">{!! $bookingLifecycleService->text('travel.show_results') !!}
</button>
</form>
<script src="/assets/flight-search-controls.js?v=6" defer></script>
<script>(()=>{const 
    form=document.getElementById('results-filters'),kind=document.getElementById('filter-kind');function 
    sync(){for(const box of form.querySelectorAll('[data-filter]')){const 
    on=box.dataset.filter===(kind.value||'all');box.hidden=!on;box.disabled=!on;}}
    kind.addEventListener('change',sync);form.addEventListener('submit',e=>{if(kind.value==='hotel'){const 
    a=form.querySelector('[data-filter="hotel"] 
    [name="date"]').value,b=form.querySelector('[data-filter="hotel"] 
    [name="end"]').value;if(a&&b&&b<=a){e.preventDefault();alert('تاريخ المغادرة يجب أن يكون بعد تاريخ 
    الوصول.');}}});sync();})();
</script>

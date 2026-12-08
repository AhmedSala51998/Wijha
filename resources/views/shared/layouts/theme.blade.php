{{-- @preserve-markup --}}
<script>{!! "\n" !!}(()=>{{!! "\n " !!}const root=document.documentElement;{!! "\n " !!}const 
    adminMode=document.body.classList.contains('admin-page');{!! "\n " !!}const 
    key=adminMode?'wijha-admin-theme':'wijha-theme';{!! "\n " !!}const 
    selector=adminMode?'[data-admin-theme-toggle]':'[data-theme-toggle]';{!! "\n " !!}const 
    english=root.lang==='en';{!! "\n " !!}function render(){{!! "\n  " !!}const 
    dark=root.dataset.theme==='dark';{!! "\n  " !!}document.querySelectorAll(selector).forEach(button=>{{!! 
    "\n   " !!}button.setAttribute('aria-pressed',String(dark));{!! "\n   " 
    !!}button.setAttribute('aria-label',english?(dark?'Switch to light mode':'Switch to dark 
    mode'):(dark?'تفعيل الوضع الفاتح':'تفعيل الوضع الداكن'));{!! "\n   " !!}const 
    label=button.querySelector('.theme-label');{!! "\n   " 
    !!}if(label)label.textContent=english?(dark?'Light mode':'Dark mode'):(dark?'الوضع الفاتح':'الوضع 
    الداكن');{!! "\n   " !!}const icon=button.querySelector('.admin-theme-icon');{!! "\n   " 
    !!}if(icon)icon.dataset.mode=dark?'dark':'light';{!! "\n  " !!}});{!! "\n " !!}}{!! "\n " 
    !!}document.addEventListener('click',event=>{{!! "\n  " !!}const 
    button=event.target.closest(selector);{!! "\n  " !!}if(!button)return;{!! "\n  " 
    !!}event.preventDefault();{!! "\n  " 
    !!}root.dataset.theme=root.dataset.theme==='dark'?'light':'dark';{!! "\n  " 
    !!}try{localStorage.setItem(key,root.dataset.theme)}catch(e){}{!! "\n  " !!}render();{!! "\n " 
    !!}});{!! "\n " !!}render();{!! "\n" !!}})();{!! "\n" !!}
</script>

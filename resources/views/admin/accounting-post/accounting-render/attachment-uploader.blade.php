@php($attachmentEnglish = ($siteContextService->currentLanguage() ?? 'ar') === 'en')
<div class="wijha-attachment-uploader" data-attachment-uploader>
    <input class="wijha-attachment-input" type="file" name="attachments[]" multiple
        accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt"
        data-attachment-input
        data-preview-label="{{ $attachmentEnglish ? 'Preview' : 'معاينة' }}"
        data-remove-label="{{ $attachmentEnglish ? 'Remove file' : 'إزالة الملف' }}"
        data-ready-label="{{ $attachmentEnglish ? 'Ready to attach' : 'المرفقات الجاهزة' }}"
        data-files-label="{{ $attachmentEnglish ? 'files selected' : 'ملفات محددة' }}"
        aria-label="{{ $attachmentEnglish ? 'Choose attachments' : 'اختر المرفقات' }}">
    <div class="wijha-attachment-drop" data-attachment-drop>
        <span class="wijha-attachment-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32" fill="none"><path d="M16 21V5m0 0L9.5 11.5M16 5l6.5 6.5M6 20v5.5A2.5 2.5 0 008.5 28h15a2.5 2.5 0 002.5-2.5V20" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <span class="wijha-attachment-copy">
            <strong>{{ $attachmentEnglish ? 'Drop files here or browse' : 'اسحب الملفات هنا أو اخترها' }}</strong>
            <small>{{ $attachmentEnglish ? 'Optional · up to 10 files · 10 MB each · PDF, images, Office, CSV, TXT' : 'اختياري · حتى 10 ملفات · 10 ميجابايت للملف · PDF وصور وOffice وCSV وTXT' }}</small>
        </span>
        <span class="wijha-attachment-browse">{{ $attachmentEnglish ? 'Browse files' : 'استعراض الملفات' }}</span>
    </div>
    <div class="wijha-attachment-preview" data-attachment-preview aria-live="polite">
        <div class="wijha-attachment-preview-heading" data-attachment-preview-heading hidden>
            <span><strong data-attachment-ready>{{ $attachmentEnglish ? 'Ready to attach' : 'المرفقات الجاهزة' }}</strong><small data-attachment-summary></small></span>
            <span class="wijha-attachment-ready-mark" aria-hidden="true">✓</span>
        </div>
        <div class="wijha-attachment-preview-grid" data-attachment-preview-grid></div>
    </div>
<style>
.wijha-attachment-uploader{--wa-bg:#f5f9fb;--wa-card:#fff;--wa-line:#b9d2de;--wa-ink:#153d53;--wa-muted:#668395;--wa-accent:#087d98;--wa-gold:#ffbf58;position:relative;display:block!important;grid-column:1/-1!important;flex:1 1 100%!important;width:100%;min-width:100%;color:var(--wa-ink)}
.accounting-attachment-field{grid-column:1/-1!important;flex:1 1 100%!important;width:100%!important;min-width:0!important}
[data-theme=dark] .wijha-attachment-uploader{--wa-bg:#102f40;--wa-card:#173d50;--wa-line:#426d81;--wa-ink:#eff8fb;--wa-muted:#adc5cf;--wa-accent:#67d4de;--wa-gold:#ffc05c}
.wijha-attachment-input{position:absolute!important;inset-block-start:0!important;inset-inline:0!important;z-index:3!important;width:100%!important;height:150px!important;min-height:150px!important;padding:0!important;border:0!important;border-radius:18px!important;opacity:0!important;cursor:pointer!important}
.wijha-attachment-drop{box-sizing:border-box;width:100%;min-height:150px!important;display:flex!important;flex-direction:column;justify-content:center;align-items:center;gap:10px;text-align:center;padding:18px 24px;border:1.5px dashed var(--wa-line)!important;border-radius:18px!important;background:radial-gradient(ellipse at 50% 0%,color-mix(in srgb,var(--wa-accent) 10%,var(--wa-bg)),var(--wa-bg) 70%)!important;color:var(--wa-ink)!important;cursor:pointer;transition:border-color .18s,background .18s,box-shadow .18s}
.wijha-attachment-drop:hover,.wijha-attachment-uploader.is-dragover .wijha-attachment-drop{border-color:var(--wa-accent)!important;background:color-mix(in srgb,var(--wa-accent) 9%,var(--wa-bg))!important;box-shadow:0 8px 24px #0b405211}
.wijha-attachment-icon{width:46px;height:46px;display:grid;place-items:center;flex:0 0 46px;border-radius:15px;background:var(--wa-card);color:var(--wa-accent);box-shadow:0 4px 16px #12394b16}.wijha-attachment-icon svg{width:25px;height:25px}
.wijha-attachment-copy{display:grid;gap:5px;flex:0 1 auto}.wijha-attachment-copy strong{font-size:15px;font-weight:850;line-height:1.4}.wijha-attachment-copy small{color:var(--wa-muted);font-size:11px;line-height:1.6}
.wijha-attachment-browse{flex:0 0 auto;padding:8px 15px;border-radius:10px;background:var(--wa-gold);color:#12394b;font-size:12px;font-weight:850;box-shadow:0 4px 12px #e89f2826}
.wijha-attachment-preview{display:none;margin-top:13px;padding:14px;border:1px solid var(--wa-line);border-radius:16px;background:var(--wa-bg)}.wijha-attachment-preview.has-files{display:block}
.wijha-attachment-preview-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:11px}.wijha-attachment-preview-heading[hidden]{display:none!important}.wijha-attachment-preview-heading>span:first-child{display:grid;gap:3px}.wijha-attachment-preview-heading strong{font-size:13px;font-weight:850}.wijha-attachment-preview-heading small{color:var(--wa-muted);font-size:11px}.wijha-attachment-ready-mark{width:27px;height:27px;display:grid;place-items:center;border-radius:50%;background:#e6f5ef;color:#238464;font-weight:900}
.wijha-attachment-preview-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px}
.wijha-attachment-item{position:relative;min-width:0;overflow:hidden;border:1px solid var(--wa-line);border-radius:13px;background:var(--wa-card);box-shadow:0 3px 12px #12394b09}
.wijha-attachment-thumb-wrap{height:124px;display:grid;place-items:center;overflow:hidden;background:linear-gradient(145deg,var(--wa-bg),color-mix(in srgb,var(--wa-accent) 10%,var(--wa-bg)))}.wijha-attachment-thumb{width:100%;height:100%;object-fit:cover}.wijha-attachment-filemark{width:48px;height:48px;display:grid;place-items:center;border-radius:13px;background:var(--wa-card);color:var(--wa-accent);font-size:11px;font-weight:900;text-transform:uppercase;box-shadow:0 4px 16px #12394b12}
.wijha-attachment-meta{display:grid;min-width:0;gap:4px;padding:10px 12px}.wijha-attachment-meta strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px}.wijha-attachment-meta small{color:var(--wa-muted);font-size:10px}
.wijha-attachment-card-actions{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:0 12px 11px}.wijha-attachment-preview-btn{padding:5px 9px;border:1px solid var(--wa-line);border-radius:8px;background:var(--wa-bg);color:var(--wa-accent);font-size:10px;font-weight:800;cursor:pointer}
.wijha-attachment-remove{position:absolute;inset-inline-end:7px;top:7px;width:23px;height:23px;border:0;border-radius:50%;background:var(--wa-bg);color:#b34848;font-size:16px;line-height:1;cursor:pointer}
@media(max-width:600px){.wijha-attachment-input{height:158px!important;min-height:158px!important}.wijha-attachment-drop{min-height:158px!important;padding:16px 12px}.wijha-attachment-copy small{max-width:280px}.wijha-attachment-preview-grid{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}.wijha-attachment-thumb-wrap{height:105px}}
</style>
<script>
(()=>{
    const script=document.currentScript;
    const root=script?.parentElement;
    if(!root?.matches('[data-attachment-uploader]'))return;
    const input=root.querySelector('[data-attachment-input]');
    const preview=root.querySelector('[data-attachment-preview]');
    const heading=root.querySelector('[data-attachment-preview-heading]');
    const grid=root.querySelector('[data-attachment-preview-grid]');
    const summary=root.querySelector('[data-attachment-summary]');
    if(!input||!preview||!grid)return;
    let objectUrls=[];
    const sizeLabel=bytes=>bytes<1024?`${bytes} B`:bytes<1048576?`${(bytes/1024).toFixed(0)} KB`:`${(bytes/1048576).toFixed(1)} MB`;
    const render=()=>{
        objectUrls.forEach(url=>URL.revokeObjectURL(url));objectUrls=[];grid.replaceChildren();
        const files=[...input.files];
        preview.classList.toggle('has-files',files.length>0);
        if(heading)heading.hidden=files.length===0;
        if(summary)summary.textContent=`${files.length} ${input.dataset.filesLabel} · ${sizeLabel(files.reduce((sum,file)=>sum+file.size,0))}`;
        files.forEach((file,index)=>{
            const card=document.createElement('article');card.className='wijha-attachment-item';
            const thumb=document.createElement('div');thumb.className='wijha-attachment-thumb-wrap';
            const extension=(file.name.split('.').pop()||'FILE').slice(0,5).toUpperCase();
            const canPreview=file.type.startsWith('image/')||file.type==='application/pdf';
            const url=URL.createObjectURL(file);objectUrls.push(url);
            if(file.type.startsWith('image/')){const image=document.createElement('img');image.className='wijha-attachment-thumb';image.src=url;image.alt=file.name;thumb.append(image)}
            else{const mark=document.createElement('span');mark.className='wijha-attachment-filemark';mark.textContent=extension;thumb.append(mark)}
            const meta=document.createElement('div');meta.className='wijha-attachment-meta';
            const name=document.createElement('strong');name.textContent=file.name;name.title=file.name;
            const size=document.createElement('small');size.textContent=sizeLabel(file.size);meta.append(name,size);
            const actions=document.createElement('div');actions.className='wijha-attachment-card-actions';
            if(canPreview){const show=document.createElement('button');show.type='button';show.className='wijha-attachment-preview-btn';show.textContent=input.dataset.previewLabel;show.addEventListener('click',()=>window.open(url,'_blank','noopener,noreferrer'));actions.append(show)}
            else{const type=document.createElement('small');type.textContent=extension;actions.append(type)}
            const remove=document.createElement('button');remove.type='button';remove.className='wijha-attachment-remove';remove.setAttribute('aria-label',input.dataset.removeLabel);remove.textContent='×';remove.addEventListener('click',()=>{const transfer=new DataTransfer();[...input.files].forEach((item,i)=>{if(i!==index)transfer.items.add(item)});input.files=transfer.files;render()});
            card.append(thumb,meta,actions,remove);grid.append(card);
        });
    };
    input.addEventListener('change',render);
    input.addEventListener('input',render);
    root.addEventListener('dragover',event=>{event.preventDefault();root.classList.add('is-dragover')});
    root.addEventListener('dragleave',event=>{if(!root.contains(event.relatedTarget))root.classList.remove('is-dragover')});
    root.addEventListener('drop',event=>{event.preventDefault();root.classList.remove('is-dragover');const transfer=new DataTransfer();[...input.files,...(event.dataTransfer?.files||[])].forEach(file=>transfer.items.add(file));input.files=transfer.files;render()});
})();
</script>
</div>

<style>
.dashboard-page:has(.appearance-editor) { overflow:visible }
.appearance-editor { scroll-margin-top:var(--header-height); container-type:inline-size }
.faculty-hero-sample { position:relative; isolation:isolate; overflow:hidden; background:#0b213b; border-radius:.85rem; color:white; container-type:inline-size }
.faculty-hero-sample > img,.faculty-hero-sample::before,.faculty-hero-sample .hero-shade { position:absolute; inset:0; width:100%; height:100%; z-index:-1 }
.faculty-hero-sample > img { width:64%; left:auto; z-index:-2; object-fit:cover; object-position:50% 43% }
.faculty-hero-sample[data-unit="hall"] { --banner:7,59,54 }
.faculty-hero-sample:is([data-unit="club"],[data-unit="association"]) { --banner:51,29,48 }
.faculty-hero-sample::before { content:""; background:linear-gradient(95deg,rgb(var(--banner,11,33,59)) 37%,rgba(var(--banner,11,33,59),.87) 46%,rgba(var(--banner,11,33,59),.14) 79%) }
.faculty-hero-sample .hero-copy { display:flex; flex-direction:column; width:60%; gap:.7em; padding:5cqw; overflow-wrap:anywhere }
.faculty-hero-sample strong { font-size:clamp(1.6rem,4.6cqw,3.6rem); letter-spacing:-.04em; line-height:1.1; text-wrap:balance }
.faculty-hero-sample .faculty-mark { order:-2; align-self:start; height:clamp(2.8rem,5.6cqw,4.5rem); width:auto; max-width:min(60%,12rem); object-fit:contain; object-position:left center }
.faculty-hero-sample .faculty-mark:not([hidden]) ~ strong { --mark-scale:.87 }
.faculty-hero-sample:is([data-unit="club"],[data-unit="association"]) .faculty-mark { height:clamp(4rem,7.5cqw,6.5rem) }
.faculty-hero-sample .club-motto.secondary { font-size:clamp(.95rem,1.5cqw,1.2rem) }
.faculty-hero-sample[data-unit="faculty"] strong {
    --name-scale:clamp(.64,calc(1 - (var(--title-length) - 22) * .013),1);
    font-size:max(1.35rem,calc(clamp(2rem,4.7cqw,3.6rem) * var(--name-scale) * var(--mark-scale,1)));
}
.faculty-hero-sample span { font-size:clamp(1rem,2cqw,1.5rem) }
.faculty-hero-sample span:empty { display:none }
.faculty-control { display:flex; align-items:center; justify-content:space-between; gap:1.5rem; overflow-wrap:anywhere }
.faculty-control + .faculty-control { margin-top:1rem; padding-top:1rem; border-top:1px solid var(--border-soft) }
.faculty-control :is(select,input) { flex:none }
.faculty-control select { width:5rem }
.faculty-control .label-base { margin:0 }
.faculty-control .help-text { max-width:72ch }
.faculty-hero-sample + .help-text { margin-block:.85rem }
@container (max-width: 38rem) {
    .faculty-hero-sample > img { width:100% }
    .faculty-hero-sample::before { background:linear-gradient(30deg,rgba(var(--banner,11,33,59),.98) 2%,rgba(var(--banner,11,33,59),.8) 48%,rgba(var(--banner,11,33,59),.22)) }
    .faculty-hero-sample .hero-copy { width:100%; padding-block:4.5rem 1.5rem }
    .faculty-control { gap:.75rem }
}
.appearance-toolbar,.appearance-actions,.appearance-toolbar [role=tablist] { display:flex; align-items:center; gap:.65rem }
.appearance-toolbar { position:sticky; top:var(--header-height); z-index:15; padding:.75rem 0; justify-content:space-between; background:var(--surface-page); border-bottom:1px solid var(--border-soft) }
.appearance-toolbar [role=tablist] { min-width:0; overflow-x:auto; gap:1.4rem }
.appearance-toolbar [role=tab] { flex:none; min-height:2.85rem; font-weight:550; border-bottom:3px solid transparent; color:var(--text-soft); cursor:pointer }
.appearance-toolbar [role=tab]:focus-visible { outline-offset:-3px }
.appearance-toolbar [aria-selected=true] { color:var(--text-strong); border-color:var(--accent) }
.appearance-actions { flex:none }
.appearance-editor :is(input,textarea,select) { scroll-margin-block:12rem }
.notice-fields,.design-picker { display:grid; gap:1rem; grid-template-columns:2fr 1fr 1fr }
.notice-fields label,.notice-fields input { min-width:0 }
.notice-sample { display:flex; align-items:center; gap:.9rem; padding:1rem; background:color-mix(in srgb,#e7a637 13%,var(--surface)); border-left:3px solid #d69729; overflow-wrap:anywhere }
.notice-sample svg { flex:none }
.design-picker { margin-top:1rem; grid-template-columns:repeat(auto-fit,minmax(min(14rem,100%),1fr)) }
.design-picker label { cursor:pointer; border:1px solid var(--border-soft); border-radius:.8rem; padding:1rem }
.design-picker label:has(:checked) { border-color:var(--accent); box-shadow:inset 0 0 0 1px var(--accent) }
.design-picker input { accent-color:var(--accent); margin-right:.35rem }
.design-picker small { display:block; color:var(--text-soft); margin-top:.3rem }
.design-sketch { display:flex; gap:.6rem; justify-content:center; margin-bottom:.9rem; background:var(--surface-muted); height:6rem; padding:1rem; border-radius:.4rem }
.design-sketch i { width:26%; background:linear-gradient(var(--accent) 58%,transparent 58% 70%,var(--text-soft) 70% 76%,transparent 76% 85%,var(--border-soft) 85% 91%,transparent 91%); opacity:.75 }
.sketch-directory-roster,.sketch-introduction_layout-editorial { flex-direction:column; align-items:center }
.sketch-directory-roster i,.sketch-directory-folio i,.sketch-introduction_layout-editorial i { width:85%; flex:1; border-left:1rem solid var(--accent); background:linear-gradient(transparent 20%,var(--text-soft) 20% 38%,transparent 38% 62%,var(--border-soft) 62% 80%,transparent 80%) }
.sketch-directory-folio { display:grid; grid-template-columns:1fr 1fr; grid-template-rows:1fr 1fr }
.sketch-directory-folio i { border-left-width:1.55rem; min-height:0 }
.sketch-directory-folio:after { content:""; width:85%; background:linear-gradient(90deg,var(--accent) 1.55rem,transparent 1.55rem), linear-gradient(transparent 20%,var(--text-soft) 20% 38%,transparent 38% 62%,var(--border-soft) 62% 80%,transparent 80%); opacity:.75 }
.sketch-introduction_layout-classic i { width:38%; background:repeating-linear-gradient(var(--text-soft) 0 3px, transparent 3px 10px) }
.sketch-introduction_layout-classic i:nth-child(2) { background:var(--accent) }
.design-sketch[class*=introduction] i:last-child { display:none }
.gallery-picker { margin-top:.4rem; gap:.75rem; grid-template-columns:repeat(4,minmax(0,1fr)) }
.gallery-picker .design-sketch { gap:.3rem; align-items:center; color:var(--text-soft) }
.gallery-picker label:has(:checked) .design-sketch { color:var(--accent) }
.gallery-picker i { height:100%; width:27%; border-radius:.2rem; background:currentColor }
.sketch-gallery-slider i:first-child,.sketch-gallery-slider i:last-child { width:7%; height:66%; opacity:.3 }
.sketch-gallery-slider i:nth-child(2) { width:62% }
.sketch-gallery-grid-row i { height:55% }
.sketch-gallery-grid i,.sketch-gallery-masonry i { --split:50%; background:linear-gradient(currentColor calc(var(--split) - 2px), transparent 0 calc(var(--split) + 2px), currentColor 0) }
.sketch-gallery-masonry i:first-child { --split:66% }
.sketch-gallery-masonry i:nth-child(2) { --split:34% }
@container (max-width: 61rem) { .gallery-picker { grid-template-columns:repeat(2,minmax(0,1fr)) } }
@container (max-width: 30rem) { .gallery-picker { grid-template-columns:1fr } }
.sketch-introduction_layout-editorial i:first-child { border:0 }
@container (max-width: 57rem) {
    .appearance-toolbar { flex-direction:column-reverse; align-items:stretch; gap:.25rem; padding-bottom:0 }
    .appearance-actions { justify-content:space-between }
    .appearance-toolbar [role=tablist] { gap:1rem }
    .appearance-toolbar [role=tab] { font-size:.9rem }
    .notice-fields { grid-template-columns:repeat(2,minmax(0,1fr)) }
    .notice-fields label:first-child { grid-column:1/-1 }
}
@container (max-width: 24rem) { .notice-fields { grid-template-columns:1fr } }
@container (max-width: 35rem) {
    .appearance-editor .faculty-order { gap:.75rem; padding-inline:.75rem }
    .faculty-order .order-position { display:none }
    .faculty-order .help-text { margin-top:.2rem }
    .appearance-toolbar [role=tablist] { flex-wrap:wrap; gap:0 1rem }
    .appearance-toolbar [role=tab] { min-height:2.25rem }
    .appearance-editor :is(input,textarea,select) { scroll-margin-top:15rem }
}
</style>

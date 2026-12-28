<style>
.dashboard-page:has(.appearance-editor) { overflow:visible }
.appearance-editor { scroll-margin-top:var(--header-height); container-type:inline-size }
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
    .appearance-toolbar [role=tablist] { flex-wrap:wrap; gap:0 1rem }
    .appearance-toolbar [role=tab] { min-height:2.25rem }
    .appearance-editor :is(input,textarea,select) { scroll-margin-top:15rem }
}
</style>

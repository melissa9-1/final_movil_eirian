<?php
// Include this file at the end of your pages (before </body>) to render the WhatsApp FAB
?>
<style>
/* Minimal FAB styles (keeps consistent appearance even if page lacks estilos.css) */
.wa-fab{position:fixed;right:28px;bottom:28px;width:92px;height:92px;border-radius:50%;display:flex;align-items:center;justify-content:center;z-index:1200;cursor:pointer;transition:transform .18s ease,box-shadow .18s ease,opacity .18s ease}

/* animated outer ring */
.wa-fab::before{content:'';position:absolute;width:92px;height:92px;border-radius:50%;background:linear-gradient(135deg,#88d6c0 0%,#70c8e6 100%);box-shadow:0 18px 48px rgba(112,200,230,.12);animation:wa-pulse 2.8s infinite ease-in-out}

.wa-fab a{display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:50%;background:#fff;box-shadow:0 10px 28px rgba(0,0,0,.08);position:relative}
.wa-fab svg{display:block}
.wa-fab .icon-outer{width:44px;height:44px;border-radius:50%;background:#25D366;display:flex;align-items:center;justify-content:center;animation:wa-icon-breath 2.8s infinite ease-in-out}
.wa-fab .icon-outer svg{width:22px;height:22px}
.wa-fab:hover{transform:translateY(-6px)}
.wa-fab::after{content:'';position:absolute;right:6px;bottom:-6px;width:34px;height:34px;background:rgba(255,255,255,.95);border-radius:50%;box-shadow:0 10px 26px rgba(112,200,230,.08)}

/* tooltip label */
.wa-fab .wa-tooltip{position:absolute;right:calc(100% + 12px);bottom:50%;transform:translateY(6px);background:#25D366;color:#fff;padding:8px 12px;border-radius:20px;font-size:14px;white-space:nowrap;box-shadow:0 6px 18px rgba(0,0,0,.12);opacity:0;visibility:hidden;transition:opacity .18s ease,transform .18s ease;pointer-events:none;z-index:1201}
.wa-fab .wa-tooltip::after{content:'';position:absolute;left:100%;top:50%;transform:translateY(-50%);border:6px solid transparent;border-left-color:#25D366}
.wa-fab:hover .wa-tooltip,.wa-fab:focus-within .wa-tooltip{opacity:1;visibility:visible;transform:translateY(0)}
@media(max-width:480px){.wa-fab .wa-tooltip{display:none}}

@keyframes wa-pulse{
    0%{transform:scale(1);box-shadow:0 18px 48px rgba(112,200,230,.12);opacity:.95}
    50%{transform:scale(1.08);box-shadow:0 28px 72px rgba(112,200,230,.2);opacity:1}
 100%{transform:scale(1);box-shadow:0 18px 48px rgba(112,200,230,.12);opacity:.95}
}

@keyframes wa-icon-breath{
    0%{transform:scale(1)}
 50%{transform:scale(.98)}
100%{transform:scale(1)}
}

@media (max-width:680px){.wa-fab{right:18px;bottom:18px;width:76px;height:76px}.wa-fab::before{width:76px;height:76px}.wa-fab a{width:60px;height:60px}.wa-fab::after{width:28px;height:28px;right:4px;bottom:-5px}}
</style>

<div class="wa-fab" id="waFab" aria-label="WhatsApp">
    <a id="waLink" href="https://wa.me/51928527624?text=Hola%20Florer%C3%ADa%20Eirian" target="_blank" rel="noopener noreferrer">
        <span class="icon-outer" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M17.56 14.53c-.3-.15-1.77-.87-2.04-.97-.28-.1-.48-.15-.69.15-.2.3-.78.97-.95 1.17-.17.2-.34.22-.64.07-.3-.15-1.27-.47-2.42-1.49-.9-.8-1.5-1.78-1.68-2.08-.17-.3-.02-.46.13-.61.13-.13.3-.34.45-.51.15-.17.2-.28.3-.47.1-.2.05-.37-.02-.52-.07-.15-.69-1.66-.95-2.28-.25-.6-.5-.52-.69-.53-.18-.01-.38-.01-.58-.01-.2 0-.52.07-.79.37-.27.3-1.05 1.03-1.05 2.5 0 1.47 1.08 2.9 1.23 3.1.15.2 2.12 3.35 5.14 4.69 3.02 1.34 3.02.9 3.57.84.55-.06 1.78-.72 2.03-1.42.25-.7.25-1.3.17-1.42-.07-.12-.28-.2-.58-.35z" fill="#fff"/>
            </svg>
        </span>
    </a>
    <span class="wa-tooltip" role="tooltip">Chatea con nosotros</span>
</div>

<!-- No inline script: visibility controlled centrally in `script.js` (kept visible) -->

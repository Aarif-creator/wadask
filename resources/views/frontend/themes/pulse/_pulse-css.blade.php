{{-- Pulse stylesheet — verbatim from _reference/pulse.html. --}}
<style>
html{scroll-behavior:smooth;background:#030604}
body{background:#030604;color:#E8F5EC;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}a:not([class]){color:#25D366;text-decoration:underline;text-underline-offset:3px}a:not([class]):hover{color:#53BDEB}
::selection{background:#25D366;color:#04140B}
h1,h2,h3{text-wrap:balance}p{text-wrap:pretty}
.ml{font-family:"JetBrains Mono",monospace;font-weight:600;font-size:11px;letter-spacing:.18em;text-transform:uppercase}
.blink{animation:bl 1.4s ease-in-out infinite}@keyframes bl{50%{opacity:.25}}
.js .rv{opacity:0;transform:translateY(28px);transition:opacity 1s cubic-bezier(.2,.8,.2,1),transform 1s cubic-bezier(.2,.8,.2,1)}.js .rv.in{opacity:1;transform:none}
.js .ph .pc{opacity:0}
.ph.in .pc{animation:phos .9s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--i)*13ms)}
@keyframes phos{0%{opacity:0;filter:blur(8px)}35%{opacity:1;text-shadow:0 0 18px rgba(37,211,102,.95),0 0 3px #25D366}100%{opacity:1;filter:none;text-shadow:none}}
.paper .ph.in .pc{animation-name:phosL}@keyframes phosL{0%{opacity:0;filter:blur(8px)}100%{opacity:1;filter:none}}
.rc{display:inline-flex;align-items:center;gap:10px;font-family:"JetBrains Mono",monospace;font-weight:600;font-size:10.5px;letter-spacing:.16em;text-transform:uppercase;color:rgba(232,245,236,.6)}
.paper .rc{color:rgba(9,17,13,.6)}.on-wa .rc{color:rgba(4,20,11,.7)}
.rc-i{display:inline-flex;width:18px;height:12px;transition:color .5s}.rc-i svg{width:100%;height:100%}
.rc[data-s="3"] .rc-i{color:#53BDEB}.on-wa .rc[data-s="3"] .rc-i{color:#04140B}
.rc-t{opacity:.7}
#hud{position:fixed;left:16px;bottom:16px;z-index:45;display:flex;align-items:center;gap:10px;padding:8px 14px 8px 12px;border-radius:99px;background:rgba(3,6,4,.82);border:1px solid rgba(232,245,236,.14);backdrop-filter:blur(12px);font:600 11px "JetBrains Mono",monospace;letter-spacing:.06em;color:#E8F5EC;opacity:0;transform:translateY(10px);transition:opacity .6s,transform .6s,box-shadow .6s}
#hud.on{opacity:1;transform:none}#hud.done{box-shadow:0 0 0 1px #25D366,0 10px 40px -10px rgba(37,211,102,.6)}
#hud .hud-i{width:18px;height:12px;color:rgba(232,245,236,.45);transition:color .5s}#hud.done .hud-i{color:#53BDEB}#hud .hud-i svg{width:100%;height:100%}
#hud .hud-d{display:flex;gap:4px}#hud .hud-d button{width:7px;height:7px;border-radius:9px;background:rgba(232,245,236,.18);transition:background .4s,transform .3s}
#hud .hud-d button:hover{transform:scale(1.5)}#hud .hud-d button.s1,#hud .hud-d button.s2{background:rgba(232,245,236,.55)}#hud .hud-d button.s3{background:#53BDEB}
#navBar{transition:background .5s,border-color .5s}#navBar.scrolled{background:rgba(3,6,4,.8);backdrop-filter:blur(14px);border-color:rgba(232,245,236,.1)}
.seg{display:inline-flex;padding:4px;border-radius:99px;background:rgba(232,245,236,.07);gap:2px}
.seg button{padding:10px 16px;border-radius:99px;font-size:13px;font-weight:600;color:rgba(232,245,236,.6);transition:.3s;white-space:nowrap}
.seg button.on{background:#25D366;color:#04140B}
.paper .seg{background:rgba(9,17,13,.07)}.paper .seg button{color:rgba(9,17,13,.6)}.paper .seg button.on{background:#09110D;color:#ECEEE7}
.od{display:inline-block;height:1em;overflow:hidden;vertical-align:top;line-height:1}.od-s{display:flex;flex-direction:column;transition:transform .45s cubic-bezier(.2,.8,.2,1)}.od-s i{font-style:normal;height:1em;line-height:1;display:block;text-align:center;font-variant-numeric:tabular-nums}.od-c{display:inline-block;line-height:1;vertical-align:top}
.odo{display:inline-flex;line-height:1}
.chatdots{background-image:radial-gradient(rgba(232,245,236,.06) 1px,transparent 1px);background-size:16px 16px}
.bb{position:relative;max-width:84%;padding:8px 12px 7px;border-radius:16px;font-size:14px;line-height:1.45;animation:bIn .45s cubic-bezier(.2,.8,.2,1) both}
.bb.in{align-self:flex-start;background:rgba(232,245,236,.08);border-bottom-left-radius:5px}
.bb.out{align-self:flex-end;background:rgba(37,211,102,.15);border:1px solid rgba(37,211,102,.32);border-bottom-right-radius:5px}
.bb .lb{display:block;font:700 9.5px/1 "JetBrains Mono",monospace;letter-spacing:.14em;text-transform:uppercase;color:#25D366;margin-bottom:6px}
.bb.agent .lb{color:#53BDEB}
.bb .mt{display:inline-flex;align-items:center;gap:3px;float:right;margin:6px 0 -2px 10px;font-size:10px;color:rgba(232,245,236,.5)}
.bb .tk{display:inline-flex;width:16px;height:11px;color:rgba(232,245,236,.4);transition:color .5s}.bb .tk svg{width:100%;height:100%}.bb.read .tk{color:#53BDEB}
.bb.typing{display:flex;gap:4px;padding:12px 14px}.bb.typing i{width:6px;height:6px;border-radius:9px;background:rgba(232,245,236,.5);animation:ty 1.1s infinite}.bb.typing i:nth-child(2){animation-delay:.15s}.bb.typing i:nth-child(3){animation-delay:.3s}
@keyframes ty{0%,60%,100%{transform:none;opacity:.4}30%{transform:translateY(-4px);opacity:1}}
@keyframes bIn{from{opacity:0;transform:translateY(12px) scale(.96)}to{opacity:1;transform:none}}
.bsys{align-self:center;font:700 10px "JetBrains Mono",monospace;letter-spacing:.12em;text-transform:uppercase;padding:6px 12px;border-radius:99px;background:rgba(37,211,102,.14);color:#25D366;animation:bIn .45s both}
.bcard{padding:6px 6px 8px;max-width:72%}.bcard img{width:100%;height:120px;object-fit:cover;border-radius:11px;display:block}
.bpay{display:block;text-align:center;margin-top:8px;padding:9px;border-radius:10px;background:#25D366;color:#04140B;font-weight:700;font-size:12.5px}
.qr{font-size:13px;font-weight:600;padding:10px 14px;border-radius:99px;border:1px solid rgba(37,211,102,.5);color:#25D366;transition:.25s;animation:bIn .4s both}
.qr:hover{background:#25D366;color:#04140B}
.nd rect{fill:#0E1712;stroke:rgba(232,245,236,.14);stroke-width:1.5;transition:fill .5s,stroke .5s}
.nd .nk{font:700 9.5px "JetBrains Mono",monospace;letter-spacing:.14em;fill:rgba(232,245,236,.45);transition:fill .5s}
.nd .nt{font:600 13px "Instrument Sans",sans-serif;fill:#E8F5EC}
.nd.on rect{fill:rgba(37,211,102,.12);stroke:#25D366}.nd.on .nk{fill:#25D366}
.nd.end.on rect{fill:#25D366}.nd.end.on .nk{fill:#04140B}.nd.end.on .nt{fill:#04140B}
.ed{fill:none;stroke:rgba(232,245,236,.14);stroke-width:2;transition:stroke .4s}
.ed.on{stroke:#25D366;stroke-dasharray:6 8;animation:dsh 1s linear infinite}@keyframes dsh{to{stroke-dashoffset:-14}}
.fdot{fill:#25D366;filter:drop-shadow(0 0 6px #25D366)}
.fq{font-size:13px;font-weight:600;padding:10px 14px;border-radius:99px;border:1px solid rgba(232,245,236,.18);transition:.25s;text-align:left}
.fq:hover{border-color:#25D366;color:#25D366}.fq.used{opacity:.4;pointer-events:none}
input[type=range]{-webkit-appearance:none;appearance:none;width:100%;height:4px;border-radius:9px;background:rgba(236,238,231,.25);outline:none}
input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:22px;height:22px;border-radius:99px;background:#25D366;border:4px solid #09110D;box-shadow:0 0 0 1px #25D366;cursor:pointer}
input[type=range]::-moz-range-thumb{width:16px;height:16px;border-radius:99px;background:#25D366;border:4px solid #09110D;cursor:pointer}
.dotword{font-family:"Bricolage Grotesque",sans-serif;font-weight:800;font-size:clamp(90px,23vw,400px);line-height:.8;letter-spacing:-.06em;background:radial-gradient(circle,#25D366 1.7px,transparent 2px) 0 0/9px 9px;-webkit-background-clip:text;background-clip:text;color:transparent;animation:dw 5s linear infinite;white-space:nowrap}
@keyframes dw{to{background-position:18px 9px}}
#splitBar i{display:block;height:100%;transition:width .9s cubic-bezier(.2,.8,.2,1)}#splitBar i+i{box-shadow:inset 2px 0 0 #0A110D}
.lg-r{display:grid;grid-template-columns:96px 36px 50px minmax(0,1fr) 44px;gap:10px;align-items:center;padding:7px 16px;border-top:1px solid rgba(232,245,236,.06);animation:lgIn .5s cubic-bezier(.2,.8,.2,1)}
@media (max-width:639px){.lg-r{grid-template-columns:36px 50px minmax(0,1fr)}}
.lg-ch{font-weight:700;font-size:10px;text-align:center;padding:3px 0;border-radius:6px}.lg-t{font-weight:700;font-size:10px;letter-spacing:.08em}
@keyframes lgIn{from{opacity:0;transform:translateY(-8px);background:rgba(37,211,102,.1)}}
.cx{display:grid}.cx>*{grid-area:1/1;min-width:0}
.bf{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-content:center}
@media (min-width:768px){.bf{grid-template-columns:repeat(4,minmax(0,1fr))}}@media (min-width:1280px){.bf{grid-template-columns:repeat(6,minmax(0,1fr))}}
@media (max-width:767px){.bf .ac:nth-child(n+6):not(.ac-x){display:none}}
.ac{border-radius:16px;border:1px solid rgba(9,17,13,.1);background:#fff;overflow:hidden;transition:transform .75s cubic-bezier(.65,0,.35,1) calc(var(--i)*35ms),opacity .45s calc(var(--i)*35ms + .2s),box-shadow .3s}
.ac.focus{box-shadow:0 0 0 2px #09110D,0 16px 34px -16px rgba(9,17,13,.5)}
.ac-h{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;font-weight:700;font-size:13px}
.ac-badge{min-width:26px;height:22px;padding:0 7px;border-radius:99px;background:#FF3B30;color:#fff;font:700 12px "Instrument Sans",sans-serif;display:grid;place-items:center;box-shadow:0 0 0 2px #fff;flex-shrink:0}
.ac-badge.bump{animation:bump .5s}@keyframes bump{35%{transform:scale(1.35)}}
.ac-r{display:flex;align-items:center;gap:8px;padding:8px 12px;border-top:1px solid rgba(9,17,13,.06);font-size:12.5px}
.ac-r i{width:22px;height:22px;border-radius:99px;background:#E7E9E3;flex-shrink:0;font:700 8.5px "JetBrains Mono",monospace;display:grid;place-items:center;color:rgba(9,17,13,.6);font-style:normal}
.ac-r span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
.ac-r em{font-style:normal;font:600 10.5px "JetBrains Mono",monospace;color:#C81E1E}
.ac-f{padding:9px 12px;background:#FFF2F1;font:600 9.5px "JetBrains Mono",monospace;letter-spacing:.06em;color:#C81E1E;text-transform:uppercase}
.ac-s{display:grid;gap:12px;padding:14px}.ac-s b{display:block;font:800 24px/1 "Bricolage Grotesque",sans-serif;letter-spacing:-.03em}.ac-s span{display:block;margin-top:4px;font:600 9px "JetBrains Mono",monospace;letter-spacing:.12em;text-transform:uppercase;color:rgba(9,17,13,.5)}
.cx[data-m="1"] .ac{transform:translate(var(--dx),var(--dy)) scale(.12);opacity:0}.cx[data-m="1"] .bf{pointer-events:none}
.af{opacity:0;transform:scale(.97);pointer-events:none;transition:opacity .4s,transform .6s cubic-bezier(.2,.8,.2,1)}
.cx[data-m="1"] .af{opacity:1;transform:none;pointer-events:auto;transition-delay:.45s}
.ui-r{display:grid;grid-template-columns:34px minmax(0,1fr) auto;align-items:center;gap:12px;padding:12px 18px;border-top:1px solid rgba(9,17,13,.07);max-height:90px;overflow:hidden;opacity:0;transform:translateY(14px);transition:opacity .5s,transform .6s cubic-bezier(.2,.8,.2,1),max-height .45s,padding .45s,background .4s}
.cx[data-m="1"] .ui-r{opacity:1;transform:none;transition-delay:calc(.55s + var(--i)*60ms),calc(.55s + var(--i)*60ms),0s,0s,0s}
.cx[data-m="1"] .ui-r.done{opacity:0;max-height:0;padding-top:0;padding-bottom:0;transform:translateX(24px);transition-delay:0s}
.ui-r.new{animation:rowIn .7s cubic-bezier(.2,.8,.2,1)}@keyframes rowIn{from{opacity:0;transform:translateY(14px);background:rgba(37,211,102,.14)}}
.ui-r.hl{background:rgba(37,211,102,.1)}
.ui-ch{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;font:700 10.5px "JetBrains Mono",monospace}
.ui-tag{display:none;font:700 9.5px "JetBrains Mono",monospace;letter-spacing:.08em;text-transform:uppercase;padding:4px 8px;border-radius:99px;background:rgba(9,17,13,.06);color:rgba(9,17,13,.65)}
@media (min-width:640px){.ui-tag{display:inline-block}}
.ui-tag.hot{background:#FFE9E7;color:#C81E1E}.ui-tag.ai{background:rgba(37,211,102,.16);color:#087A42}
.ui-ag{width:26px;height:26px;border-radius:99px;display:grid;place-items:center;color:#fff;font:700 9px "JetBrains Mono",monospace;flex-shrink:0}
.ui-sla{font:700 11px "JetBrains Mono",monospace;color:#087A42;min-width:62px;text-align:right}.ui-sla.warn{color:#B45309}.ui-sla.ok{color:#1D7FB0}
@media (prefers-reduced-motion:reduce){.dotword,.blink,.ed.on{animation:none}}
</style>

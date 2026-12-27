<?php
/**
 * Solenne Hub: the inline scripts and styles for the order, order-status and booking forms.
 * Used by the Solenne_Hub class in solenne-hub.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Solenne_Hub_Assets {

	private static function order_js() {
		return <<<'JS'
(function(){var f=document.querySelector('.sa-order');if(!f)return;var M=window.SA_MENU,lines=document.getElementById('sa_lines'),tot=document.getElementById('sa_total'),zone=document.getElementById('sa_zone'),addr=document.getElementById('sa_addr_wrap'),btn=document.getElementById('sa_submit');
function fmt(n){return 'J$'+n.toLocaleString('en-JM')}
function calc(){var sub=0,h='';[].forEach.call(f.querySelectorAll('.sa-item'),function(it){var k=it.getAttribute('data-k'),i=it.querySelector('input'),q=Math.max(0,Math.min(20,parseInt(i.value,10)||0));i.value=q;it.classList.toggle('is-on',q>0);if(q){var p=q*M.menu[k][2];sub+=p;h+='<li><span>'+q+' × '+M.menu[k][0]+'</span><b>'+fmt(p)+'</b></li>'}});
var fee=M.zones[zone.value][1];if(sub&&fee)h+='<li class="sa-fee"><span>Delivery</span><b>'+fmt(fee)+'</b></li>';lines.innerHTML=h||'<li class="sa-empty">Tap + to add a dish.</li>';tot.textContent=fmt(sub?sub+fee:0);btn.disabled=!sub;
var pick=zone.value==='pickup';addr.style.display=pick?'none':'';addr.querySelector('textarea').required=!pick;tot.classList.remove('sa-pop');void tot.offsetWidth;tot.classList.add('sa-pop')}
f.addEventListener('click',function(e){var b=e.target.closest('.sa-plus,.sa-minus');if(!b)return;var i=b.parentNode.querySelector('input');i.value=(parseInt(i.value,10)||0)+(b.classList.contains('sa-plus')?1:-1);calc()});
f.addEventListener('input',calc);zone.addEventListener('change',calc);calc();
f.addEventListener('submit',function(e){var ok=true;[].forEach.call(f.querySelectorAll('[required]'),function(el){var bad=!el.value.trim();el.classList.toggle('sa-invalid',bad);if(bad)ok=false});if(!ok){e.preventDefault();var x=f.querySelector('.sa-invalid');if(x)x.focus()}else{btn.textContent='Placing order…'}})})();
JS;
	}

	private static function status_js() {
		return <<<'JS'
(function(){var f=document.getElementById('saStatusForm'),i=document.getElementById('saRef'),o=document.getElementById('saStatusOut');if(!f)return;
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function show(r){o.innerHTML='<p>Checking '+esc(r)+'…</p>';fetch(window.SA_AJAX+'?action=sa_status&ref='+encodeURIComponent(r)).then(function(x){return x.json()}).then(function(x){if(!x.success){o.innerHTML='<div class="sa-card"><p>'+esc(x.data.message)+'</p></div>';return}var d=x.data;
if(d.status==='cancelled'){o.innerHTML='<div class="sa-card"><h3>'+esc(d.ref)+'</h3><p>This order was cancelled.</p></div>';return}
var cur=d.steps.indexOf(d.label),h='<div class="sa-card sa-timeline"><h3>'+esc(d.ref)+' <small>'+esc(d.total)+'</small></h3><p class="sa-items">'+d.items.map(esc).join(' · ')+'</p><ol>';
d.steps.forEach(function(s,k){h+='<li class="'+(k<cur?'done':k===cur?'current':'')+'"><span>'+esc(s)+'</span>'+(d.times[s]?'<time>'+esc(d.times[s])+'</time>':'')+'</li>'});o.innerHTML=h+'</ol></div>'}).catch(function(){o.innerHTML='<div class="sa-card"><p>Order status is unavailable right now. Please try again.</p></div>'})}
f.addEventListener('submit',function(e){e.preventDefault();show(i.value.trim().toUpperCase())});var q=new URLSearchParams(location.search).get('ref');if(q){i.value=q;show(q.toUpperCase())}})();
JS;
	}

	private static function booking_js() {
		return <<<'JS'
(function(){var f=document.querySelector('.sa-book');if(!f)return;var d=f.querySelector('[name=date]');
d.addEventListener('change',function(){var t=new Date(d.value+'T12:00:00');var bad=d.value&&t.getDay()===0;d.setCustomValidity(bad?'We are closed on Sundays. Please pick Monday to Saturday.':'');d.classList.toggle('sa-invalid',bad);if(bad)d.reportValidity()});
f.addEventListener('submit',function(e){var ok=true;['service','slot'].forEach(function(n){var g=f.querySelector('[name='+n+']:checked');var box=f.querySelector('[name='+n+']').closest('fieldset');box.classList.toggle('sa-missing',!g);if(!g)ok=false});
[].forEach.call(f.querySelectorAll('input[required]:not([type=radio]),textarea[required]'),function(el){var bad=!el.value.trim()||!el.checkValidity();el.classList.toggle('sa-invalid',bad);if(bad)ok=false});if(!ok){e.preventDefault();var x=f.querySelector('.sa-missing,.sa-invalid');if(x)x.scrollIntoView({behavior:'smooth',block:'center'})}})})();
JS;
	}

	private static function css() {
		return <<<'CSS'
.sa-hp{position:absolute;left:-9999px}.sa-error{background:#FDECEA;color:#B3261E;border-radius:12px;padding:12px 16px}
.sa-card{background:#fff;border-radius:20px;padding:28px;box-shadow:0 14px 40px rgba(48,25,52,.10);border:1px solid rgba(48,25,52,.06)}
.sa-confirm{text-align:center}.sa-tick{width:64px;height:64px;border-radius:50%;background:#F6EFE0;color:#A8862A;font-size:34px;line-height:64px;margin:0 auto 12px}.sa-ref{color:#A8862A;font-size:1.2rem}
.sa-layout{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:28px;align-items:start}
.sa-group{font-size:1.4rem;margin:8px 0 12px;color:#301934}
.sa-item{display:flex;align-items:center;justify-content:space-between;gap:16px;background:#fff;border-radius:18px;padding:16px 18px;margin-bottom:12px;border:1px solid rgba(48,25,52,.08);box-shadow:0 6px 18px rgba(48,25,52,.05);transition:border-color .2s,box-shadow .2s}
.sa-item.is-on{border-color:#D4AF37;box-shadow:0 10px 26px rgba(212,175,55,.22)}
.sa-item-text strong{display:block;font-family:"Playfair Display",serif;font-size:1.1rem;color:#301934}.sa-item-text span{display:block;color:#6B5E6E;font-size:.9rem;margin:2px 0 4px}.sa-item-text em{font-style:normal;font-weight:600;color:#A8862A}
.sa-qty{display:flex;align-items:center;gap:6px;flex:none}
.sa-qty button{width:38px!important;height:38px!important;padding:0!important;border-radius:50%!important;font-size:1.2rem!important;line-height:1!important;box-shadow:none!important;background:#F6EFE0!important;color:#301934!important}
.sa-qty button.sa-plus{background:#D4AF37!important}
.sa-qty input{width:46px!important;text-align:center;padding:.45em .2em!important;-moz-appearance:textfield}.sa-qty input::-webkit-inner-spin-button{-webkit-appearance:none}
.sa-basket{position:sticky;top:96px;background:#301934;color:#fff;border-radius:22px;padding:24px;box-shadow:0 24px 50px rgba(48,25,52,.3)}
.sa-basket h3{color:#D4AF37;margin:0 0 12px}
.sa-basket ul{list-style:none;margin:0 0 16px;padding:0;border-bottom:1px dashed rgba(255,255,255,.2)}
.sa-basket li{display:flex;justify-content:space-between;gap:10px;padding:6px 0 10px;font-size:.95rem}.sa-basket li.sa-empty{opacity:.7}.sa-basket li.sa-fee{opacity:.8}
.sa-basket label{display:flex;flex-direction:column;gap:5px;font-size:.85rem;font-weight:600;margin-bottom:12px;color:rgba(255,255,255,.85)}
.sa-basket input,.sa-basket select,.sa-basket textarea{background:#fff!important;color:#2A1F2D!important}
.sa-total{display:flex;justify-content:space-between;align-items:baseline;margin:8px 0 14px}.sa-total strong{font-family:"Playfair Display",serif;font-size:2rem;color:#D4AF37}
.sa-basket button[type=submit]{width:100%}.sa-basket button[disabled]{opacity:.5;cursor:not-allowed;transform:none!important}
.sa-basket small{display:block;margin-top:10px;opacity:.7}
.sa-pop{animation:sapop .35s ease}@keyframes sapop{40%{transform:scale(1.08)}}
.sa-invalid{border-color:#D93025!important;box-shadow:0 0 0 3px rgba(217,48,37,.15)!important}
.sa-book fieldset{border:0;padding:0;margin:0 0 24px}.sa-book legend{font-family:"Playfair Display",serif;font-size:1.2rem;font-weight:700;color:#301934;margin-bottom:12px}
.sa-book fieldset.sa-missing legend{color:#B3261E}
.sa-choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.sa-price-list{list-style:none;margin:0;padding:0}.sa-price-list li{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px dashed rgba(48,25,52,.15)}.sa-price-list b{color:#A8862A;white-space:nowrap}
.sa-choice,.sa-slot{position:relative;cursor:pointer}.sa-choice input,.sa-slot input{position:absolute;opacity:0}
.sa-choice span{display:block;border:1px solid rgba(48,25,52,.15);border-radius:14px;padding:14px 16px;font-weight:500;transition:all .15s}
.sa-choice input:checked+span,.sa-slot input:checked+span{background:#301934;color:#fff;border-color:#301934}
.sa-choice input:focus-visible+span,.sa-slot input:focus-visible+span{outline:3px solid #D4AF37;outline-offset:2px}
.sa-slots{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 6px}.sa-slot span{display:inline-block;border:1px solid rgba(48,25,52,.15);border-radius:999px;padding:.5em 1.1em;font-weight:500}
.sa-field{display:flex;flex-direction:column;gap:6px;font-weight:600;font-size:.9rem}.sa-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.sa-span{grid-column:1/-1}
.sa-timeline ol{list-style:none;margin:16px 0 0;padding:0}.sa-timeline li{position:relative;padding:0 0 18px 34px;color:#A89BAA}
.sa-timeline li:before{content:"";position:absolute;left:6px;top:4px;width:14px;height:14px;border-radius:50%;background:#E5DCE6}
.sa-timeline li:after{content:"";position:absolute;left:12px;top:20px;width:2px;height:calc(100% - 18px);background:#E5DCE6}.sa-timeline li:last-child:after{display:none}
.sa-timeline li.done,.sa-timeline li.current{color:#301934;font-weight:600}.sa-timeline li.done:before{background:#301934}.sa-timeline li.current:before{background:#D4AF37;box-shadow:0 0 0 5px rgba(212,175,55,.25)}
.sa-timeline time{display:block;font-weight:400;font-size:.85rem;color:#6B5E6E}.sa-timeline small{font-weight:500;color:#A8862A;margin-left:8px}.sa-items{color:#6B5E6E;margin:4px 0 0}
@media(max-width:860px){.sa-layout{grid-template-columns:1fr}.sa-basket{position:static}.sa-choices,.sa-grid{grid-template-columns:1fr}}
CSS;
	}
}

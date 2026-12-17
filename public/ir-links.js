// The link code describes a public placement. It is the same for every visitor.
(() => {
  'use strict';
  if (window.IRLinks) return;
  const sites = ["instytutregresji.pl","instytutdusz.pl","instytutmichaelanewtona.pl","instytutnewtona.pl","maciejregresja.pl","michaelnewton.org","michaelnewton.pl","regresjaduchowa.pl","regresjalbl.pl","regresjamiedzywcieleniami.pl","regresjapoprzednichwcielen.pl","regresjarzeszow.pl","regresjawarszawa.pl"];
  const hub = sites[0], host = location.hostname.replace(/^www\./,'');
  const q = new URLSearchParams(location.search);
  const own = host === hub;
  const en = document.documentElement.lang.toLowerCase().startsWith('en');
  const page = location.pathname.replace(/\/index\.html?$/, '/');
  const cookie = key => decodeURIComponent((document.cookie.split('; ').find(x => x.startsWith(key+'=')) || '').slice(key.length+1));
  const get = key => localStorage.getItem(key);
  function excluded() {
    try {
      if (!sites.includes(host) || location.protocol !== 'https:' || window.top !== window.self ||
          navigator.webdriver || navigator.globalPrivacyControl || [navigator.doNotTrack,window.doNotTrack,navigator.msDoNotTrack].includes('1') ||
          /bot|spider|crawler|headless|lighthouse|pagespeed/i.test(navigator.userAgent) ||
          /^\/(admin|api|backend|portal|demo|preview|test|404|koszyk|login|panel|storage|konto|bookings)([./-]|$)/i.test(page) ||
          document.body?.hasAttribute('data-no-analytics') || JSON.parse(get('ir_nav_user')||'null')?.role === 'admin' ||
          ['ir_test','qa','test_mode','preview','no_stats','gtm_debug','ir_tag_check','analytics_ignore','nocache','LSCWP_CTRL'].some(k=>q.has(k)) ||
          [...q].some(([k,v])=>/analytics|optout|exclude|owner/i.test(k) && /^(off|0|1|no|false|me|owner|exclude)$/i.test(v))) return true;
      return ['mr_ignore_analytics','mr_analytics_opt_out','ir_analytics_optout','rr_owner','rr_analytics_optout',
        'mn_analytics_optout','imn_analytics_exclude','rd_analytics_optout','regresja_ignore_analytics',
        'rmw_analytics_optout','rw_analytics_optout'].some(k=>get(k)==='1'||cookie(k)==='1') ||
        ['IRAnalyticsOptOut','RRAnalyticsOptOut','RWAnalyticsOptOut'].some(k=>window[k]?.isOptedOut?.());
    } catch { return true; }
  }
  const offered = ['regresjaduchowa.pl','regresjamiedzywcieleniami.pl','regresjapoprzednichwcielen.pl',
    'regresjarzeszow.pl','regresjawarszawa.pl','michaelnewton.pl'].includes(host);
  const standalone = offered || (own && en) || (host==='instytutdusz.pl' && en)
    || (['instytutmichaelanewtona.pl','instytutnewtona.pl'].includes(host) && !document.querySelector('script[src*="assets/main.js"]'));
  const key = 'ir_optional_stats_v1';
  function allowed() {
    try {
      if (excluded()) return false;
      if (standalone) {
        if (own && get('ir_cookie_consent')) return get('ir_cookie_consent')==='accepted';
        if (host==='instytutdusz.pl' && cookie('id_analytics_consent')) return cookie('id_analytics_consent')==='granted';
        if (host.startsWith('instytut') && JSON.parse(get('imn_cookie_consent_v1')||'null')?.analytics===false) return false;
        return cookie(key)==='yes';
      }
      switch (host) {
        case 'instytutregresji.pl': return get('ir_cookie_consent')==='accepted';
        case 'instytutdusz.pl': return cookie('id_analytics_consent')==='granted';
        case 'instytutmichaelanewtona.pl':
        case 'instytutnewtona.pl': return JSON.parse(get('imn_cookie_consent_v1')||'null')?.analytics===true &&
            new URLSearchParams(cookie('imn_cookie_consent')).get('analytics')==='1';
        case 'maciejregresja.pl': return get('mr_analytics_consent')==='yes';
        case 'michaelnewton.org': return get('mn_analytics_consent_v1')==='granted';
        case 'regresjalbl.pl': return get('regresja_analytics_consent')==='granted';
        default: return false;
      }
    } catch { return false; }
  }
  let waiting = [];
  window.IRLinks = { allowed, onConsent(fn) { if (allowed()) fn(); else waiting.push(fn); } };
  if (excluded()) return;
  let ref = '';
  try { ref = new URL(document.referrer).hostname.replace(/^www\./,''); } catch {}
  const source = (q.get('utm_source')||ref).toLowerCase().replace(/^www\./,'');
  const satellite = sites.slice(1).includes(source) ? source : '';
  if (own && (!satellite || ['reload','back_forward'].includes(performance.getEntriesByType('navigation')[0]?.type))) return;
  const channel = satellite && satellite!==host ? 'network' : ref===host ? 'internal' :
    q.has('utm_campaign') || q.has('gclid') ? 'campaign' :
    /(^|\.)(google|bing|duckduckgo|yahoo|ecosia)\./.test(ref) ? 'search' :
    /(^|\.)(instagram|facebook|youtube|tiktok|linkedin|pinterest|t|x)\./.test(ref) ? 'social' :
    /(^|\.)(chatgpt|perplexity|claude|copilot|gemini)\./.test(ref) ? 'ai' : ref ? 'other' : 'direct';
  function send(kind,target='',spot='',method='',route='') {
    if (!allowed()) return;
    try {
      const nonce=Array.from(crypto.getRandomValues(new Uint8Array(12)), n=>n.toString(16).padStart(2,'0')).join('');
      const body=JSON.stringify({kind,page,target,spot,method,channel,route,nonce,consent:true});
      const post=()=>fetch('/ir-links.php',{method:'POST',credentials:'omit',mode:'same-origin',referrerPolicy:'no-referrer',
        headers:{'Content-Type':'application/json'},body,keepalive:true});
      post().catch(()=>{ if (allowed() && document.visibilityState==='visible') post().catch(()=>{}); });
    } catch {}
  }
  let viewed=false, activeSince=0, remaining=30000, timer;
  function refresh() {
    clearTimeout(timer);
    if (activeSince) remaining-=Math.max(0,performance.now()-activeSince);
    activeSince=0;
    if (!allowed() || document.visibilityState!=='visible' || document.prerendering) return;
    for (const fn of waiting.splice(0)) { try { fn(); } catch {} }
    if (!viewed) {
      viewed=true;
      if (own) {
        const code = q.get('ir_link') || '';
        send('arrival',satellite,'','',/^[0-9a-f]{8}$/.test(code)?code:'');
      } else send('view');
    }
    if (own || remaining===Infinity) return;
    if (remaining<=0) { remaining=Infinity; send('read30'); return; }
    activeSince=performance.now();
    timer=setTimeout(refresh,remaining+10);
  }
  function routeCode(s) {
    let n=2166136261;
    for(const c of new TextEncoder().encode(s)) n=Math.imul(n^c,16777619);
    return (n>>>0).toString(16).padStart(8,'0');
  }
  function placement(a,url) {
    const content=url.searchParams.get('utm_content')||'';
    const locations={direct:'.maciej-direct',nav:'nav',header:'header',footer:'footer',bar:'.action-bar,.mobile-contact,.sticky-cta',
      contacts:'.contact-list,.contact-row,#umow-sie',hero:'.hero',form:'form',card:'.price-row,.leaf,.card,[data-spec-card]',article:'article,.blog-cta'};
    const label=/^(home_card|home_guide|profile|article_end|home_en|directory|directory_prices|directory_guide|article_guide|home_info|home_local|home_dates)$/.test(content)
      ? content : Object.keys(locations).find(k=>a.closest(locations[k])) || 'body';
    const position=Array.from(document.links).indexOf(a)+1;
    return label+'-'+Math.max(1,Math.min(999,position));
  }
  let lastPointer='';
  document.addEventListener('pointerdown',e=>{lastPointer=e.pointerType;},true);
  function click(e) {
    if (own || !e.isTrusted || e.defaultPrevented || !allowed() || (e.type==='click'?e.button!==0:e.button!==1)) return;
    const a=e.target.closest?.('a[href]');
    if (!a || a.hasAttribute('download')) return;
    let u; try { u=new URL(a.href); } catch { return; }
    const target=u.hostname.replace(/^www\./,'');
    const kind=u.protocol==='tel:'?'phone':u.protocol==='mailto:'?'mail':
      ['wa.me','api.whatsapp.com','whatsapp.com','web.whatsapp.com'].includes(target)||u.protocol==='whatsapp:'?'whatsapp':
      u.protocol==='https:'&&target===hub?'hub':'';
    if (!kind || (kind==='hub' && /^\/(admin|portal|backend|api|bookings|login|preview)/.test(u.pathname))) return;
    const method=e.button===1?'middle':e.detail===0?'keyboard':
      ['mouse','touch','pen'].includes(e.pointerType||lastPointer)?(e.pointerType||lastPointer):'other';
    const spot=placement(a,u);
    if (kind!=='hub') { send(kind,'',spot,method); return; }
    const dest=u.pathname.replace(/\/index\.html?$/,'/');
    const code=routeCode([host,page,spot,dest].join('|'));
    const query=u.searchParams;
    if (!['gclid','wbraid','gbraid','signature','token'].some(k=>query.has(k)) &&
        (!query.has('utm_source') || query.get('utm_source')===host)) {
      for(const [k,v] of Object.entries({utm_source:host,utm_medium:'referral',utm_campaign:'partner',utm_content:spot,ir_link:code}))
        if (!query.has(k)) query.set(k,v);
      const old=a.getAttribute('href');
      a.href=u.href;
      setTimeout(()=>{if(a.href===u.href) a.setAttribute('href',old);},0);
    }
    send('hub',dest,spot,method,code);
  }
  for(const name of ['click','auxclick']) document.addEventListener(name,click,true);
  document.addEventListener('visibilitychange',refresh);
  document.addEventListener('prerenderingchange',refresh);
  window.addEventListener('pageshow',refresh);
  window.addEventListener('storage',refresh);
  document.addEventListener('imn:consent-changed',refresh);
  window.addEventListener('ir:analytics-consent',refresh);
  document.addEventListener('click',()=>setTimeout(refresh,0),true);
  function setup() {
    if (!standalone) { refresh(); return; }
    if (excluded()) return;
    if ((own && get('ir_cookie_consent')) || (host==='instytutdusz.pl' && cookie('id_analytics_consent'))) { refresh(); return; }
    const panel=document.createElement('section'),button=document.createElement('button');
    const title=en?'Optional statistics':'Opcjonalne statystyki';
    panel.setAttribute('aria-label',title);
    panel.style.cssText='position:fixed;z-index:2147483600;bottom:12px;left:50%;transform:translateX(-50%);width:min(540px,94vw);max-height:70vh;overflow:auto;box-sizing:border-box;padding:16px;border:1px solid #d5c7ac;border-radius:16px;color:#192637;background:#fffdf8;box-shadow:0 6px 32px #0003;font:14px/1.45 system-ui;text-align:left';
    const text=document.createElement('div');
    text.textContent=(en?'Allow optional analytics of visits and clicks? ':'Czy zgadzasz się na opcjonalną analitykę odwiedzin i kliknięć? ')+
      (offered?(en?'Local statistics may use browser identifiers. ':'Lokalne statystyki mogą używać identyfikatorów przeglądarki. '):'')+
      (en?'Our shared report counts pages, time, links and contact clicks for 56 days. You can change this choice in the footer.':'Wspólny raport stron zlicza odsłony, czas, przejścia i kliknięcia kontaktu przez 56 dni. Wybór zmienisz w stopce.');
    panel.append(text);
    const controls=document.createElement('div');
    controls.style.cssText='display:flex;flex-wrap:wrap;gap:8px;margin-top:12px';
    for (const value of ['no','yes']) {
      const b=document.createElement('button'); b.type='button';
      b.textContent=value==='yes'?(en?'Allow analytics':'Akceptuję statystyki'):(en?'Essential only':'Tylko niezbędne');
      b.style.cssText='flex:1 1 152px;min-height:44px;background:#1a293c;border:none;color:white;border-radius:9px;font:600 14px system-ui;cursor:pointer;padding:7px';
      b.onclick=()=>{
        const prior=allowed();
        document.cookie=key+'='+value+'; Max-Age=15552000; Path=/; Secure; SameSite=Lax';
        panel.remove();
        if (prior && value==='no') { location.reload(); return; }
        refresh();
      };
      controls.append(b);
    }
    panel.append(controls);
    function show(){ document.body.append(panel); }
    button.textContent=title; button.type='button';button.onclick=show;
    button.style.cssText='display:block;margin:10px auto;padding:10px;min-height:44px;text-decoration:underline;font:14px system-ui;background:transparent;color:inherit;border:none;cursor:pointer';
    (document.querySelector('footer')||document.body).append(button);
    if (!cookie(key) && !(own && get('ir_cookie_consent')) && !(host==='instytutdusz.pl' && cookie('id_analytics_consent'))) show();
    refresh();
  }
  if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',setup,{once:true}); else setup();
})();

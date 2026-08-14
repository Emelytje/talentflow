<?php
?>
<style>
  #hrit-lang-btn {
    margin-left:auto; margin-right:10px;
    display:flex; align-items:center; gap:5px;
    background:none; border:2px solid #234a34; color:#234a34;
    font-family:'DM Sans',sans-serif; font-size:0.78rem; font-weight:700;
    letter-spacing:0.08em; text-transform:uppercase;
    padding:5px 13px; border-radius:20px; cursor:pointer;
    transition:background 0.2s,color 0.2s;
    white-space:nowrap; flex-shrink:0; z-index:1003; line-height:1;
  }
  #hrit-lang-btn:hover { background:#234a34; color:#fff; }
  #hrit-lang-btn .hl-spinner {
    display:none; width:12px; height:12px;
    border:2px solid currentColor; border-top-color:transparent;
    border-radius:50%; animation:hl-spin 0.7s linear infinite;
  }
  #hrit-lang-btn.hl-loading { opacity:0.6; pointer-events:none; }
  #hrit-lang-btn.hl-loading .hl-spinner { display:inline-block; }
  #hrit-lang-btn.hl-loading .hl-label  { visibility:hidden; }
  @keyframes hl-spin { to{transform:rotate(360deg);} }

  #hrit-dark-btn {
    background:none; border:2px solid #234a34; color:#234a34;
    font-size:1rem; width:36px; height:36px; border-radius:50%;
    cursor:pointer; display:flex; align-items:center; justify-content:center;
    margin-right:10px; transition:background 0.2s,color 0.2s;
    flex-shrink:0; z-index:1003;
  }
  #hrit-dark-btn:hover { background:#234a34; color:#fff; }
  body.dark-mode #hrit-dark-btn { border-color:#f87171; color:#f87171; }
  body.dark-mode #hrit-dark-btn:hover { background:#f87171; color:#111827; }
  body.dark-mode #hrit-lang-btn { border-color:#f87171; color:#f87171; }
  body.dark-mode #hrit-lang-btn:hover { background:#f87171; color:#111827; }

  #scroll-top-btn {
    position:fixed; bottom:80px; right:24px;
    width:44px; height:44px; background:#234a34; color:white;
    border:none; border-radius:50%; font-size:1.3rem; cursor:pointer;
    z-index:9998; display:flex; align-items:center; justify-content:center;
    box-shadow:0 4px 14px rgba(165,0,0,0.35);
    opacity:0; transform:translateY(20px);
    transition:opacity 0.3s,transform 0.3s,background 0.2s;
    pointer-events:none;
  }
  #scroll-top-btn.visible { opacity:1; transform:translateY(0); pointer-events:auto; }
  #scroll-top-btn:hover { background:#1c3a29; }
  body.dark-mode #scroll-top-btn { background:#f87171; color:#111827; }

  #hrit-toast {
    position:fixed; bottom:24px; right:24px;
    background:#1b9d60; color:#fff;
    font-family:'DM Sans',sans-serif; font-size:0.88rem;
    padding:11px 20px; border-radius:8px;
    box-shadow:0 4px 18px rgba(0,0,0,0.15); z-index:99999;
    opacity:0; transform:translateY(10px);
    transition:opacity 0.28s,transform 0.28s; pointer-events:none;
  }
  #hrit-toast.hl-show { opacity:1; transform:translateY(0); }
  #hrit-toast.hl-err  { background:#234a34; }

  @media(max-width:768px){
    #hrit-lang-btn { margin-right:58px; font-size:0.7rem; padding:4px 10px; }
    #hrit-dark-btn { display:none; }
    #scroll-top-btn { bottom:70px; right:16px; width:38px; height:38px; }
  }
</style>

<nav class="navbar">
  <a href="home"><span class="inline-flex items-center gap-2"><span style="display:inline-flex;height:34px;width:34px;align-items:center;justify-content:center;border-radius:9px;background:#8b5e3c;color:#fff;font-size:18px;">🍃</span><span style="font-weight:800;font-size:22px;color:#234a34;line-height:1;">Talent<span style="color:#8b5e3c;">Flow</span></span></span></a>
  <div class="hamburger"><div></div><div></div><div></div></div>
  <ul class="menu">
    <li><a href="home">Home</a></li>
    <li class="dropdown" style="position:relative;">
      <a href="over-hrit">Over Ons</a>
      <ul class="submenu">
        <li><a href="over-hrit#missie">Missie &amp; Visie</a></li>
        <li><a href="over-hrit#hrit">Waarom TalentFlow</a></li>
      </ul>
    </li>
    <li class="dropdown" style="position:relative;">
      <a href="bedrijven">Bedrijven</a>
      <ul class="submenu">
        <li><a href="bedrijven#tryandhire">Try and Hire</a></li>
        <li><a href="bedrijven#consultancy">Consultancy</a></li>
        <li><a href="bedrijven#werving">Aanwerving</a></li>
      </ul>
    </li>
    <li><a href="talent">Talent</a></li>
    <li><a href="vacatures">Vacatures</a></li>
    <li><a href="talent#review">Reviews</a></li>
    <li><a href="contact">Contact</a></li>
  </ul>
  <button id="hrit-dark-btn" title="Dark/Light mode" onclick="toggleDark()">&#9790;</button>
  <button id="hrit-lang-btn" title="Translate page">
    <span class="hl-label">EN</span>
    <span class="hl-spinner"></span>
  </button>
</nav>

<button id="scroll-top-btn" title="Naar boven" onclick="window.scrollTo({top:0,behavior:'smooth'})">&#8679;</button>
<div id="hrit-toast"></div>
<script src="scrip.js"></script>

<script>
// ── Dark Mode ── sync html + body
document.addEventListener('DOMContentLoaded', function(){
    // Standaard dark mode, tenzij gebruiker expliciet light heeft gekozen
    var pref = localStorage.getItem('talentflow_dark');
    if(pref === '0'){
        // gebruiker heeft bewust light gekozen — blijf light
        var b=document.getElementById('hrit-dark-btn');
        if(b) b.innerHTML='&#9790;';
    } else {
        // standaard = dark mode
        document.body.classList.add('dark-mode');
        document.documentElement.classList.add('dark-mode');
        var b=document.getElementById('hrit-dark-btn');
        if(b) b.innerHTML='&#9788;';
        if(pref === null) localStorage.setItem('talentflow_dark','1');
    }
});

function toggleDark(){
    var isDark = document.body.classList.toggle('dark-mode');
    document.documentElement.classList.toggle('dark-mode', isDark);
    localStorage.setItem('talentflow_dark', isDark ? '1' : '0');
    document.getElementById('hrit-dark-btn').innerHTML = isDark ? '&#9788;' : '&#9790;';
}


// ── Scroll to Top ──
window.addEventListener('scroll', function(){
    var b = document.getElementById('scroll-top-btn');
    if(!b) return;
    if(window.scrollY > 300) b.classList.add('visible');
    else b.classList.remove('visible');
});

// ── Vertaling ──
(function(){
  var LANG_KEY  = "talentflow_lang";
  var CACHE_PFX = "hritg10_";
  var GT  = "https://translate.googleapis.com/translate_a/single?client=gtx&sl=nl&tl=en&dt=t&q=";
  var SEP = " \u2502\u2502\u2502 ";

  function gtTranslate(text){
    return fetch(GT + encodeURIComponent(text))
      .then(function(r){ return r.json(); })
      .then(function(d){
        var out="";
        if(Array.isArray(d) && Array.isArray(d[0]))
          d[0].forEach(function(p){ if(p&&p[0]) out+=p[0]; });
        return out;
      });
  }

  function setCookie(k,v){
    var d=new Date(); d.setTime(d.getTime()+30*864e5);
    document.cookie=k+"="+v+"; expires="+d.toUTCString()+"; path=/";
  }
  function getCookie(k){
    var m=document.cookie.match(new RegExp("(^| )"+k+"=([^;]+)"));
    return m?m[2]:null;
  }
  function cKey(){ return CACHE_PFX + location.pathname + location.search; }
  function loadCache(){
    try{ var v=localStorage.getItem(cKey()); return v?JSON.parse(v):null; }catch(e){ return null; }
  }
  function saveCache(obj){
    try{ localStorage.setItem(cKey(), JSON.stringify(obj)); }catch(e){}
  }
  function clearOldCache(){
    try{
      Object.keys(localStorage).forEach(function(k){
        if(/^hrit[cg]\d_/.test(k) && k.indexOf(CACHE_PFX)!==0)
          localStorage.removeItem(k);
      });
    }catch(e){}
  }

  var lang = getCookie(LANG_KEY)||"nl";
  var origNodes = null;

  var btn   = document.getElementById("hrit-lang-btn");
  var label = btn.querySelector(".hl-label");
  var toast = document.getElementById("hrit-toast");
  label.textContent = lang==="en" ? "NL" : "EN";
  clearOldCache();

  function showToast(msg,err){
    toast.textContent=msg;
    toast.className="hl-show"+(err?" hl-err":"");
    clearTimeout(toast._t);
    toast._t=setTimeout(function(){ toast.className=""; },3500);
  }
  function setLoading(on){ btn.classList.toggle("hl-loading",on); }

  var SKIP_TAGS = {SCRIPT:1,STYLE:1,NOSCRIPT:1,IFRAME:1,INPUT:1,TEXTAREA:1};
  var SKIP_IDS  = {"hrit-lang-btn":1,"hrit-toast":1,"hrit-dark-btn":1,"scroll-top-btn":1};

  function collectNodes(){
    var list=[];
    var walker=document.createTreeWalker(
      document.body, NodeFilter.SHOW_TEXT,
      { acceptNode: function(n){
          if(!n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
          var el=n.parentElement;
          while(el){
            if(SKIP_TAGS[el.tagName]) return NodeFilter.FILTER_REJECT;
            if(SKIP_IDS[el.id])      return NodeFilter.FILTER_REJECT;
            el=el.parentElement;
          }
          return NodeFilter.FILTER_ACCEPT;
        }
      }
    );
    var n;
    while((n=walker.nextNode())) list.push(n);
    return list;
  }

  function buildBatches(nodes){
    var batches=[[]],lens=[0],bi=0;
    nodes.forEach(function(n){
      var t=n.nodeValue.trim(); if(!t) return;
      var add=t.length+SEP.length;
      if(lens[bi]+add>4500 && batches[bi].length){ bi++; batches[bi]=[]; lens[bi]=0; }
      batches[bi].push(n); lens[bi]+=add;
    });
    return batches.filter(function(b){ return b.length>0; });
  }

  function applyFixes(t){
    t = t.replace(/well after the placement/gi, "well after placement");
    t = t.replace(/after the placement/gi, "after placement");
    t = t.replace(/the placement/gi, "placement");
    t = t.replace(/Try and Hire-formula/gi, "Try and Hire formula");
    t = t.replace(/Try and Hire([a-zA-Z])/g, "Try and Hire $1");
    t = t.replace(/inside and out/gi, "inside out");
    // Exacte GT zin vervangen
    t = t.replace(/Success requires more than just knowledge; you also need the right people by your side/gi,
      "Success requires more than just knowledge; it requires the right people by your side.");
    t = t.replace(/successful professionals not only need knowledge, they also need the right people next to them/gi,
      "Success requires more than just knowledge; it requires the right people by your side.");
    t = t.replace(/; you also need the right people by your side/gi,
      "; it requires the right people by your side.");
    t = t.replace(/you also need the right people by your side/gi,
      "it requires the right people by your side.");
    return t;
  }

  function fixSplitNodes(){
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null);
    var all = []; var n;
    while((n = walker.nextNode())) all.push(n);
    for(var i = 0; i < all.length - 1; i++){
      var cur  = all[i].nodeValue.trim();
      var next = all[i+1].nodeValue.trim();
      // "detailed interview report" node gevolgd door "so that..."
      if(/report$/i.test(cur) && /^so that/i.test(next))
        all[i].nodeValue = all[i].nodeValue.trimEnd() + ",";
      // "recruitment, selection and introduction" node gevolgd door "so that..."
      if(/introduction$/i.test(cur) && /^so that/i.test(next))
        all[i].nodeValue = all[i].nodeValue.trimEnd() + ",";
      // inside and out overal
      all[i].nodeValue = all[i].nodeValue.replace(/inside and out/gi, "inside out");
      // professionals zin per node (exacte GT varianten)
      all[i].nodeValue = all[i].nodeValue
        .replace(/Success requires more than just knowledge; you also need the right people by your side/gi,
          "Success requires more than just knowledge; it requires the right people by your side.")
        .replace(/successful professionals not only need knowledge, they also need the right people next to them/gi,
          "Success requires more than just knowledge; it requires the right people by your side.");

      // "This way we put you in touch..." moet op nieuwe gecentreerde alinea na "...want to grow."
      var val = all[i].nodeValue;
      var splitMatch = val.match(/^(.*want to grow\.)(\s*)(This way we put you in touch.*)$/i);
      if(splitMatch){
        all[i].nodeValue = splitMatch[1];
        var parent = all[i].parentNode;
        var newP = document.createElement("p");
        newP.style.cssText = "text-align:center; margin-top:1rem;";
        newP.textContent = splitMatch[3];
        var ref = all[i].nextSibling;
        parent.insertBefore(newP, ref);
      }
    }
  }


  function translateBatch(nodes){
    var combined=nodes.map(function(n){ return n.nodeValue.trim(); }).join(SEP);
    return gtTranslate(combined).then(function(result){
      var parts=result.split(/\s*\u2502{2,3}\s*/);
      nodes.forEach(function(n,i){
        var orig=n.nodeValue;
        var lead=(orig.match(/^(\s*)/)||["",""])[1];
        var trail=(orig.match(/(\s*)$/)||["",""])[1];
        var t=(parts[i]||"").trim();
        t = applyFixes(t);
        if(t) n.nodeValue=lead+t+trail;
      });
    });
  }


  function doTranslate(nodes,onDone){
    origNodes=nodes.map(function(n){ return {node:n,val:n.nodeValue}; });
    setLoading(true);
    Promise.all(buildBatches(nodes).map(translateBatch))
      .then(function(){
        fixSplitNodes();
        saveCache({v:nodes.map(function(n){ return n.nodeValue; })});
        setLoading(false);
        if(onDone) onDone();
      })
      .catch(function(err){
        if(origNodes) origNodes.forEach(function(o){ o.node.nodeValue=o.val; });
        origNodes=null; setLoading(false);
        showToast("Fout: "+err.message,true);
      });
  }

  function tryApplyCache(nodes){
    var cache=loadCache();
    if(!cache||!cache.v||cache.v.length!==nodes.length) return false;
    origNodes=nodes.map(function(n){ return {node:n,val:n.nodeValue}; });
    nodes.forEach(function(n,i){ if(cache.v[i]) n.nodeValue=applyFixes(cache.v[i]); });
    fixSplitNodes();
    return true;
  }

  document.addEventListener("DOMContentLoaded",function(){
    if(lang!=="en") return;
    var nodes=collectNodes();
    if(!tryApplyCache(nodes)){
      doTranslate(nodes,function(){ showToast("Page translated to English ✓",false); });
    }
  });

  btn.addEventListener("click",function(){
    if(lang==="en"){
      if(origNodes) origNodes.forEach(function(o){ o.node.nodeValue=o.val; });
      origNodes=null; lang="nl"; setCookie(LANG_KEY,"nl");
      label.textContent="EN";
      showToast("Terug naar Nederlands ✓",false);
      return;
    }
    var nodes=collectNodes();
    if(tryApplyCache(nodes)){
      lang="en"; setCookie(LANG_KEY,"en");
      label.textContent="NL";
      showToast("Page translated to English ✓",false);
      return;
    }
    doTranslate(nodes,function(){
      lang="en"; setCookie(LANG_KEY,"en");
      label.textContent="NL";
      showToast("Page translated to English ✓",false);
    });
  });
})();
</script>
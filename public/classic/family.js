/* ============================================================
   FAMILY FUN — shared script for the learning games
   A plain script rather than a module, so the pages still work
   opened straight from the folder with no internet. Everything
   lives on window.FF; each page keeps its own game in a <script>
   of its own after this one.
   ============================================================ */
(function(){
'use strict';

const FF=window.FF={};
const $=FF.$=id=>document.getElementById(id);

FF.reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
FF.finePointer=window.matchMedia('(hover:hover) and (pointer:fine)');
FF.canSpeak=('speechSynthesis' in window)&&('SpeechSynthesisUtterance' in window);

/* A phone in the hand, a tablet, or a computer with a keyboard? */
FF.device=function(){
  const long=Math.max(screen.width,screen.height), short=Math.min(screen.width,screen.height);
  if(FF.finePointer.matches && long>=900) return 'computer';
  return short>=600 ? 'tablet' : 'phone';
};
FF.isPhone=()=>FF.device()==='phone';
/* Phone wording as written; "tablet" or "screen" where that reads better */
FF.forDevice=function(text,computerText){
  const d=FF.device();
  if(d==='computer' && computerText) return computerText;
  return d==='tablet' ? text.replace(/\bphone\b/g,'tablet') : d==='computer' ? text.replace(/\bphone\b/g,'screen') : text;
};

/* ============================================================
   WORDS AND NUMBERS
   ============================================================ */
FF.plural=(n,one,many)=>`${n} ${n===1?one:many}`;
FF.fmt=s=>Math.floor(s/60)+':'+String(s%60).padStart(2,'0');
FF.listNames=a=>a.length<2 ? (a[0]||'') : a.slice(0,-1).join(', ')+' and '+a[a.length-1];
FF.cap=s=>s.charAt(0).toUpperCase()+s.slice(1);
FF.esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
/* Buttons keep their words in a span, so the key hint beside them survives */
FF.setLabel=(btn,text)=>{ (btn.querySelector('.bl')||btn).textContent=text; };
FF.usable=b=>!!b && !b.hidden && !b.disabled && b.offsetParent!==null;
FF.typing=el=>!!el && (el.isContentEditable || el.tagName==='TEXTAREA' || el.tagName==='SELECT' ||
  (el.tagName==='INPUT' && !['radio','checkbox','button','submit','reset'].includes(el.type)));

FF.num=n=>Number(n).toLocaleString('en-CA');
const CAD=new Intl.NumberFormat('en-CA',{style:'currency',currency:'CAD',minimumFractionDigits:0,maximumFractionDigits:0});
const CAD_CENTS=new Intl.NumberFormat('en-CA',{style:'currency',currency:'CAD',minimumFractionDigits:2,maximumFractionDigits:2});
/* Canadian dollars: "$1,250", or "$3.49" with cents */
FF.money=(n,cents)=>(cents ? CAD_CENTS : CAD).format(n);
/* What someone typed into a number box: "1,200", "$45", "3.5" or "2 000". NaN if it isn't a number. */
FF.parseNum=function(s){
  const t=String(s==null?'':s).trim().replace(/[\s,$]/g,'').replace(/^−/,'-');
  return /^-?(\d+\.?\d*|\.\d+)$/.test(t) ? +t : NaN;
};

/* ============================================================
   RANDOMNESS
   Seeded when two devices must deal the same game from a code.
   ============================================================ */
FF.hash=function(s){
  let h=2166136261;
  for(const ch of String(s)){ h^=ch.codePointAt(0); h=Math.imul(h,16777619); }
  return h>>>0;
};
FF.seeded=function(seed){
  let a=(typeof seed==='string' ? FF.hash(seed) : seed)>>>0;
  return ()=>{
    a=a+0x6D2B79F5|0;
    let t=Math.imul(a^a>>>15,1|a);
    t=t+Math.imul(t^t>>>7,61|t)^t;
    return ((t^t>>>14)>>>0)/4294967296;
  };
};
FF.shuffle=function(a,rnd){
  const r=rnd||Math.random;
  for(let i=a.length-1;i>0;i--){ const j=Math.floor(r()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; }
  return a;
};
FF.pick=(a,rnd)=>a[Math.floor((rnd||Math.random)()*a.length)];
FF.randInt=(min,max,rnd)=>min+Math.floor((rnd||Math.random)()*(max-min+1));
/* A deck that deals what hasn't come up yet first, so game nights don't repeat.
   Returns the order and the "seen" list to keep (emptied for this pool once all are used). */
FF.deal=function(pool,seen){
  let fresh=pool.filter(n=>!seen.includes(n));
  if(!fresh.length){ seen=seen.filter(n=>!pool.includes(n)); fresh=pool.slice(); }
  const used=pool.filter(n=>!fresh.includes(n));
  return {order:FF.shuffle(fresh).concat(FF.shuffle(used)),seen};
};

/* ============================================================
   SAVING ON THIS DEVICE
   ============================================================ */
FF.load=function(key){
  try{
    const d=JSON.parse(localStorage.getItem(key)||'{}');
    return d && typeof d==='object' ? d : {};
  }catch(e){ return {}; }
};
FF.save=function(key,data){
  try{ localStorage.setItem(key,JSON.stringify(data)); return true; }catch(e){ return false; }
};
FF.oneOf=(v,list,dflt)=>list.includes(v) ? v : dflt;
FF.int=function(v,min,max,dflt){
  v=Math.round(+v);
  return Number.isFinite(v) && v>=min && v<=max ? v : dflt;
};
FF.names=(a,len,max)=>Array.from({length:len},(_,k)=>String((Array.isArray(a) && a[k])||'').slice(0,max));

/* Keepsakes: save to a file the family keeps, and open it again */
FF.download=function(name,text,type){
  try{
    const url=URL.createObjectURL(new Blob([text],{type:type||'application/json'}));
    const a=document.createElement('a');
    a.href=url; a.download=name; a.rel='noopener';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(()=>URL.revokeObjectURL(url),4000);
    return true;
  }catch(e){ return false; }
};
FF.openFile=function(accept){
  return new Promise(resolve=>{
    const input=document.createElement('input');
    input.type='file'; input.accept=accept||'.json,application/json';
    input.addEventListener('cancel',()=>resolve(null));
    input.addEventListener('change',()=>{
      const f=input.files && input.files[0];
      if(!f){ resolve(null); return; }
      const r=new FileReader();
      r.onload=()=>resolve(String(r.result));
      r.onerror=()=>resolve(null);
      r.readAsText(f);
    });
    input.click();
  });
};
FF.today=()=>{ const d=new Date(); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; };

/* ============================================================
   ANNOUNCEMENTS for screen readers
   ============================================================ */
let announceTimer=null;
function liveRegion(){
  let el=$('announce');
  if(!el){
    el=document.createElement('div');
    el.id='announce'; el.className='sr-only';
    el.setAttribute('role','status'); el.setAttribute('aria-live','polite');
    document.body.appendChild(el);
  }
  return el;
}
FF.announce=function(msg){
  const el=liveRegion();
  clearTimeout(announceTimer);
  el.textContent='';
  announceTimer=setTimeout(()=>{ el.textContent=msg; },60);
};

/* ============================================================
   SOUND
   Made on the spot with Web Audio; no sound files.
   ============================================================ */
FF.soundOn=true;
let actx=null;
FF.audio=function(){
  if(!FF.soundOn) return null;
  try{
    if(!actx){ const AC=window.AudioContext||window.webkitAudioContext; if(!AC) return null; actx=new AC(); }
    if(actx.state==='suspended') actx.resume();
    return actx;
  }catch(e){ return null; }
};
FF.tone=function(freq,dur,o){
  const a=FF.audio(); if(!a) return;
  o=o||{};
  const t=a.currentTime+(o.at||0);
  const osc=a.createOscillator(), vol=a.createGain();
  osc.type=o.type||'sine';
  osc.frequency.setValueAtTime(freq,t);
  if(o.slide) osc.frequency.exponentialRampToValueAtTime(freq*o.slide,t+dur);
  vol.gain.setValueAtTime(.0001,t);
  vol.gain.exponentialRampToValueAtTime(o.gain||.05,t+.012);
  vol.gain.exponentialRampToValueAtTime(.0001,t+dur);
  osc.connect(vol); vol.connect(a.destination);
  osc.start(t); osc.stop(t+dur+.03);
};
const tone=FF.tone;
/* Pages add their own: FF.SFX.splash=()=>... */
FF.SFX={
  go:   ()=>{ tone(523.25,.12,{gain:.05}); tone(783.99,.2,{gain:.05,at:.1}); },
  tap:  ()=>tone(880,.06,{gain:.03}),
  flip: ()=>tone(620,.08,{type:'triangle',gain:.045,slide:1.4}),
  tick: ()=>tone(1200,.05,{type:'square',gain:.02}),
  buzz: ()=>{ tone(196,.45,{type:'square',gain:.05,slide:.8}); tone(147,.55,{type:'square',gain:.045,at:.3,slide:.8}); },
  yes:  ()=>[523.25,659.25,783.99].forEach((f,k)=>tone(f,.22,{gain:.055,at:k*.09})),
  no:   ()=>{ tone(330,.18,{type:'triangle',gain:.05}); tone(262,.26,{type:'triangle',gain:.05,at:.14}); },
  bonus:()=>{ tone(1046.5,.2,{gain:.05}); tone(1318.5,.3,{gain:.045,at:.1}); },
  count:()=>tone(988,.07,{type:'triangle',gain:.05}),
  end:  ()=>[523.25,659.25,783.99,1046.5,1318.5].forEach((f,k)=>tone(f,.32,{gain:.05,at:k*.11}))
};
FF.sfx=function(name){ try{ FF.SFX[name](); }catch(e){} };
FF.vibrate=function(p){ try{ if(navigator.vibrate) navigator.vibrate(p||[250,120,250]); }catch(e){} };

/* ============================================================
   READING ALOUD
   ============================================================ */
let speakId=0, readingBtn=null;
const BOOKS='Samuel|Kings|Chronicles|Corinthians|Thessalonians|Timothy|Peter|John';
/* Pages can add their own: FF.speechFixes.push([/\bCAD\b/g,'Canadian dollars']) */
FF.speechFixes=[];
FF.forSpeech=function(s){
  s=String(s).replace(/[“”"]/g,'')
    .replace(/\bLORD\b/g,'Lord')
    .replace(new RegExp(`\\b1 (${BOOKS})\\b`,'g'),'First $1')
    .replace(new RegExp(`\\b2 (${BOOKS})\\b`,'g'),'Second $1')
    .replace(/\b3 John\b/g,'Third John')
    .replace(/\bPsalms? (\d+):(\d+)/g,'Psalm $1, verse $2')
    .replace(/\b([A-Z][a-z]+) (\d+):(\d+)/g,'$1 chapter $2, verse $3')
    .replace(/(\d)\s*×\s*(?=\d)/g,'$1 times ')
    .replace(/(\d)\s*\+\s*(?=\d)/g,'$1 plus ')
    .replace(/(\d)\s*−\s*(?=\d)/g,'$1 minus ')
    .replace(/(\d)\s*÷\s*(?=\d)/g,'$1 divided by ')
    .replace(/\s=\s/g,' equals ');
  FF.speechFixes.forEach(([re,to])=>{ s=s.replace(re,to); });
  return s;
};
FF.stopSpeech=function(){
  speakId++;
  if(FF.canSpeak){ try{ window.speechSynthesis.cancel(); }catch(e){} }
  if(readingBtn){ FF.setLabel(readingBtn,readingBtn.dataset.label); readingBtn=null; }
};
/* Sentence by sentence, because some voices stop after about 15 seconds. */
FF.say=function(text,opts,onend){
  if(!FF.canSpeak) return false;
  FF.stopSpeech();
  const id=speakId, o=opts||{};
  const spoken=FF.forSpeech(text), parts=spoken.match(/[^.!?]+[.!?]*/g)||[];
  let done=false;
  const finish=()=>{ if(!done && id===speakId){ done=true; if(onend) onend(); } };
  parts.forEach((p,k)=>{
    const u=new SpeechSynthesisUtterance(p.trim());
    u.rate=o.rate||.95; u.pitch=o.pitch||1.05;
    if(o.volume!=null) u.volume=o.volume;
    if(k===parts.length-1) u.onend=u.onerror=finish;
    try{ window.speechSynthesis.speak(u); }catch(e){}
  });
  /* Some voices never say they've finished: a generous backstop so callers always hear back */
  if(onend) setTimeout(finish,2500+spoken.length*95/(o.rate||.95));
  return true;
};
/* A "Read it aloud" button that turns into Stop while it reads */
FF.readAloud=function(btn,text,opts){
  if(readingBtn===btn){ FF.stopSpeech(); return; }
  if(!btn.dataset.label) btn.dataset.label=(btn.querySelector('.bl')||btn).textContent;
  FF.say(text,opts,()=>{ if(readingBtn===btn){ FF.setLabel(btn,btn.dataset.label); readingBtn=null; } });
  readingBtn=btn; FF.setLabel(btn,'Stop');
};
/* Browsers only allow sound and speech after a tap: call this from one */
FF.unlock=function(){
  FF.audio();
  if(FF.canSpeak){ try{ window.speechSynthesis.speak(new SpeechSynthesisUtterance('')); }catch(e){} }
};
FF.ICON_SPEAK='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z" fill="currentColor"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18 6a8.5 8.5 0 0 1 0 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

/* ============================================================
   KEEP THE SCREEN AWAKE while a game is on
   ============================================================ */
let lock=null, wantAwake=false;
FF.keepAwake=async function(){
  wantAwake=true;
  if(lock || !('wakeLock' in navigator)) return;
  try{
    lock=await navigator.wakeLock.request('screen');
    lock.addEventListener('release',()=>{ lock=null; });
  }catch(e){ lock=null; }
};
FF.letSleep=function(){
  wantAwake=false;
  const l=lock; lock=null;
  if(l){ try{ l.release(); }catch(e){} }
};
document.addEventListener('visibilitychange',()=>{
  if(document.visibilityState==='visible' && wantAwake) FF.keepAwake();
});

/* ============================================================
   ONE PRESS AT A TIME
   For a moment after a screen changes, a second click, tap or
   Enter is ignored, so a double press can't skip a screen.
   ============================================================ */
let armAt=0;
FF.arm=ms=>{ armAt=performance.now()+(ms||400); };
FF.armed=()=>performance.now()<armAt;
document.addEventListener('click',e=>{
  if(e.isTrusted && FF.armed() && e.target.closest && e.target.closest('#game .panel button, .scrim button, [data-guard]')){
    e.preventDefault(); e.stopPropagation();
  }
},true);

/* ============================================================
   VIEWS AND STEPS
   ============================================================ */
FF.view=function(id){
  document.querySelectorAll('main.view').forEach(v=>{ v.hidden = v.id!==id; });
  window.scrollTo(0,0);
};
/* Show one <section class="step" id="s-NAME"> in #game and hide the rest */
FF.step=function(name,focusEl){
  $('game').querySelectorAll('.step').forEach(s=>{ s.hidden = s.id!=='s-'+name; });
  window.scrollTo(0,0);
  FF.arm();
  if(focusEl) focusEl.focus({preventScroll:true});
};

/* ============================================================
   DIALOGS
   <div class="scrim" id="..." hidden><div class="sheet" role="dialog">…
   data-locked: Escape and the backdrop don't close it.
   data-back="main": closing returns focus to the screen's main button.
   A button with data-close closes its dialog.
   ============================================================ */
let lastFocus=null;
FF.mainButton=null;   // pages set this: ()=>the button Enter means on this screen
FF.openDialog=function(scrim,focusEl){
  if(!lastFocus || !document.contains(lastFocus)) lastFocus=document.activeElement;
  scrim.hidden=false;
  FF.arm();
  const sc=scrim.querySelector('.scroll');
  if(sc) sc.scrollTop=0;
  (focusEl||scrim.querySelector('button')).focus();
};
FF.closeDialog=function(scrim){
  scrim.hidden=true;
  FF.arm();                                  // the second click of a double click lands on the game
  const main = scrim.dataset.back==='main' && FF.mainButton && !$('game').hidden ? FF.mainButton() : null;
  if(main) main.focus({preventScroll:true});
  else if(lastFocus && document.contains(lastFocus) && lastFocus!==document.body && lastFocus.offsetParent!==null) lastFocus.focus();
  lastFocus=null;
  if(scrim.onclosed) scrim.onclosed();
};
FF.closeAll=function(){
  document.querySelectorAll('.scrim').forEach(s=>{ s.hidden=true; });
  lastFocus=null;
};
FF.openScrim=()=>[...document.querySelectorAll('.scrim')].find(s=>!s.hidden);
document.addEventListener('click',e=>{
  const t=e.target;
  if(t.classList && t.classList.contains('scrim') && !t.hasAttribute('data-locked')){ FF.closeDialog(t); return; }
  const c=t.closest && t.closest('[data-close]');
  if(c){ const s=c.closest('.scrim'); if(s) FF.closeDialog(s); }
});

/* ============================================================
   KEYS ON A COMPUTER
   Enter or Space presses the main button of each screen, and
   letters press the others. A focused button keeps its own Enter.
   FF.keys({map:{step:{enter:'id', y:'id'}}, state:()=>g.state,
            live:()=>g.live, extra:(k,e)=>handled, menu:(k,e)=>handled})
   ============================================================ */
FF.keys=function(o){
  document.addEventListener('keydown',e=>{
    const t=e.target, go=e.key==='Enter' || e.key===' ', scrim=FF.openScrim(), game=$('game');
    const inGame=!!game && !game.hidden;
    /* A held or doubled Enter or Space never skips a screen */
    if(go && !FF.typing(t) && (inGame || scrim) && (e.repeat || FF.armed())){ e.preventDefault(); return; }
    if(scrim){
      if(e.key==='Escape'){
        e.preventDefault();
        if(!scrim.hasAttribute('data-locked')) FF.closeDialog(scrim);
        return;
      }
      if(e.key!=='Tab') return;
      const focusables=[...scrim.querySelectorAll('button,input,select,textarea,a[href]')].filter(el=>!el.disabled && el.offsetParent!==null);
      if(!focusables.length) return;
      const first=focusables[0], last=focusables[focusables.length-1];
      if(e.shiftKey && document.activeElement===first){ e.preventDefault(); last.focus(); }
      else if(!e.shiftKey && document.activeElement===last){ e.preventDefault(); first.focus(); }
      return;
    }
    if(e.defaultPrevented || e.isComposing || e.ctrlKey || e.metaKey || e.altKey || FF.typing(t)) return;
    const k = go ? 'enter' : e.key.length===1 ? e.key.toLowerCase() : e.key;
    if(!inGame){
      if(o.menu && o.menu(k,e)) return;
      if(k==='?' || (k==='h' && !e.shiftKey)){
        const b=$('howto-open');
        if(!b) return;
        e.preventDefault();
        if(e.repeat) return;
        b.focus({preventScroll:true});      // so closing it comes back here
        b.click();
      }
      return;
    }
    if(o.live && !o.live()) return;
    if(o.extra && o.extra(k,e)) return;
    if(e.shiftKey && /^[a-z]$/.test(k)) return;          // Shift+letter is left alone; "+" and "?" still work
    const id=((o.map||{})[o.state()]||{})[k];
    if(!id) return;
    if(go && t && t.closest && t.closest('button,a[href],input,select,label')) return;   // they keep their own Enter and Space
    e.preventDefault();
    if(e.repeat || FF.armed()) return;
    const b=$(id);
    if(FF.usable(b)) b.click();
  });
};
/* After a mouse click or tap on a side button, Enter goes back to
   meaning the main button. A keyboard press keeps focus where it is. */
FF.backToMain=function(e){
  if(!e || !e.detail || !FF.mainButton) return;
  const b=FF.mainButton();
  if(b) b.focus({preventScroll:true});
};

/* ============================================================
   TIMER
   const t=FF.timer($('timer'),{onEnd, onSecond, ticks:10});
   t.start(60); t.pause(); t.resume(); t.stop();
   ============================================================ */
FF.timer=function(el,o){
  o=o||{};
  if(!el.querySelector('svg')){
    el.innerHTML='<svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">'+
      '<circle class="ring-track" cx="60" cy="60" r="52"/><circle class="ring-fill" cx="60" cy="60" r="52" pathLength="1"/></svg>'+
      '<span class="clock" aria-hidden="true"></span>';
  }
  if(!el.classList.contains('timer')) el.classList.add('timer');
  const fill=el.querySelector('.ring-fill'), clock=el.querySelector('.clock');
  let total=1, endAt=0, tick=null, last=-1, pausedLeft=null;
  const low=o.low==null ? 10 : o.low;
  function paint(){
    if(!tick && pausedLeft==null) return;
    const left = pausedLeft!=null ? pausedLeft : Math.max(0,endAt-performance.now());
    const sec=Math.ceil(left/1000);
    clock.textContent=FF.fmt(sec);
    fill.style.strokeDashoffset=(1-left/total).toFixed(4);
    fill.style.opacity = left<=0 ? '0' : '';     // an empty ring can leave a hairline at the top
    el.dataset.low=String(sec<=low);
    if(sec!==last && pausedLeft==null){
      last=sec;
      if(o.ticks && sec>0 && sec<=o.ticks) FF.sfx('tick');
      if(o.announce!==false){
        if(sec===60 && total>90000) FF.announce('1 minute left.');
        if(sec===30 && total>45000) FF.announce('30 seconds left.');
        if(sec===10 && total>15000) FF.announce('10 seconds left.');
      }
      if(o.onSecond) o.onSecond(sec);
    }
    if(left<=0 && tick){
      clearInterval(tick); tick=null;
      if(o.onEnd) o.onEnd();
    }
  }
  document.addEventListener('visibilitychange',paint);     // catch up if the screen was locked
  return {
    start(secs){
      total=Math.max(1,secs*1000); endAt=performance.now()+total; pausedLeft=null; last=-1;
      el.dataset.paused='false';
      clearInterval(tick); tick=setInterval(paint,100); paint();
    },
    stop(){ clearInterval(tick); tick=null; pausedLeft=null; el.dataset.paused='false'; },
    pause(){
      if(!tick) return;
      pausedLeft=Math.max(0,endAt-performance.now());
      clearInterval(tick); tick=null; el.dataset.paused='true';
    },
    resume(){
      if(pausedLeft==null) return;
      endAt=performance.now()+pausedLeft; pausedLeft=null; el.dataset.paused='false';
      tick=setInterval(paint,100); paint();
    },
    /* A full ring showing this many seconds, not running yet */
    show(secs){
      clearInterval(tick); tick=null; pausedLeft=null;
      clock.textContent=FF.fmt(secs); fill.style.strokeDashoffset='0'; fill.style.opacity='';
      el.dataset.low='false'; el.dataset.paused='false';
    },
    running:()=>!!tick,
    paused:()=>pausedLeft!=null,
    left:()=>pausedLeft!=null ? pausedLeft : tick ? Math.max(0,endAt-performance.now()) : 0
  };
};

/* ============================================================
   TEAMS AND SCORES
   A team (or player) is {name, score}. Up to six team colours.
   ============================================================ */
FF.MAX_TEAMS=6;
/* The chips along the top of the game */
FF.chips=function(box,teams,active,unit){
  const n=teams.length, u=unit||['point','points'];
  box.dataset.n=n;
  box.style.setProperty('--n',n);
  box.style.setProperty('--n-small',n>3 ? Math.ceil(n/2) : n);
  box.classList.toggle('many',n>2);
  if(box.children.length!==n){
    box.innerHTML=teams.map((_,k)=>`<div class="team" data-team="${k%6}" role="img"><span class="dot" aria-hidden="true"></span><span class="t-name"></span><span class="t-score"></span></div>`).join('');
  }
  teams.forEach((t,k)=>{
    const chip=box.children[k], now=active===k;
    chip.querySelector('.t-name').textContent=t.name;
    chip.querySelector('.t-score').textContent=FF.num(t.score);
    chip.dataset.active=String(now);
    chip.setAttribute('aria-label',`${t.name}: ${FF.plural(t.score,u[0],u[1])}${now?', playing now':''}`);
  });
};
/* Rows with − and + to fix a score, in the Scores dialog */
FF.scoreRows=function(box,teams,onChange,unit){
  const u=unit||['point','points'];
  box.innerHTML='';
  teams.forEach((t,k)=>{
    const row=document.createElement('div');
    row.className='srow'; row.dataset.team=k%6;
    row.innerHTML='<span class="dot" aria-hidden="true"></span><span class="nm"></span>'+
      `<button class="icon-btn" type="button" data-k="${k}" data-d="-1">−</button>`+
      '<span class="sc"></span>'+
      `<button class="icon-btn" type="button" data-k="${k}" data-d="1">+</button>`;
    row.querySelector('.nm').textContent=t.name;
    row.querySelector('.sc').textContent=FF.num(t.score);
    const [minus,add]=row.querySelectorAll('.icon-btn');
    minus.setAttribute('aria-label',`Take a ${u[0]} from ${t.name}`);
    add.setAttribute('aria-label',`Give a ${u[0]} to ${t.name}`);
    minus.disabled = t.score<=0;
    box.appendChild(row);
  });
  box.onclick=e=>{
    const b=e.target.closest('.icon-btn');
    if(!b || b.disabled) return;
    const k=+b.dataset.k, d=+b.dataset.d;
    teams[k].score=Math.max(0,teams[k].score+d);
    FF.scoreRows(box,teams,onChange,unit);
    if(onChange) onChange(k);
    let again=box.querySelector(`.icon-btn[data-k="${k}"][data-d="${d}"]`);
    if(again.disabled) again=box.querySelector(`.icon-btn[data-k="${k}"][data-d="1"]`);
    again.focus();
    FF.announce(`${teams[k].name}: ${FF.plural(teams[k].score,u[0],u[1])}.`);
  };
};
/* Final standings, best first. Returns who won (more than one on a tie). */
FF.finalRows=function(list,teams,unit){
  const u=unit||['point','points'];
  const rows=teams.map((t,k)=>({k,name:t.name,score:t.score})).sort((x,y)=>y.score-x.score);
  const top=rows.length ? rows[0].score : 0;
  const winners=rows.filter(r=>r.score===top).map(r=>r.k);
  const allTied=winners.length===rows.length && rows.length>1;
  list.innerHTML='';
  rows.forEach(r=>{
    const li=document.createElement('li');
    li.dataset.team=r.k%6;
    if(!allTied && winners.includes(r.k)) li.className='win';
    li.innerHTML='<span class="dot" aria-hidden="true"></span><span class="nm"></span><span class="sc"></span>';
    li.querySelector('.nm').textContent=r.name;
    li.querySelector('.sc').textContent=FF.num(r.score);
    li.setAttribute('aria-label',`${r.name}: ${FF.plural(r.score,u[0],u[1])}`);
    list.appendChild(li);
  });
  return {top,winners,tie:winners.length>1,allTied};
};
/* "Well done, Lions!" or "It's a tie!" */
FF.winTitle=function(teams,res){
  if(res.allTied) return 'It’s a tie!';
  return `Well done, ${FF.listNames(res.winners.map(k=>teams[k].name))}!`;
};

/* The list of names on the setup screen, with + Add and × to remove.
   names: ()=>an array kept at the longest length; count()/setCount(n) say how many show. */
FF.nameList=function(o){
  const box=o.box, add=o.add, max=o.max||FF.MAX_TEAMS, min=o.min||1;
  const field=k=>$(`${box.id}-${k}`);
  const list=()=>typeof o.names==='function' ? o.names() : o.names;
  function paint(){
    const n=o.count();
    box.innerHTML='';
    for(let k=0;k<n;k++){
      const row=document.createElement('div');
      row.className='nrow';
      if(o.teams) row.dataset.team=k%6;
      const id=`${box.id}-${k}`, ph=o.placeholder(k);
      row.innerHTML=(o.teams ? '<span class="dot" aria-hidden="true"></span>' : '')+
        `<label class="sr-only" for="${id}">${FF.esc(ph)} name</label>`+
        `<input class="input" id="${id}" type="text" maxlength="${o.maxLen||16}" placeholder="${FF.esc(ph)}" autocomplete="off" spellcheck="false" enterkeyhint="${k<n-1?'next':'done'}"/>`+
        `<button class="x-btn" type="button" data-k="${k}" aria-label="Remove ${FF.esc(ph)}">&times;</button>`;
      const input=row.querySelector('input');
      input.value=list()[k]||'';
      input.addEventListener('input',()=>{ list()[k]=input.value; if(o.onChange) o.onChange(); });
      row.querySelector('.x-btn').hidden = n<=min;
      box.appendChild(row);
    }
    if(add) add.hidden = n>=max;
  }
  box.addEventListener('click',e=>{
    const b=e.target.closest('.x-btn');
    if(!b) return;
    const k=+b.dataset.k;
    list().splice(k,1); list().push('');
    o.setCount(o.count()-1);
    if(o.onRemove) o.onRemove(k);          // so a page can drop anything else it keeps per row
    paint(); if(o.onChange) o.onChange();
    const f=field(Math.min(k,o.count()-1));
    if(f) f.focus();
  });
  /* Enter (or Next on a tablet keyboard) moves on to the next name, then to Start */
  box.addEventListener('keydown',e=>{
    if(e.key!=='Enter' || e.isComposing || e.keyCode===229 || !e.target.classList.contains('input')) return;
    e.preventDefault();
    const next=field(+e.target.id.slice(box.id.length+1)+1);
    if(next) next.focus();
    else if(o.next) o.next().focus();
  });
  if(add) add.addEventListener('click',()=>{
    o.setCount(Math.min(max,o.count()+1));
    paint(); if(o.onChange) o.onChange();
    field(o.count()-1).focus();
  });
  return {paint};
};
/* The names to play with: blanks become "Team 1", "Team 2"… */
FF.teamsFrom=(names,n,dflt)=>Array.from({length:n},(_,k)=>({name:String(names[k]||'').trim().slice(0,16)||dflt(k),score:0}));

/* ============================================================
   CELEBRATION
   ============================================================ */
FF.celebrate=function(vars){
  if(FF.reduced.matches) return;
  let cv=$('confetti');
  if(!cv){
    cv=document.createElement('canvas');
    cv.id='confetti'; cv.setAttribute('aria-hidden','true');
    document.body.appendChild(cv);
  }
  const ctx=cv.getContext('2d');
  const dpr=Math.min(window.devicePixelRatio||1,2);
  cv.width=innerWidth*dpr; cv.height=innerHeight*dpr;
  ctx.setTransform(dpr,0,0,dpr,0,0);
  const css=getComputedStyle(document.documentElement);
  const colors=(vars||['--t1','--t2']).map(v=>css.getPropertyValue(v).trim()).concat(css.getPropertyValue('--ink-3').trim());
  const bits=Array.from({length:80},()=>({
    x:innerWidth*(.15+Math.random()*.7),
    y:-20-Math.random()*innerHeight*.3,
    w:3+Math.random()*4, h:6+Math.random()*6,
    vy:1.8+Math.random()*2.2, drift:(Math.random()-.5)*.7,
    rot:Math.random()*Math.PI, spin:(Math.random()-.5)*.14,
    color:colors[Math.floor(Math.random()*colors.length)]
  }));
  let frame=0;
  (function paint(){
    ctx.clearRect(0,0,innerWidth,innerHeight);
    const fade=Math.max(0,1-frame/160);
    bits.forEach(b=>{
      ctx.save();
      ctx.globalAlpha=fade;
      ctx.translate(b.x,b.y); ctx.rotate(b.rot);
      ctx.fillStyle=b.color;
      ctx.fillRect(-b.w/2,-b.h/2,b.w,b.h);
      ctx.restore();
      b.y+=b.vy; b.x+=b.drift; b.rot+=b.spin;
    });
    frame++;
    if(frame<160) requestAnimationFrame(paint);
    else ctx.clearRect(0,0,innerWidth,innerHeight);
  })();
};
FF.teamVars=ks=>ks.map(k=>`--t${k%6+1}`);

/* ============================================================
   PRINTING
   FF.print(html) puts the sheets in #print-area, the only thing
   that shows on paper, and opens the print dialog.
   ============================================================ */
FF.print=function(html){
  let area=$('print-area');
  if(!area){
    area=document.createElement('div');
    area.id='print-area';
    document.body.appendChild(area);
  }
  area.innerHTML=html;
  setTimeout(()=>{ try{ window.print(); }catch(e){} },60);
};
FF.printHead=(title,sub)=>`<div class="p-head"><h1>${FF.esc(title)}</h1><div class="p-sub">${FF.esc(sub||'Family Fun')}</div></div>`;

/* ============================================================
   GAME LISTS (the age-group pages)
   Tiles stay pressed while their game opens; 1-9 open a game and
   the arrow keys move between tiles as they sit on screen.
   ============================================================ */
FF.tiles=function(){
  const tiles=[...document.querySelectorAll('.game')];
  let going=false, goingTimer=0;
  document.addEventListener('touchstart',()=>{},{passive:true});   // iOS shows :active only with a listener
  function clearGoing(){
    going=false; clearTimeout(goingTimer);
    tiles.forEach(t=>t.classList.remove('is-going'));
  }
  tiles.forEach((tile,i)=>{
    if(i<9) tile.setAttribute('aria-keyshortcuts',String(i+1));
    tile.addEventListener('click',e=>{
      if(e.defaultPrevented || e.button!==0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
      if(going){ e.preventDefault(); return; }
      going=true;
      tile.classList.add('is-going');
      goingTimer=setTimeout(clearGoing,2500);
    });
  });
  window.addEventListener('pageshow',clearGoing);
  document.documentElement.classList.add('keys-on');
  document.querySelectorAll('.kbd-last').forEach(k=>{ k.textContent=String(Math.min(tiles.length,9)); });
  const centre=el=>{ const r=el.getBoundingClientRect(); return {x:r.left+r.width/2,y:r.top+r.height/2}; };
  const DIRS={ArrowRight:[1,0],ArrowLeft:[-1,0],ArrowDown:[0,1],ArrowUp:[0,-1]};
  document.addEventListener('keydown',e=>{
    if(e.altKey || e.ctrlKey || e.metaKey || e.defaultPrevented) return;
    if(FF.typing(e.target)) return;
    if(/^[1-9]$/.test(e.key)){
      const tile=tiles[Number(e.key)-1];
      if(!tile || e.repeat || going) return;
      e.preventDefault();
      tile.focus({preventScroll:true});
      tile.click();
      return;
    }
    const dir=DIRS[e.key], cur=document.activeElement;
    if(!dir || !tiles.includes(cur)) return;
    const a=centre(cur);
    let best=null, bestScore=Infinity;
    for(const tile of tiles){
      if(tile===cur) continue;
      const b=centre(tile);
      const along=dir[0] ? (b.x-a.x)*dir[0] : (b.y-a.y)*dir[1];
      if(along<1) continue;
      const across=dir[0] ? Math.abs(b.y-a.y) : Math.abs(b.x-a.x);
      const score=along+2*across;
      if(score<bestScore){ bestScore=score; best=tile; }
    }
    if(!best) return;
    e.preventDefault();
    best.focus({preventScroll:true});
    best.scrollIntoView({block:'nearest'});
  });
};
})();

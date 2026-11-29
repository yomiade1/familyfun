/* ============================================================
   FAMILY FUN — tells the family platform that a game is finished,
   so it counts in the League (build plan, Milestone 8).

   It only watches: it never changes how a game plays, looks or
   saves. It sends one small message, and only when all of these
   are true:
   - the page is served by the family platform (under /classic/),
     not opened from a file or from the static site;
   - someone is signed in on this browser (the platform's "ff_in"
     cookie, which says only "1");
   - the game's end screen has just opened.
   Otherwise it does nothing at all, and it never shows an error.
   ============================================================ */
(function(){
'use strict';
try{
  if(!/^https?:$/.test(location.protocol)) return;
  var m=location.pathname.match(/\/classic\/([a-z0-9-]+)\.html$/);
  if(!m || !window.MutationObserver || !window.fetch) return;
  var slug=m[1];

  /* Has the game just finished? Most games open a "final" or "result"
     sheet at the end; The Pilgrim's Path says "Journey complete". */
  var byId=function(id){ return document.getElementById(id); };
  var ended=slug==='pilgrim'
    ? function(){
        var menu=byId('menu'), title=byId('menu-title');
        return !!menu && !!title && !menu.classList.contains('hidden') && title.textContent.trim()==='Journey complete';
      }
    : function(){
        var sheet=byId('final') || byId('result');
        return !!sheet && sheet.classList.contains('scrim') && !sheet.hidden;
      };

  function cookie(name){
    var parts=document.cookie ? document.cookie.split('; ') : [];
    for(var i=0;i<parts.length;i++){
      var eq=parts[i].indexOf('=');
      if(parts[i].slice(0,eq)===name) return decodeURIComponent(parts[i].slice(eq+1));
    }
    return '';
  }

  /* Finished with no connection (Milestone 12): kept in this browser with
     who played and when; the platform's pages send it when the connection
     returns (public/app/outbox.js). */
  function keep(){
    try{
      var who=localStorage.getItem('ff.who'); if(!who) return;
      var list=JSON.parse(localStorage.getItem('ff.outbox')||'[]');
      list.push({game:slug, at:Date.now(), who:who});
      localStorage.setItem('ff.outbox', JSON.stringify(list.slice(-50)));
    }catch(e){}
  }

  function report(){
    var token=cookie('XSRF-TOKEN');
    if(cookie('ff_in')!=='1' || !token) return;
    if(navigator.onLine===false){ keep(); return; }
    fetch('/scores/classic',{
      method:'POST', credentials:'same-origin', keepalive:true,
      headers:{'Content-Type':'application/json','Accept':'application/json','X-XSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest'},
      body:JSON.stringify({game:slug})
    }).catch(keep);
  }

  var was=false;
  function check(){
    var now=false;
    try{ now=ended(); }catch(e){}
    if(now && !was) report();
    was=now;
  }
  function watch(){
    was=ended();
    new MutationObserver(check).observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['hidden','class']});
  }
  if(document.body) watch(); else document.addEventListener('DOMContentLoaded',watch);
}catch(e){}
})();

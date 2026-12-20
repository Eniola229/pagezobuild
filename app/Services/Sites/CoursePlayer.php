<?php

namespace App\Services\Sites;

/**
 * The private video player and e-book reader for courses that are watch/read-only.
 * The files are streamed through the site (see LearnController::stream), so the student never sees
 * a storage link, and there is no download button. Honest limit: nothing on the web can stop a
 * screen recording, so every page carries a faint moving watermark with the student's email.
 */
class CoursePlayer
{
    private static function css(): string
    {
        return <<<'CSS'
<style>
.pzp,.pzr{--pzp-accent:var(--pb-accent,#2563eb);position:relative;background:#000;border-radius:var(--pb-radius,14px);overflow:hidden;color:#fff;font-family:inherit;user-select:none;-webkit-user-select:none}
.pzp video{display:block;width:100%;max-height:78vh;background:#000}
.pzp-wm,.pzr-wm{position:absolute;z-index:4;pointer-events:none;font-size:12px;opacity:.2;color:#fff;text-shadow:0 0 3px #000;transition:all 1.2s ease;white-space:nowrap}
.pzp-big{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;z-index:3;cursor:pointer}
.pzp-big span{width:76px;height:76px;border-radius:50%;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;font-size:30px;transition:transform .15s}
.pzp-big:hover span{transform:scale(1.08);background:var(--pzp-accent)}
.pzp.playing .pzp-big span{opacity:0}
.pzp-bar{position:absolute;left:0;right:0;bottom:0;z-index:5;padding:26px 12px 8px;background:linear-gradient(transparent,rgba(0,0,0,.78));transition:opacity .25s}
.pzp.playing.idle .pzp-bar{opacity:0}
.pzp-seek{position:relative;height:6px;background:rgba(255,255,255,.25);border-radius:3px;cursor:pointer;margin-bottom:8px}
.pzp-seek i{position:absolute;left:0;top:0;bottom:0;border-radius:3px}
.pzp-buf{background:rgba(255,255,255,.28)}.pzp-fill{background:var(--pzp-accent)}
.pzp-seek:hover{height:8px;margin-top:-1px}
.pzp-row{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.pzp-row button,.pzr-tools button,.pzr-tools select{background:transparent;color:#fff;border:0;border-radius:8px;padding:6px 9px;font-size:14px;cursor:pointer;min-height:34px}
.pzp-row button:hover,.pzr-tools button:hover{background:rgba(255,255,255,.16)}
.pzp-time{font-size:13px;opacity:.9;margin:0 6px;font-variant-numeric:tabular-nums}
.pzp-sp{flex:1}
.pzp-vol{width:70px;accent-color:var(--pzp-accent)}
.pzp-spin{position:absolute;left:50%;top:50%;width:38px;height:38px;margin:-19px;border:3px solid rgba(255,255,255,.25);border-top-color:#fff;border-radius:50%;animation:pzs .8s linear infinite;z-index:3;display:none}
.pzp.wait .pzp-spin{display:block}@keyframes pzs{to{transform:rotate(360deg)}}
.pzp-msg{position:absolute;left:12px;top:12px;z-index:6;background:rgba(0,0,0,.6);padding:5px 10px;border-radius:8px;font-size:13px;opacity:0;transition:opacity .2s}
.pzr{background:#e5e7eb;color:#111;display:flex;flex-direction:column;min-height:60vh}
.pzr.t-sepia{background:#e8dcc0}.pzr.t-night{background:#111827}
.pzr-tools{display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:8px 10px;background:#111827;color:#fff;z-index:5}
.pzr-tools input{width:56px;text-align:center;border-radius:6px;border:0;padding:4px;min-height:30px}
.pzr-tools select{background:#1f2937}
.pzr-stage{position:relative;flex:1;overflow:auto;display:flex;justify-content:center;padding:14px;max-height:80vh;-webkit-overflow-scrolling:touch}
.pzr canvas{max-width:none;box-shadow:0 4px 18px rgba(0,0,0,.25);background:#fff;display:block;height:auto}
.pzr.t-sepia canvas{filter:sepia(.45) contrast(.95)}
.pzr.t-night canvas{filter:invert(.92) hue-rotate(180deg)}
.pzr-load{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#374151;font-size:14px}
@media print{.pzp,.pzr{display:none!important}}
</style>
CSS;
    }

    /** Custom video player. $src is the private stream address. */
    public static function video(string $src, string $watermark, string $lessonId, string $mime = 'video/mp4'): string
    {
        $src = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
        $wm = htmlspecialchars($watermark, ENT_QUOTES, 'UTF-8');
        $id = htmlspecialchars($lessonId, ENT_QUOTES, 'UTF-8');
        $mime = htmlspecialchars($mime, ENT_QUOTES, 'UTF-8');

        $html = <<<'HTML'
<div class="pzp" id="pzp" data-lesson="__ID__" tabindex="0" aria-label="Video player">
  <video id="pzp-v" playsinline preload="metadata" controlsList="nodownload noremoteplayback" disablePictureInPicture disableRemotePlayback><source src="__SRC__" type="__MIME__"></video>
  <div class="pzp-wm" id="pzp-wm">__WM__</div>
  <div class="pzp-spin"></div><div class="pzp-msg" id="pzp-msg"></div>
  <div class="pzp-big" id="pzp-big" role="button" aria-label="Play"><span>&#9654;</span></div>
  <div class="pzp-bar" id="pzp-bar">
    <div class="pzp-seek" id="pzp-seek" role="slider" aria-label="Seek" aria-valuemin="0" aria-valuemax="100"><i class="pzp-buf" id="pzp-buf"></i><i class="pzp-fill" id="pzp-fill"></i></div>
    <div class="pzp-row">
      <button type="button" id="pzp-play" aria-label="Play or pause">&#9654;</button>
      <button type="button" id="pzp-back" aria-label="Back 10 seconds">&#8634; 10</button>
      <button type="button" id="pzp-fwd" aria-label="Forward 10 seconds">10 &#8635;</button>
      <span class="pzp-time" id="pzp-time">0:00 / 0:00</span>
      <span class="pzp-sp"></span>
      <button type="button" id="pzp-mute" aria-label="Mute">&#128266;</button>
      <input class="pzp-vol" id="pzp-vol" type="range" min="0" max="1" step="0.05" value="1" aria-label="Volume">
      <button type="button" id="pzp-speed" aria-label="Speed">1x</button>
      <button type="button" id="pzp-fs" aria-label="Full screen">&#9974;</button>
    </div>
  </div>
</div>
<script>
(function(){
  var box=document.getElementById('pzp'),v=document.getElementById('pzp-v'),$=function(i){return document.getElementById(i)};
  var key='pz-pos-'+box.dataset.lesson, speeds=[0.75,1,1.25,1.5,1.75,2], si=1, idleT;
  try{var sp=parseFloat(localStorage.getItem('pz-speed')); if(sp&&speeds.indexOf(sp)>-1){si=speeds.indexOf(sp);}}catch(e){}
  v.playbackRate=speeds[si]; $('pzp-speed').textContent=speeds[si]+'x';
  function fmt(t){if(!isFinite(t))return '0:00';var h=Math.floor(t/3600),m=Math.floor(t%3600/60),s=Math.floor(t%60);return (h?h+':'+String(m).padStart(2,'0'):m)+':'+String(s).padStart(2,'0');}
  function msg(t){var m=$('pzp-msg');m.textContent=t;m.style.opacity=1;clearTimeout(msg.t);msg.t=setTimeout(function(){m.style.opacity=0},900);}
  function toggle(){v.paused?v.play():v.pause();}
  function seekBy(d){v.currentTime=Math.max(0,Math.min(v.duration||0,v.currentTime+d));msg((d>0?'+':'')+d+'s');}
  function ui(){
    var d=v.duration||0;$('pzp-fill').style.width=d?(v.currentTime/d*100)+'%':'0';
    if(v.buffered.length&&d){$('pzp-buf').style.width=(v.buffered.end(v.buffered.length-1)/d*100)+'%';}
    $('pzp-time').textContent=fmt(v.currentTime)+' / '+fmt(d);
  }
  v.addEventListener('timeupdate',function(){ui();try{if(v.currentTime>3){localStorage.setItem(key,String(Math.floor(v.currentTime)));}}catch(e){}});
  v.addEventListener('loadedmetadata',function(){ui();try{var p=parseInt(localStorage.getItem(key)||'0',10);if(p>5&&p<v.duration-8){v.currentTime=p;msg('Resumed at '+fmt(p));}}catch(e){}});
  v.addEventListener('play',function(){box.classList.add('playing');$('pzp-play').innerHTML='&#10074;&#10074;';});
  v.addEventListener('pause',function(){box.classList.remove('playing');$('pzp-play').innerHTML='&#9654;';});
  v.addEventListener('waiting',function(){box.classList.add('wait')});v.addEventListener('playing',function(){box.classList.remove('wait')});v.addEventListener('canplay',function(){box.classList.remove('wait')});
  v.addEventListener('ended',function(){try{localStorage.removeItem(key)}catch(e){}});
  v.addEventListener('error',function(){msg('This video could not be loaded. Refresh and try again.');});
  $('pzp-big').onclick=toggle;$('pzp-play').onclick=toggle;v.onclick=toggle;
  $('pzp-back').onclick=function(){seekBy(-10)};$('pzp-fwd').onclick=function(){seekBy(10)};
  $('pzp-mute').onclick=function(){v.muted=!v.muted;$('pzp-mute').innerHTML=v.muted?'&#128263;':'&#128266;'};
  $('pzp-vol').oninput=function(){v.volume=this.value;v.muted=this.value==0};
  $('pzp-speed').onclick=function(){si=(si+1)%speeds.length;v.playbackRate=speeds[si];this.textContent=speeds[si]+'x';try{localStorage.setItem('pz-speed',String(speeds[si]))}catch(e){}};
  $('pzp-fs').onclick=function(){document.fullscreenElement?document.exitFullscreen():(box.requestFullscreen||box.webkitRequestFullscreen||function(){}).call(box);};
  var seek=$('pzp-seek');function seekTo(e){var r=seek.getBoundingClientRect();v.currentTime=Math.max(0,Math.min(1,(e.clientX-r.left)/r.width))*(v.duration||0);}
  var drag=false;seek.addEventListener('pointerdown',function(e){drag=true;seekTo(e)});window.addEventListener('pointermove',function(e){if(drag)seekTo(e)});window.addEventListener('pointerup',function(){drag=false});
  box.addEventListener('keydown',function(e){var k=e.key;
    if(k===' '||k==='k'){e.preventDefault();toggle();}else if(k==='ArrowLeft'||k==='j'){e.preventDefault();seekBy(-10);}else if(k==='ArrowRight'||k==='l'){e.preventDefault();seekBy(10);}
    else if(k==='m'){$('pzp-mute').click();}else if(k==='f'){$('pzp-fs').click();}});
  function wake(){box.classList.remove('idle');clearTimeout(idleT);idleT=setTimeout(function(){box.classList.add('idle')},2500);}
  box.addEventListener('mousemove',wake);box.addEventListener('touchstart',wake,{passive:true});wake();
  box.addEventListener('contextmenu',function(e){e.preventDefault()});
  var wm=$('pzp-wm');function moveWm(){wm.style.left=(4+Math.random()*58)+'%';wm.style.top=(6+Math.random()*72)+'%';}moveWm();setInterval(moveWm,12000);
})();
</script>
HTML;

        return self::css().strtr($html, ['__SRC__' => $src, '__WM__' => $wm, '__ID__' => $id, '__MIME__' => $mime]);
    }

    /** Page-by-page PDF reader (pdf.js, served from this app so no outside scripts). */
    public static function reader(string $src, string $watermark, string $lessonId, string $assetBase): string
    {
        $src = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
        $wm = htmlspecialchars($watermark, ENT_QUOTES, 'UTF-8');
        $id = htmlspecialchars($lessonId, ENT_QUOTES, 'UTF-8');
        $base = htmlspecialchars(rtrim($assetBase, '/'), ENT_QUOTES, 'UTF-8');

        $html = <<<'HTML'
<div class="pzr" id="pzr" data-lesson="__ID__" data-src="__SRC__" tabindex="0" aria-label="E-book reader">
  <div class="pzr-tools">
    <button type="button" id="pzr-prev" aria-label="Previous page">&#8592;</button>
    <input id="pzr-num" type="number" min="1" value="1" aria-label="Page number"><span id="pzr-of">/ 1</span>
    <button type="button" id="pzr-next" aria-label="Next page">&#8594;</button>
    <span style="flex:1"></span>
    <button type="button" id="pzr-out" aria-label="Zoom out">&minus;</button><button type="button" id="pzr-fit">Fit</button><button type="button" id="pzr-in" aria-label="Zoom in">+</button>
    <select id="pzr-theme" aria-label="Page colour"><option value="">Light</option><option value="t-sepia">Sepia</option><option value="t-night">Night</option></select>
    <button type="button" id="pzr-fs" aria-label="Full screen">&#9974;</button>
  </div>
  <div class="pzr-stage" id="pzr-stage"><div class="pzr-load" id="pzr-load">Opening the book...</div><canvas id="pzr-c" hidden></canvas></div>
  <div class="pzr-wm" id="pzr-wm">__WM__</div>
</div>
<script src="__BASE__/vendor/pdfjs/pdf.min.js"></script>
<script>
(function(){
  var box=document.getElementById('pzr'),$=function(i){return document.getElementById(i)},cv=$('pzr-c'),ctx=cv.getContext('2d');
  var key='pz-page-'+box.dataset.lesson,pdf=null,page=1,total=1,scale=0,fitScale=1,busy=false,queued=null;
  if(!window.pdfjsLib){$('pzr-load').textContent='The reader could not load. Refresh the page.';return;}
  pdfjsLib.GlobalWorkerOptions.workerSrc='__BASE__/vendor/pdfjs/pdf.worker.min.js';
  try{var th=localStorage.getItem('pz-reader-theme')||'';if(th){box.classList.add(th);$('pzr-theme').value=th;}}catch(e){}
  function render(n){
    if(busy){queued=n;return;}busy=true;
    pdf.getPage(n).then(function(p){
      var stageW=$('pzr-stage').clientWidth-28,vp1=p.getViewport({scale:1});fitScale=stageW/vp1.width;
      var s=(scale||fitScale),vp=p.getViewport({scale:s}),dpr=window.devicePixelRatio||1;
      cv.width=Math.floor(vp.width*dpr);cv.height=Math.floor(vp.height*dpr);cv.style.width=Math.floor(vp.width)+'px';cv.style.height=Math.floor(vp.height)+'px';
      return p.render({canvasContext:ctx,viewport:vp,transform:dpr!==1?[dpr,0,0,dpr,0,0]:null}).promise;
    }).then(function(){cv.hidden=false;$('pzr-load').style.display='none';busy=false;$('pzr-stage').scrollTop=0;if(queued){var q=queued;queued=null;render(q);}})
    .catch(function(){busy=false;$('pzr-load').style.display='flex';$('pzr-load').textContent='This page could not be shown. Refresh and try again.';});
  }
  function go(n){n=Math.max(1,Math.min(total,n));page=n;$('pzr-num').value=n;try{localStorage.setItem(key,String(n))}catch(e){}render(n);}
  pdfjsLib.getDocument({url:box.dataset.src,withCredentials:true}).promise.then(function(d){
    pdf=d;total=d.numPages;$('pzr-of').textContent='/ '+total;$('pzr-num').max=total;
    var p=1;try{p=parseInt(localStorage.getItem(key)||'1',10)||1;}catch(e){}go(p);
  }).catch(function(){$('pzr-load').textContent='This book could not be opened. Refresh and try again.';});
  $('pzr-prev').onclick=function(){go(page-1)};$('pzr-next').onclick=function(){go(page+1)};
  $('pzr-num').onchange=function(){go(parseInt(this.value,10)||1)};
  $('pzr-in').onclick=function(){scale=(scale||fitScale)*1.2;render(page)};$('pzr-out').onclick=function(){scale=Math.max(.3,(scale||fitScale)/1.2);render(page)};$('pzr-fit').onclick=function(){scale=0;render(page)};
  $('pzr-theme').onchange=function(){box.classList.remove('t-sepia','t-night');if(this.value)box.classList.add(this.value);try{localStorage.setItem('pz-reader-theme',this.value)}catch(e){}};
  $('pzr-fs').onclick=function(){document.fullscreenElement?document.exitFullscreen():(box.requestFullscreen||box.webkitRequestFullscreen||function(){}).call(box);};
  box.addEventListener('keydown',function(e){if(e.target.tagName==='INPUT')return;if(e.key==='ArrowRight'||e.key==='PageDown'||e.key===' '){e.preventDefault();go(page+1)}else if(e.key==='ArrowLeft'||e.key==='PageUp'){e.preventDefault();go(page-1)}});
  var sx=0;box.addEventListener('touchstart',function(e){sx=e.touches[0].clientX},{passive:true});
  box.addEventListener('touchend',function(e){var dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>70&&scale===0){go(page+(dx<0?1:-1))}},{passive:true});
  var rt;window.addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(function(){if(pdf&&scale===0)render(page)},250)});
  box.addEventListener('contextmenu',function(e){e.preventDefault()});box.addEventListener('dragstart',function(e){e.preventDefault()});
  var wm=$('pzr-wm');function moveWm(){wm.style.left=(4+Math.random()*58)+'%';wm.style.top=(14+Math.random()*70)+'%';}moveWm();setInterval(moveWm,12000);
})();
</script>
HTML;

        return self::css().strtr($html, ['__SRC__' => $src, '__WM__' => $wm, '__ID__' => $id, '__BASE__' => $base]);
    }
}

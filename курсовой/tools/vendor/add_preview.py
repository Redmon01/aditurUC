# -*- coding: utf-8 -*-
# MVP: добавить предпросмотр + выравнивание + панорамирование
with open(r'c:\Users\REDMON\Documents\курсовой\tools\editor_mvp.html', 'r', encoding='utf-8-sig') as f:
    html = f.read()

# Добавить кнопку предпросмотра
html = html.replace(
    '<button id="exportZip"',
    '<button class="g" id="preview" title="Предпросмотр">👁 Просмотр</button><button class="g" id="exportZip"'
)

# Добавить обработчики перед закрытием script
code_to_add = '''
// ==== ПРЕДПРОСМОТР ====
$('#preview').onclick = () => {
    const w = window.open('', 'preview', 'width=1200,height=800');
    if (!w) { alert('❌ Откройте всплывающие окна'); return; }
    
    let html = `<!DOCTYPE html>
<html lang="ru"><head><meta charset="UTF-8"><title>Предпросмотр</title>
<style>*{margin:0;padding:0;box-sizing:border-box}
html,body{width:100%;height:100%}body{display:grid;place-items:center;font:13px system-ui}
.stage{position:relative;width:min(100vw,calc(100dvh*16/9));height:min(100dvh,calc(100vw*9/16));overflow:hidden}
.stage-inner{position:absolute;inset:0;overflow:hidden}
.o{position:absolute;outline:none;border-style:solid;border-width:0}
</style>
</head><body><main class="stage"><div class="stage-inner">`;
    
    const pg = P.pages[P.cur];
    pg.objs.sort((a,b)=>a.z-b.z).forEach(o=>{
        const c=`o ${o.id}`,t=o.type,s=o[mode];
        const st=`left:${s.x}px;top:${s.y}px;width:${s.w}px;height:${s.h}px;`;
        if(t==='text') html+=`<div class="${c}" style="${st}">${o.text}</div>`;
        else if(t==='button') html+=`<button class="${c}" style="${st}">${o.text}</button>`;
        else html+=`<div class="${c}" style="${st}"></div>`;
    });
    
    html += '</div></main></body></html>';
    w.document.open();
    w.document.write(html);
    w.document.close();
};

// ==== ПАНОРАМИРОВАНИЕ (Space+drag) ====
let panning=false;
document.addEventListener('keydown',e=>{
    if(e.code==='Space'&&document.activeElement===document.body){
        e.preventDefault();panning=true;$('#canvas').style.cursor='grab';
    }
});
document.addEventListener('keyup',e=>{if(e.code==='Space'){panning=false;$('#canvas').style.cursor='';}});
$('#canvas').addEventListener('mousedown',e=>{
    if(!panning)return;
    e.preventDefault();
    const c=$('#canvas'),sx=c.scrollLeft,sy=c.scrollTop,px=e.clientX,py=e.clientY;
    c.style.cursor='grabbing';
    function m(e){c.scrollLeft=sx+(px-e.clientX);c.scrollTop=sy+(py-e.clientY);}
    function u(){c.style.cursor=panning?'grab':'';document.removeEventListener('mousemove',m);document.removeEventListener('mouseup',u);}
    document.addEventListener('mousemove',m);
    document.addEventListener('mouseup',u);
});

'''

script_end = html.rfind('</script>')
if script_end > 0:
    html = html[:script_end] + code_to_add + html[script_end:]

with open(r'c:\Users\REDMON\Documents\курсовой\tools\editor_mvp.html', 'w', encoding='utf-8-sig') as f:
    f.write(html)

print('✅ MVP готов!')

// src/render.js - Отрисовка canvas, слоёв, инспектора

export function renderStage(project, scale, container) {
    const stage = container.querySelector('#stage');
    if (!stage) return;
    
    stage.style.width = project.width + 'px';
    stage.style.height = project.height + 'px';
    stage.style.transform = `scale(${scale})`;
    
    // Очистить и отрисовать объекты
    const inner = stage.querySelector('.stage-inner');
    if (!inner) return;
    
    inner.innerHTML = '';
    const sorted = [...project.objs].sort((a, b) => a.z - b.z);
    
    sorted.forEach(obj => {
        const el = createObjectElement(obj);
        inner.appendChild(el);
    });
}

function createObjectElement(obj) {
    const el = document.createElement('div');
    el.className = 'o';
    el.dataset.id = obj.id;
    el.style.cssText = `left:${obj.x}px;top:${obj.y}px;width:${obj.w}px;height:${obj.h}px;z-index:${obj.z};background:${obj.bg};border:${obj.bw}px solid ${obj.bc};border-radius:${obj.br}px;opacity:${obj.op}`;
    
    if (obj.type === 'text' || obj.type === 'button') {
        el.textContent = obj.text || '';
        el.style.color = obj.fc || '#000';
        el.style.fontSize = (obj.fs || 16) + 'px';
        el.style.fontWeight = obj.fw || 400;
        el.style.textAlign = obj.ta || 'left';
        el.style.display = 'flex';
        el.style.alignItems = 'center';
        el.style.justifyContent = obj.ta === 'center' ? 'center' : obj.ta === 'right' ? 'flex-end' : 'flex-start';
        el.style.padding = '0 8px';
        el.style.whiteSpace = obj.ws || 'normal';
    }
    
    if (obj.type === 'image' && obj.src) {
        el.style.backgroundImage = `url(${obj.src})`;
        el.style.backgroundSize = obj.fit || 'cover';
        el.style.backgroundPosition = 'center';
    }
    
    if (obj.type === 'input') {
        const input = document.createElement('input');
        input.type = obj.f?.ftype || 'text';
        input.placeholder = obj.f?.ph || '';
        input.style.cssText = 'width:100%;height:100%;border:0;background:transparent;font:inherit;padding:0 8px';
        el.appendChild(input);
    }
    
    return el;
}

export function renderLayers(project, selectedId, container) {
    const list = container.querySelector('#layerList');
    if (!list) return;
    
    list.innerHTML = '';
    [...project.objs].sort((a, b) => b.z - a.z).forEach(obj => {
        const div = document.createElement('div');
        div.className = 'ly' + (obj.id === selectedId ? ' act' : '');
        div.dataset.id = obj.id;
        div.textContent = `${obj.type} #${obj.id}`;
        list.appendChild(div);
    });
}

export function renderInspector(obj, container) {
    const insp = container.querySelector('#insp');
    if (!insp || !obj) {
        if (insp) insp.innerHTML = '<p style="color:#999;padding:20px">Выберите объект</p>';
        return;
    }
    
    let html = `<h4>Позиция и размер</h4>`;
    html += `<div class="r"><label>X</label><input type="number" id="ix" value="${obj.x}"></div>`;
    html += `<div class="r"><label>Y</label><input type="number" id="iy" value="${obj.y}"></div>`;
    html += `<div class="r"><label>Ширина</label><input type="number" id="iw" value="${obj.w}"></div>`;
    html += `<div class="r"><label>Высота</label><input type="number" id="ih" value="${obj.h}"></div>`;
    html += `<div class="r"><label>Z-index</label><input type="number" id="iz" value="${obj.z}"></div>`;
    
    html += `<h4>Стиль</h4>`;
    html += `<div class="r"><label>Фон</label><input type="color" id="ibg" value="${obj.bg}"></div>`;
    html += `<div class="r"><label>Рамка</label><input type="number" id="ibw" value="${obj.bw}" min="0"></div>`;
    html += `<div class="r"><label>Цвет рамки</label><input type="color" id="ibc" value="${obj.bc}"></div>`;
    html += `<div class="r"><label>Радиус</label><input type="number" id="ibr" value="${obj.br}" min="0"></div>`;
    
    if (obj.type === 'text' || obj.type === 'button') {
        html += `<h4>Текст</h4>`;
        html += `<div class="r"><label>Содержимое</label><input type="text" id="itext" value="${obj.text || ''}"></div>`;
        html += `<div class="r"><label>Размер</label><input type="number" id="ifs" value="${obj.fs}" min="1"></div>`;
        html += `<div class="r"><label>Вес</label><select id="ifw"><option ${obj.fw === 400 ? 'selected' : ''}>400</option><option ${obj.fw === 700 ? 'selected' : ''}>700</option></select></div>`;
        html += `<div class="r"><label>Цвет</label><input type="color" id="ifc" value="${obj.fc}"></div>`;
    }
    
    insp.innerHTML = html;
}

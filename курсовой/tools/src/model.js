// src/model.js - Структура данных проекта
// Содержит модель проекта P, объектов, форм, устройств

export function createProject() {
    return {
        title: 'Untitled',
        slug: 'page',
        width: 1280,
        height: 720,
        objs: [],
        forms: {},
        nextId: 1
    };
}

export function createObject(type, id) {
    const base = {
        id,
        type,
        x: 0,
        y: 0,
        w: 100,
        h: 40,
        z: 0,
        bg: '#ffffff',
        br: 4,
        bw: 1,
        bc: '#dddddd',
        op: 1,
        form: null
    };
    
    if (type === 'text') {
        return { ...base, text: 'Text', fs: 16, fw: 400, fc: '#000000', ta: 'left', ws: 'normal' };
    }
    if (type === 'button') {
        return { ...base, text: 'Button', fs: 14, fw: 700, fc: '#ffffff', bg: '#3b82f6' };
    }
    if (type === 'input') {
        return { ...base, h: 40, f: { ftype: 'text', name: '', req: false, ph: '' } };
    }
    if (type === 'image') {
        return { ...base, w: 200, h: 200, src: '', fit: 'cover' };
    }
    
    return base;
}

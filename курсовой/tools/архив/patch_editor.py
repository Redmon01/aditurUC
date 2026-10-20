# -*- coding: utf-8 -*-
import re

# Читаем editor.html
with open(r'c:\Users\REDMON\Documents\курсовой\tools\editor.html', 'r', encoding='utf-8-sig') as f:
    content = f.read()

# 1. Добавить кнопку ZIP вместо пустого export-buttons
content = content.replace(
    '<div id="export-buttons" style="display:flex;gap:6px;"></div>',
    '<button class="g" id="exportZip" title="Скачать проект ZIP">📦 ZIP</button>'
)

# 2. Добавить JSZip перед закрывающим </body>
jszip_script = '<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>\n'
content = content.replace('</body>', jszip_script + '</body>')

# 3. Найти обработчик $('#saveJ').onclick и добавить после него обработчик exportZip
saveJ_handler = "$('#saveJ').onclick"
if saveJ_handler in content:
    insert_pos = content.find("$('#openJ').onclick")
    if insert_pos > 0:
        zip_export_code = '''
$('#exportZip').onclick = async () => {
    if (typeof JSZip === 'undefined') {
        alert('❌ JSZip не загружен');
        return;
    }
    
    const zip = new JSZip();
    const pg = P.pages[P.cur];
    
    // app.css - единый CSS для всех страниц
    let appCSS = exporters.css(pg);
    zip.file('app.css', appCSS);
    
    // Каждая страница
    P.pages.forEach(p => {
        const phpContent = exporters.php(p);
        zip.file(p.slug + '.php', phpContent);
    });
    
    // Картинки из P.assets
    for (const [path, dataUrl] of Object.entries(P.assets || {})) {
        if (dataUrl.startsWith('data:image/')) {
            const base64 = dataUrl.split(',')[1];
            const binary = atob(base64);
            const arr = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i++) arr[i] = binary.charCodeAt(i);
            zip.file('assets/img/' + path.split('/').pop(), arr);
        }
    }
    
    // Скачать ZIP
    const blob = await zip.generateAsync({ type: 'blob' });
    dl(pg.slug + '-project.zip', blob);
    alert('✅ Проект экспортирован!');
};

'''
        content = content[:insert_pos] + zip_export_code + content[insert_pos:]

# Записать
with open(r'c:\Users\REDMON\Documents\курсовой\tools\editor_mvp.html', 'w', encoding='utf-8-sig') as f:
    f.write(content)

print('✅ editor_mvp.html создан')


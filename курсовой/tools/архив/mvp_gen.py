# -*- coding: utf-8 -*-
"""MVP-патч для editor.html"""
with open(r'c:\Users\REDMON\Documents\курсовой\tools\editor.html', 'r', encoding='utf-8-sig') as f:
    content = f.read()

# 1. Кнопки
content = content.replace(
    '<div id="export-buttons" style="display:flex;gap:6px;"></div>',
    '<button class="g" id="exportZip">📦 ZIP</button><button class="g" id="preview">👁 Просмотр</button>'
)

# 2. JSZip
content = content.replace('</body>', '<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>\n</body>')

# 3. Мобильная вёрстка (F-04)
content = content.replace(
    ".stage-inner{width:${mW}px;height:${mH}px}",
    ".stage-inner{width:100%;height:100%}"
)

with open(r'c:\Users\REDMON\Documents\курсовой\tools\mvp_part1.py', 'w', encoding='utf-8') as f:
    f.write(f"content = '''{content}'''")

print('Part 1 done')

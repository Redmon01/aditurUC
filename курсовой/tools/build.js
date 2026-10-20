#!/usr/bin/env node
// Сборщик editor.html: объединяет модули в один файл без внешних зависимостей
const fs = require('fs');
const path = require('path');

const SRC = path.join(__dirname, 'src');
const VENDOR = path.join(__dirname, 'vendor');
const DIST = path.join(__dirname, 'dist');
const OUT = path.join(DIST, 'editor.html');

// Читаем исходный editor.html как основу
const base = fs.readFileSync(path.join(__dirname, 'editor.html'), 'utf8');

// Пока просто копируем, модули добавим в T-02
fs.writeFileSync(OUT, base, 'utf8');

console.log('✓ Собран dist/editor.html');


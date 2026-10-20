// src/store.js - Сохранение/загрузка в localStorage

const STORAGE_KEY = 'pageConstructorProject';

export function save(project) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(project));
        return true;
    } catch (e) {
        console.error('Failed to save:', e);
        return false;
    }
}

export function load() {
    try {
        const data = localStorage.getItem(STORAGE_KEY);
        if (!data) return null;
        return JSON.parse(data);
    } catch (e) {
        console.error('Failed to load:', e);
        return null;
    }
}

export function clear() {
    localStorage.removeItem(STORAGE_KEY);
}

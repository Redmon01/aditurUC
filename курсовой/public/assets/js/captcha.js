(function () {
    const form       = document.querySelector('form.frm');
    const overlay    = document.getElementById('captchaOverlay');
    const grid       = document.getElementById('captchaGrid');
    const statusEl   = document.getElementById('captchaStatus');
    const btnConfirm = document.getElementById('captchaConfirm');
    const btnRefresh = document.getElementById('captchaRefresh');
    const btnCancel  = document.getElementById('captchaCancel');
    if (!form || !overlay) return;

    let passed   = false;  // капча пройдена на этой странице
    let pieces   = [];     // текущий порядок слотов: {url, pos}
    let selected = -1;

    // Перехватываем «Войти»: поля заполнены (required), но капча не пройдена
    form.addEventListener('submit', function (e) {
        if (passed) return;          // разрешаем обычную отправку
        e.preventDefault();
        openCaptcha();
    });

    function openCaptcha() {
        overlay.hidden = false;
        setStatus('Загрузка головоломки…');
        loadCaptcha();
    }

    async function loadCaptcha() {
        try {
            const res  = await fetch('captcha/get.php');
            const data = await res.json();
            if (!data.ok) { setStatus('Ошибка: ' + (data.error || 'не удалось загрузить капчу')); return; }
            pieces   = data.pieces;
            selected = -1;
            btnConfirm.disabled = true;
            grid.classList.remove('solved');
            render();
            setStatus('Нажмите на два фрагмента, чтобы поменять их местами');
        } catch (err) {
            setStatus('Ошибка сети, попробуйте ещё раз');
        }
    }

    function render() {
        grid.innerHTML = '';
        const cols = Math.round(Math.sqrt(pieces.length)); // 2 для 4 частей, 3 для 9
        grid.style.gridTemplateColumns = 'repeat(' + cols + ', 1fr)';
        pieces.forEach(function (p, i) {
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.className = 'captcha-cell';
            cell.style.backgroundImage = 'url("' + p.url + '")';
            cell.setAttribute('aria-label', 'Фрагмент ' + (p.pos + 1));
            cell.addEventListener('click', function () { onCellClick(i); });
            grid.appendChild(cell);
        });
    }

    function onCellClick(i) {
        if (selected === -1) { selected = i; mark(); return; }
        if (selected === i)  { selected = -1; mark(); return; }
        const t = pieces[selected];
        pieces[selected] = pieces[i];
        pieces[i] = t;
        selected = -1;
        render();
        checkSolved();
    }

    function mark() {
        Array.prototype.forEach.call(grid.children, function (el, i) {
            el.classList.toggle('selected', i === selected);
        });
    }

    function checkSolved() {
        const ok = pieces.every(function (p, i) { return p.pos === i; });
        grid.classList.toggle('solved', ok);
        btnConfirm.disabled = !ok;
        if (ok) setStatus('Картинка собрана! Нажмите «Подтвердить»');
    }

    btnConfirm.addEventListener('click', async function () {
        setStatus('Проверка…');
        try {
            const res  = await fetch('captcha/check.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    order: pieces.map(function (p) { return p.pos; }),
                    login: (document.getElementById('login') || {}).value || ''
                })
            });
            const data = await res.json();
            if (data.ok) {
                passed = true;
                overlay.hidden = true;
                form.submit();          // нативная отправка, мимо нашего перехвата
            } else if (data.blocked) {
                // Три неудачи подряд: учётная запись заблокирована — отправляем форму, сервер покажет сообщение
                passed = true;
                overlay.hidden = true;
                form.submit();
            } else {
                setStatus('Неверно! ' + (data.error || '') + ' Пробуем новый набор…');
                await loadCaptcha();
            }
        } catch (err) {
            setStatus('Ошибка сети, попробуйте ещё раз');
        }
    });

    btnRefresh.addEventListener('click', loadCaptcha);
    btnCancel.addEventListener('click', function () { overlay.hidden = true; });

    function setStatus(t) { statusEl.textContent = t; }
})();
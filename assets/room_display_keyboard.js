(function () {
    'use strict';

    const layouts = {
        text: [
            ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'ß', '´'],
            ['q', 'w', 'e', 'r', 't', 'z', 'u', 'i', 'o', 'p', 'ü', '+'],
            ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'ö', 'ä', '#'],
            ['shift', 'y', 'x', 'c', 'v', 'b', 'n', 'm', ',', '.', '-', 'backspace'],
            ['space']
        ],
        email: [
            ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'],
            ['q', 'w', 'e', 'r', 't', 'z', 'u', 'i', 'o', 'p'],
            ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l'],
            ['y', 'x', 'c', 'v', 'b', 'n', 'm'],
            ['@', '.', '-', '_', 'backspace'],
            ['space']
        ],
        phone: [
            ['1', '2', '3'],
            ['4', '5', '6'],
            ['7', '8', '9'],
            ['+', '0', 'backspace']
        ]
    };

    let activeInput = null;
    let cursorPos = 0;
    let capsLock = true;
    let keyboardEl = null;
    let lastKeyAt = 0;

    function createKeyboard() {
        keyboardEl = document.createElement('div');
        keyboardEl.className = 'mrd-vk';
        keyboardEl.hidden = true;
        keyboardEl.innerHTML =
            '<div class="mrd-vk-toolbar">'
            + '<button type="button" class="mrd-vk-done">Fertig</button>'
            + '</div>'
            + '<div class="mrd-vk-inner" role="group" aria-label="Virtuelle Tastatur"></div>';
        document.body.appendChild(keyboardEl);

        keyboardEl.addEventListener('pointerdown', function (ev) {
            const keyBtn = ev.target.closest('.mrd-vk-key');
            if (keyBtn) {
                ev.preventDefault();
                ev.stopPropagation();
                handleKey(keyBtn.dataset.key);
                return;
            }
            if (!ev.target.closest('.mrd-vk-done')) {
                ev.preventDefault();
            }
        });

        keyboardEl.querySelector('.mrd-vk-done').addEventListener('click', function (ev) {
            ev.preventDefault();
            hide();
        });
    }

    function syncVkLayout() {
        const body = document.body;
        if (!keyboardEl || keyboardEl.hidden) {
            body.classList.remove('mrd-vk-open');
            body.style.removeProperty('--mrd-vk-height');
            return;
        }

        const height = Math.ceil(keyboardEl.getBoundingClientRect().height);
        body.classList.add('mrd-vk-open');
        body.style.setProperty('--mrd-vk-height', height + 'px');

        if (activeInput) {
            window.setTimeout(function () {
                activeInput.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }, 80);
        }
    }

    function currentLayout() {
        if (!activeInput) {
            return 'text';
        }

        return activeInput.dataset.vk || 'text';
    }

    function isLetterKey(key) {
        return key.length === 1 && /[a-zäöüß]/i.test(key);
    }

    function labelForKey(key) {
        if (key === 'backspace') {
            return '⌫';
        }
        if (key === 'space') {
            return 'Leerzeichen';
        }
        if (key === 'shift') {
            if (currentLayout() === 'text') {
                return capsLock ? 'ABC' : 'abc';
            }

            return capsLock ? '⇧' : '⇧';
        }
        if (isLetterKey(key)) {
            const layout = currentLayout();
            if (layout === 'text' && capsLock) {
                return key.toUpperCase();
            }
            if (layout === 'email') {
                return key.toLowerCase();
            }
        }

        return key;
    }

    function render() {
        if (!keyboardEl) {
            createKeyboard();
        }

        const layoutName = currentLayout();
        const inner = keyboardEl.querySelector('.mrd-vk-inner');
        inner.innerHTML = '';
        const rows = layouts[layoutName] || layouts.text;

        rows.forEach(function (row) {
            const rowEl = document.createElement('div');
            rowEl.className = 'mrd-vk-row';
            row.forEach(function (key) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'mrd-vk-key';
                if (key === 'space') {
                    btn.classList.add('mrd-vk-key-space');
                }
                if (key === 'backspace' || key === 'shift') {
                    btn.classList.add('mrd-vk-key-wide');
                }
                if (key === 'shift' && capsLock && layoutName === 'text') {
                    btn.classList.add('mrd-vk-key-active');
                }
                btn.dataset.key = key;
                btn.textContent = labelForKey(key);
                rowEl.appendChild(btn);
            });
            inner.appendChild(rowEl);
        });

        keyboardEl.hidden = false;
        syncVkLayout();
    }

    function hide() {
        if (keyboardEl) {
            keyboardEl.hidden = true;
        }
        if (activeInput) {
            activeInput.classList.remove('mrd-vk-target');
        }
        activeInput = null;
        cursorPos = 0;
        syncVkLayout();
    }

    function openKeyboard(input) {
        if (activeInput && activeInput !== input) {
            activeInput.classList.remove('mrd-vk-target');
        }

        activeInput = input;
        activeInput.classList.add('mrd-vk-target');
        cursorPos = input.value.length;

        const layout = input.dataset.vk || 'text';
        capsLock = layout === 'text';

        render();
    }

    function transformChar(key) {
        if (!isLetterKey(key)) {
            return key;
        }

        const layout = currentLayout();
        if (layout === 'email') {
            return key.toLowerCase();
        }
        if (layout === 'text' && capsLock) {
            return key.toUpperCase();
        }

        return key;
    }

    function insertText(text) {
        if (!activeInput) {
            return;
        }

        const value = activeInput.value;
        activeInput.value = value.slice(0, cursorPos) + text + value.slice(cursorPos);
        cursorPos += text.length;
        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function handleKey(key) {
        const now = Date.now();
        if (now - lastKeyAt < 40) {
            return;
        }
        lastKeyAt = now;

        if (!activeInput) {
            return;
        }

        if (key === 'backspace') {
            if (cursorPos > 0) {
                const value = activeInput.value;
                activeInput.value = value.slice(0, cursorPos - 1) + value.slice(cursorPos);
                cursorPos -= 1;
                activeInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            return;
        }

        if (key === 'shift') {
            capsLock = !capsLock;
            render();
            return;
        }

        if (key === 'space') {
            insertText(' ');
            if (currentLayout() === 'text') {
                capsLock = true;
                render();
            }

            return;
        }

        insertText(transformChar(key));
    }

    function isPhone() {
        const ua = navigator.userAgent || '';
        if (/iPhone|iPod|Windows Phone|IEMobile|BlackBerry|Opera Mini/i.test(ua)) {
            return true;
        }
        if (/Android/i.test(ua) && /Mobile/i.test(ua)) {
            return true;
        }
        const shortSide = Math.min(window.screen.width || 0, window.screen.height || 0);
        return window.matchMedia('(pointer: coarse)').matches && shortSide > 0 && shortSide <= 520;
    }

    function enableNativeKeyboard() {
        document.querySelectorAll('[data-vk]').forEach(function (input) {
            input.removeAttribute('readonly');
            const kind = input.dataset.vk || 'text';
            if (kind === 'email') {
                input.setAttribute('inputmode', 'email');
                input.setAttribute('autocomplete', 'email');
            } else if (kind === 'phone') {
                input.setAttribute('inputmode', 'tel');
                input.setAttribute('autocomplete', 'tel');
            } else {
                input.setAttribute('inputmode', 'text');
                input.setAttribute('autocomplete', 'off');
            }
        });
    }

    function hasHardwareKeyboard() {
        return window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    }

    function bindInputs() {
        if (isPhone() || hasHardwareKeyboard()) {
            enableNativeKeyboard();
            return;
        }

        document.querySelectorAll('[data-vk]').forEach(function (input) {
            input.setAttribute('readonly', 'readonly');
            input.setAttribute('autocomplete', 'off');
            input.setAttribute('inputmode', 'none');

            input.addEventListener('pointerdown', function (ev) {
                ev.preventDefault();
                openKeyboard(input);
            });

            input.addEventListener('focus', function (ev) {
                ev.preventDefault();
                openKeyboard(input);
            });
        });

        document.addEventListener('pointerdown', function (ev) {
            if (ev.target.closest('.mrd-vk')) {
                return;
            }
            if (ev.target.closest('[data-vk]')) {
                return;
            }
            if (ev.target.closest('.mrd-booking-actions')) {
                hide();
            }
        });

        const form = document.getElementById('mrd-booking-form');
        if (form) {
            form.addEventListener('submit', hide);
        }

        window.addEventListener('resize', syncVkLayout);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindInputs);
    } else {
        bindInputs();
    }
})();

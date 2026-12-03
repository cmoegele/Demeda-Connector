(function () {
    'use strict';

    const root = document.querySelector('.moses-room-display[data-data-url]');
    if (!root) {
        return;
    }

    const dataUrl = root.dataset.dataUrl;
    const currentWeek = root.dataset.currentWeek;
    const roomTitle = root.dataset.roomTitle || '';
    const homeUrl = root.dataset.homeUrl || '/';
    const refreshMs = Math.max(15000, parseInt(root.dataset.refresh, 10) || 60000);
    const resetMs = Math.max(30000, parseInt(root.dataset.reset, 10) || 120000);
    const modalCloseSeconds = Math.max(5, parseInt(root.dataset.modalCloseSeconds, 10) || 30);
    const modalCloseMs = modalCloseSeconds * 1000;

    let activeWeek = getMonday(new Date());
    let lastInteraction = Date.now();
    let refreshTimer = null;
    let modalCloseTimer = null;
    let modalCountdownTimer = null;
    let modalCloseRemaining = 0;
    let lastMarkerMinute = -1;

    const els = {
        clock: document.getElementById('mrd-clock'),
        date: document.getElementById('mrd-date'),
        analogHour: document.querySelector('.mrd-hand-hour'),
        analogMinute: document.querySelector('.mrd-hand-minute'),
        weekLine: document.getElementById('mrd-kw-label'),
        hint: document.getElementById('mrd-hint'),
        gridHead: document.getElementById('mrd-grid-head'),
        gridBody: document.getElementById('mrd-grid-body'),
        timeAxis: document.getElementById('mrd-time-axis'),
        dayColumns: document.getElementById('mrd-day-columns'),
        prev: document.getElementById('mrd-prev-week'),
        next: document.getElementById('mrd-next-week'),
        modal: document.getElementById('mrd-modal'),
        modalPanel: document.querySelector('.mrd-modal-panel'),
        modalClose: document.getElementById('mrd-modal-close'),
        modalTitle: document.getElementById('mrd-modal-title'),
        modalTime: document.getElementById('mrd-modal-time'),
        modalLocation: document.getElementById('mrd-modal-location'),
        modalCountdown: document.getElementById('mrd-modal-countdown'),
        modalUnitsWrap: document.getElementById('mrd-modal-units-wrap'),
        modalUnits: document.getElementById('mrd-modal-units'),
        modalModulesWrap: document.getElementById('mrd-modal-modules-wrap'),
        modalModules: document.getElementById('mrd-modal-modules'),
        modalContactWrap: document.getElementById('mrd-modal-contact-wrap'),
        modalCancel: document.getElementById('mrd-modal-cancel'),
        qrCalendar: document.getElementById('mrd-qr-calendar'),
        qrContact: document.getElementById('mrd-qr-contact'),
        icsLink: document.getElementById('mrd-ics-link'),
        exit: document.getElementById('mrd-exit'),
    };

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function formatDate(d) {
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    }

    function getMonday(date) {
        const d = new Date(date);
        const day = d.getDay();
        const diff = day === 0 ? -6 : 1 - day;
        d.setDate(d.getDate() + diff);
        d.setHours(0, 0, 0, 0);
        return d;
    }

    function markInteraction() {
        lastInteraction = Date.now();
    }

    function updateClock() {
        const now = new Date();
        if (els.clock) {
            els.clock.textContent = pad(now.getHours()) + ':' + pad(now.getMinutes());
        }
        if (els.date) {
            els.date.textContent = pad(now.getDate()) + '.' + pad(now.getMonth() + 1) + '.' + now.getFullYear();
        }
        if (els.analogHour) {
            els.analogHour.style.transform = 'rotate(' + ((now.getHours() % 12) * 30 + now.getMinutes() * 0.5) + 'deg)';
        }
        if (els.analogMinute) {
            els.analogMinute.style.transform = 'rotate(' + (now.getMinutes() * 6) + 'deg)';
        }
        if (now.getMinutes() !== lastMarkerMinute) {
            lastMarkerMinute = now.getMinutes();
            updateNowMarker();
        }
    }

    function fillList(listEl, items) {
        listEl.innerHTML = '';
        items.forEach(function (item) {
            const li = document.createElement('li');
            li.textContent = item;
            listEl.appendChild(li);
        });
    }

    function renderQr(targetEl, text) {
        if (!targetEl || !text || typeof window.jQuery === 'undefined') {
            return;
        }
        const $qr = window.jQuery(targetEl);
        $qr.empty();
        $qr.qrcode({
            text: text,
            width: 170,
            height: 170,
            render: 'canvas',
        });
    }

    function clearQr(targetEl) {
        if (targetEl) {
            targetEl.innerHTML = '';
        }
    }

    function updateModalCountdown() {
        if (!els.modalCountdown) {
            return;
        }
        if (modalCloseRemaining <= 0) {
            els.modalCountdown.textContent = '';
            return;
        }
        els.modalCountdown.textContent = 'Schließt in ' + modalCloseRemaining + ' Sek.';
    }

    function scheduleModalClose(durationMs) {
        modalCloseRemaining = Math.max(1, Math.ceil(durationMs / 1000));

        if (modalCloseTimer) {
            clearTimeout(modalCloseTimer);
        }
        if (modalCountdownTimer) {
            clearInterval(modalCountdownTimer);
        }

        updateModalCountdown();
        modalCountdownTimer = setInterval(function () {
            modalCloseRemaining -= 1;
            if (modalCloseRemaining <= 0) {
                clearInterval(modalCountdownTimer);
                modalCountdownTimer = null;
                els.modalCountdown.textContent = '';
                return;
            }
            updateModalCountdown();
        }, 1000);

        modalCloseTimer = setTimeout(closeModal, durationMs);
    }

    function openModal(detail, icsUrl) {
        if (!els.modal || !detail) {
            return;
        }

        markInteraction();
        els.modalTitle.textContent = detail.title || '';
        els.modalTime.textContent = detail.time_range || '';
        els.modalLocation.textContent = detail.location || '';

        toggleSection(els.modalUnitsWrap, els.modalUnits, detail.units || []);
        toggleSection(els.modalModulesWrap, els.modalModules, detail.modules || []);

        if (els.icsLink && icsUrl) {
            els.icsLink.href = icsUrl;
            els.icsLink.hidden = false;
            renderQr(els.qrCalendar, icsUrl);
        } else if (els.icsLink) {
            els.icsLink.hidden = true;
            clearQr(els.qrCalendar);
        }

        if (els.modalCancel) {
            if (detail.is_kiosk && detail.cancel_url) {
                els.modalCancel.hidden = false;
                els.modalCancel.href = detail.cancel_url;
            } else {
                els.modalCancel.hidden = true;
                els.modalCancel.removeAttribute('href');
            }
        }

        const hasContactQr = Boolean(detail.contact_qr);
        if (els.modalContactWrap) {
            if (hasContactQr) {
                els.modalContactWrap.hidden = false;
                renderQr(els.qrContact, detail.contact_qr);
            } else {
                els.modalContactWrap.hidden = true;
                clearQr(els.qrContact);
            }
        }

        els.modal.hidden = false;
        document.body.style.overflow = 'hidden';

        scheduleModalClose(modalCloseMs);
    }

    function toggleSection(wrap, list, items) {
        if (!wrap || !list) {
            return;
        }
        if (items.length) {
            fillList(list, items);
            wrap.hidden = false;
        } else {
            wrap.hidden = true;
            list.innerHTML = '';
        }
    }

    function closeModal() {
        if (!els.modal) {
            return;
        }
        if (modalCloseTimer) {
            clearTimeout(modalCloseTimer);
            modalCloseTimer = null;
        }
        if (modalCountdownTimer) {
            clearInterval(modalCountdownTimer);
            modalCountdownTimer = null;
        }
        modalCloseRemaining = 0;
        if (els.modalCountdown) {
            els.modalCountdown.textContent = '';
        }
        els.modal.hidden = true;
        document.body.style.overflow = '';
        clearQr(els.qrContact);
    }

    function moduleClassFromTitle(title) {
        const med = title.match(/MED-DEMO-(\d+)/i);
        if (med) {
            const num = parseInt(med[1], 10) || 1;
            return 'mrd-mod-' + (((num - 1) % 12) + 1);
        }
        const code = title.match(/\[([^\]]{2,20})\]/);
        const key = (code ? code[1].replace(/\s+/g, '') : title).toUpperCase().replace(/\s+/g, ' ').trim();
        if (!key) {
            return 'mrd-mod-default';
        }
        let hash = 2166136261;
        for (let i = 0; i < key.length; i++) {
            hash ^= key.charCodeAt(i);
            hash = Math.imul(hash, 16777619);
        }
        return 'mrd-mod-' + ((hash >>> 0) % 12 + 1);
    }

    function moduleHue(title) {
        const code = String(title || '').match(/\[([^\]]{2,20})\]/);
        const key = (code ? code[1].replace(/\s+/g, '') : String(title || '')).toUpperCase().replace(/\s+/g, ' ').trim();
        if (!key) {
            return 270;
        }
        let hash = 2166136261;
        for (let i = 0; i < key.length; i++) {
            hash ^= key.charCodeAt(i);
            hash = Math.imul(hash, 16777619);
        }
        return (hash >>> 0) % 360;
    }

    function bindEventElement(article, event) {
        if (event.detail) {
            article.dataset.detail = JSON.stringify(event.detail);
        }
        if (event.ics_url) {
            article.dataset.icsUrl = event.ics_url;
        }

        function activate() {
            let detail = event.detail;
            if (!detail && article.dataset.detail) {
                try {
                    detail = JSON.parse(article.dataset.detail);
                } catch (e) {
                    detail = null;
                }
            }
            openModal(detail, article.dataset.icsUrl || event.ics_url || '');
        }

        article.addEventListener('click', activate);
        article.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter' || ev.key === ' ') {
                ev.preventDefault();
                activate();
            }
        });
    }

    function renderGrid(grid, calendarWeek, calendarYear) {
        if (!grid || !els.dayColumns) {
            return;
        }

        if (els.gridBody) {
            els.gridBody.style.setProperty('--mrd-slot-count', grid.slot_count);
            if (grid.hour_start !== undefined) {
                els.gridBody.dataset.hourStart = String(grid.hour_start);
            }
            if (grid.hour_end !== undefined) {
                els.gridBody.dataset.hourEnd = String(grid.hour_end);
            }
        }

        if (els.gridHead) {
            els.gridHead.innerHTML = '';
            const cornerEl = document.createElement('div');
            cornerEl.className = 'mrd-grid-corner';
            const kw = document.createElement('span');
            kw.className = 'mrd-kw-label';
            kw.id = 'mrd-kw-label';
            kw.textContent = 'KW' + calendarWeek;
            cornerEl.appendChild(kw);
            els.gridHead.appendChild(cornerEl);
            els.weekLine = kw;

            (grid.columns || []).forEach(function (column) {
                const head = document.createElement('div');
                head.className = 'mrd-grid-dayhead';
                head.dataset.date = column.date;
                head.innerHTML = '<span class="mrd-grid-dayname"><span class="mrd-day-full"></span><span class="mrd-day-short"></span></span><span class="mrd-grid-daydate"></span>';
                head.querySelector('.mrd-day-full').textContent = column.label || '';
                head.querySelector('.mrd-day-short').textContent = column.short || String(column.label || '').slice(0, 2);
                head.querySelector('.mrd-grid-daydate').textContent = column.sublabel;
                els.gridHead.appendChild(head);
            });
        }

        if (els.timeAxis) {
            els.timeAxis.innerHTML = '';
            (grid.hours || []).forEach(function (hour) {
                const label = document.createElement('div');
                label.className = 'mrd-hour-label';
                label.textContent = hour;
                els.timeAxis.appendChild(label);
            });
        }

        els.dayColumns.innerHTML = '';
        (grid.columns || []).forEach(function (column) {
            const col = document.createElement('div');
            col.className = 'mrd-day-column';
            col.dataset.date = column.date;
            col.innerHTML = '<div class="mrd-day-gridlines" aria-hidden="true"></div><div class="mrd-day-events"></div>';
            els.dayColumns.appendChild(col);
        });

        (grid.events || []).forEach(function (event) {
            const column = els.dayColumns.children[event.column];
            if (!column) {
                return;
            }
            const eventsLayer = column.querySelector('.mrd-day-events');
            const article = document.createElement('article');
            const moduleClass = event.module || moduleClassFromTitle(event.title || '');
            article.className = 'mrd-event mrd-event-' + (event.type || 'booking')
                + (event.current ? ' mrd-event-current' : '')
                + (moduleClass ? ' ' + moduleClass : '');
            article.setAttribute('role', 'button');
            article.setAttribute('tabindex', '0');
            article.style.setProperty('--mrd-top', event.top);
            article.style.setProperty('--mrd-span', event.span);
            article.style.setProperty('--mrd-hue', String(event.hue != null ? event.hue : moduleHue(event.title || '')));

            const title = document.createElement('span');
            title.className = 'mrd-event-title';
            title.textContent = event.title;
            article.appendChild(title);

            if (event.time) {
                const time = document.createElement('span');
                time.className = 'mrd-event-time';
                time.textContent = event.time;
                article.appendChild(time);
            }

            if (event.subtitle && event.subtitle !== event.title) {
                const subtitle = document.createElement('span');
                subtitle.className = 'mrd-event-subtitle';
                subtitle.textContent = event.subtitle;
                article.appendChild(subtitle);
            }

            bindEventElement(article, event);
            eventsLayer.appendChild(article);
        });

        updateNowMarker();
        fitPhoneLandscape();
    }

    const phoneLandscapeQuery = window.matchMedia('(orientation: landscape) and (max-height: 500px)');

    function fitPhoneLandscape() {
        if (!els.gridBody) {
            return;
        }
        if (!phoneLandscapeQuery.matches) {
            els.gridBody.style.removeProperty('--mrd-slot-height');
            return;
        }
        const wrap = els.gridBody.parentElement;
        if (!wrap || !els.gridHead) {
            return;
        }
        const count = parseInt(els.gridBody.style.getPropertyValue('--mrd-slot-count'), 10) || 26;
        const available = wrap.clientHeight - els.gridHead.offsetHeight;
        if (available < 80) {
            return;
        }
        const slot = Math.floor((available / count) * 100) / 100;
        els.gridBody.style.setProperty('--mrd-slot-height', slot + 'px');
    }

    function applyPayload(payload) {
        renderGrid(payload.grid, payload.calendar_week, payload.calendar_year);
        if (els.hint && payload.hint) {
            els.hint.textContent = payload.hint;
        }
    }

    function updateNowMarker() {
        if (!els.dayColumns || !els.timeAxis || !els.gridBody) {
            return;
        }

        const now = new Date();
        const today = formatDate(now);
        const columns = Array.from(els.dayColumns.querySelectorAll('.mrd-day-column'));
        const dayHeads = els.gridHead
            ? Array.from(els.gridHead.querySelectorAll('.mrd-grid-dayhead'))
            : [];

        let todayColumn = null;

        columns.forEach(function (col, idx) {
            const isToday = col.dataset.date === today;
            col.classList.toggle('mrd-day-column-today', isToday);
            if (dayHeads[idx]) {
                dayHeads[idx].classList.toggle('mrd-grid-dayhead-today', isToday);
            }
            if (isToday) {
                todayColumn = col;
            }
        });

        const oldAxisDot = els.timeAxis.querySelector('.mrd-now-dot');
        if (oldAxisDot) {
            oldAxisDot.remove();
        }
        const oldDayLine = els.dayColumns.querySelector('.mrd-now-line');
        if (oldDayLine) {
            oldDayLine.remove();
        }

        if (!todayColumn) {
            return;
        }

        const hourStart = parseInt(els.gridBody.dataset.hourStart, 10) || 8;
        const hourEnd = parseInt(els.gridBody.dataset.hourEnd, 10) || 21;
        const totalMinutes = (hourEnd - hourStart) * 60;
        if (totalMinutes <= 0) {
            return;
        }

        const minuteOfDay = now.getHours() * 60 + now.getMinutes();
        const startMinute = hourStart * 60;
        const endMinute = hourEnd * 60;
        if (minuteOfDay < startMinute || minuteOfDay > endMinute) {
            return;
        }

        const topPercent = ((minuteOfDay - startMinute) / totalMinutes) * 100;

        const dot = document.createElement('span');
        dot.className = 'mrd-now-dot';
        dot.style.top = topPercent + '%';
        els.timeAxis.appendChild(dot);

        const line = document.createElement('span');
        line.className = 'mrd-now-line';
        line.style.top = topPercent + '%';
        todayColumn.appendChild(line);
    }

    function loadWeek(weekDate, pushHistory) {
        activeWeek = getMonday(weekDate);
        const weekParam = formatDate(activeWeek);
        const url = dataUrl + (dataUrl.indexOf('?') >= 0 ? '&' : '?') + 'week=' + encodeURIComponent(weekParam);

        return fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('load failed');
                }
                return response.json();
            })
            .then(function (payload) {
                applyPayload(payload);
                if (pushHistory) {
                    const displayUrl = new URL(window.location.href);
                    displayUrl.searchParams.set('week', weekParam);
                    window.history.replaceState({}, '', displayUrl.toString());
                }
            })
            .catch(function () {
                /* keep last rendered state */
            });
    }

    function resetToCurrentWeek() {
        loadWeek(new Date(currentWeek + 'T00:00:00'), true);
    }

    function scheduleRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
        }
        refreshTimer = setInterval(function () {
            if (Date.now() - lastInteraction >= resetMs) {
                resetToCurrentWeek();
                lastInteraction = Date.now();
                return;
            }
            if (!els.modal || els.modal.hidden) {
                loadWeek(activeWeek, false);
            }
        }, refreshMs);
    }

    ['click', 'touchstart', 'keydown'].forEach(function (eventName) {
        root.addEventListener(eventName, markInteraction, { passive: true });
    });

    if (els.prev) {
        els.prev.addEventListener('click', function () {
            markInteraction();
            const prev = new Date(activeWeek);
            prev.setDate(prev.getDate() - 7);
            loadWeek(prev, true);
        });
    }

    if (els.next) {
        els.next.addEventListener('click', function () {
            markInteraction();
            const next = new Date(activeWeek);
            next.setDate(next.getDate() + 7);
            loadWeek(next, true);
        });
    }

    if (els.exit) {
        els.exit.addEventListener('click', function () {
            markInteraction();
            if (window.history.length > 1) {
                window.history.back();
                return;
            }
            if (window.opener) {
                window.close();
                return;
            }
            window.location.href = homeUrl;
        });
    }

    if (els.modalClose) {
        els.modalClose.addEventListener('click', closeModal);
    }

    if (els.modal) {
        els.modal.querySelectorAll('[data-close]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });
    }

    if (els.modalPanel) {
        els.modalPanel.addEventListener('click', function () {
            if (els.modal.hidden) {
                return;
            }
            scheduleModalClose(modalCloseMs);
        });
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            closeModal();
        }
    });

    if (els.dayColumns) {
        els.dayColumns.querySelectorAll('.mrd-event[data-detail]').forEach(function (article) {
            article.addEventListener('click', function () {
                let detail = null;
                try {
                    detail = JSON.parse(article.dataset.detail || '{}');
                } catch (e) {
                    detail = null;
                }
                openModal(detail, article.dataset.icsUrl || '');
            });
            article.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    article.click();
                }
            });
        });
    }

    const initialWeek = new URLSearchParams(window.location.search).get('week');
    if (initialWeek) {
        activeWeek = getMonday(new Date(initialWeek + 'T00:00:00'));
    }

    updateClock();
    updateNowMarker();
    fitPhoneLandscape();
    window.addEventListener('resize', fitPhoneLandscape);
    window.addEventListener('orientationchange', fitPhoneLandscape);
    if (window.ResizeObserver && els.gridBody && els.gridBody.parentElement) {
        const landscapeObserver = new ResizeObserver(fitPhoneLandscape);
        landscapeObserver.observe(els.gridBody.parentElement);
    }
    setInterval(updateClock, 1000);
    scheduleRefresh();
})();

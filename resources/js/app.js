const appState = window.__restaurantAppState ??= {
    serviceWorkerRegistered: false,
    sidebarBound: false,
    topnavGlobalBound: false,
    touchKeyboard: null,
    deviceMonitor: null,
    echoInitStarted: false,
    lifecycleBound: false,
    adminClockInterval: null,
};

const runModule = (name, callback) => {
    try {
        callback();
    } catch (error) {
        console.error(`No se pudo inicializar ${name}.`, error);
    }
};

const setupEchoSafely = async () => {
    if (appState.echoInitStarted || window.Echo) {
        return;
    }

    appState.echoInitStarted = true;

    try {
        const { initializeEcho } = await import('./echo');
        initializeEcho();
    } catch (error) {
        window.__echoUnavailable = true;
        window.__echoError = error;
        console.warn('Echo/Reverb no esta disponible. La interfaz seguira funcionando con polling.', error);
    }
};

const setupPwaServiceWorker = () => {
    if (appState.serviceWorkerRegistered) {
        return;
    }

    if (!('serviceWorker' in navigator)) {
        return;
    }

    const localHosts = ['localhost', '127.0.0.1'];

    if (!window.isSecureContext && !localHosts.includes(window.location.hostname)) {
        return;
    }

    const registerServiceWorker = () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
            // La app sigue funcionando como web normal si el navegador bloquea el service worker.
        });
    };

    if (document.readyState === 'complete') {
        registerServiceWorker();
    } else {
        window.addEventListener('load', registerServiceWorker, { once: true });
    }

    appState.serviceWorkerRegistered = true;
};

const setupAdminSidebar = () => {
    const toggle = document.querySelector('[data-admin-topnav-toggle]');
    const nav = document.querySelector('[data-admin-topnav]');
    const groups = Array.from(document.querySelectorAll('[data-admin-nav-group]'));
    const clock = document.querySelector('[data-admin-clock]');
    const date = document.querySelector('[data-admin-date]');

    const closeMobileNavigation = () => {
        document.body.classList.remove('admin-topnav-open');
        toggle?.setAttribute('aria-expanded', 'false');
    };

    const closeGroups = (except = null) => {
        groups.forEach((group) => {
            if (group !== except) {
                group.open = false;
            }
        });
    };

    groups.forEach((group) => {
        if (group.dataset.adminNavGroupBound === '1') {
            return;
        }

        group.dataset.adminNavGroupBound = '1';

        group.addEventListener('toggle', () => {
            if (group.open) {
                closeGroups(group);
            }
        });
    });

    if (toggle && toggle.dataset.adminTopnavBound !== '1') {
        toggle.dataset.adminTopnavBound = '1';
        toggle.addEventListener('click', () => {
            const isOpen = document.body.classList.toggle('admin-topnav-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    nav?.querySelectorAll('a').forEach((link) => {
        if (link.dataset.adminTopnavLinkBound === '1') {
            return;
        }

        link.dataset.adminTopnavLinkBound = '1';
        link.addEventListener('click', closeMobileNavigation);
    });

    if (!appState.topnavGlobalBound) {
        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-admin-topbar]')) {
                closeGroups();
                closeMobileNavigation();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeGroups();
                closeMobileNavigation();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1180) {
                closeMobileNavigation();
            }
        });

        appState.topnavGlobalBound = true;
    }

    if (clock) {
        const refreshClock = () => {
            const currentClock = document.querySelector('[data-admin-clock]');
            const currentDate = document.querySelector('[data-admin-date]');

            if (!currentClock) {
                return;
            }

            const now = new Date();
            const timeFormatter = new Intl.DateTimeFormat('es-MX', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
            });
            const dateFormatter = new Intl.DateTimeFormat('es-MX', {
                weekday: 'short',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
            });

            currentClock.textContent = timeFormatter.format(now);

            if (currentDate) {
                currentDate.textContent = dateFormatter.format(now);
            }
        };

        refreshClock();

        if (!appState.adminClockInterval) {
            appState.adminClockInterval = window.setInterval(refreshClock, 30000);
        }
    }
};

const setupMesaSwitcher = () => {
    document.querySelectorAll('[data-mesa-switcher]').forEach((switcher) => {
        if (switcher.dataset.mesaSwitcherBound === '1') {
            return;
        }

        switcher.dataset.mesaSwitcherBound = '1';
        const options = Array.from(switcher.querySelectorAll('.mesa-option'));

        const refreshSelection = () => {
            options.forEach((option) => {
                const input = option.querySelector('input[type="radio"]');
                const selected = Boolean(input?.checked);
                const card = option.querySelector('.mesa-option-card');
                const mutedItems = option.querySelectorAll('.mesa-option-muted');
                const softItems = option.querySelectorAll('.mesa-option-soft');
                const pill = option.querySelector('.mesa-option-pill');

                option.classList.toggle('is-selected', selected);

                if (card) {
                    if (selected) {
                        card.style.setProperty('background-color', '#10264a', 'important');
                        card.style.setProperty('border-color', '#10264a', 'important');
                        card.style.setProperty('color', '#ffffff', 'important');
                        card.style.setProperty('outline', '4px solid rgba(21, 74, 154, 0.24)', 'important');
                        card.style.setProperty('outline-offset', '2px', 'important');
                        card.style.setProperty('box-shadow', '0 22px 54px rgba(16, 38, 74, 0.24)', 'important');
                    } else {
                        card.style.removeProperty('background-color');
                        card.style.removeProperty('border-color');
                        card.style.removeProperty('color');
                        card.style.removeProperty('outline');
                        card.style.removeProperty('outline-offset');
                        card.style.removeProperty('box-shadow');
                    }
                }

                mutedItems.forEach((item) => {
                    if (selected) {
                        item.style.setProperty('color', 'rgba(255, 255, 255, 0.72)', 'important');
                    } else {
                        item.style.removeProperty('color');
                    }
                });

                softItems.forEach((item) => {
                    if (selected) {
                        item.style.setProperty('background-color', 'rgba(255, 255, 255, 0.12)', 'important');
                    } else {
                        item.style.removeProperty('background-color');
                    }
                });

                if (pill) {
                    if (selected) {
                        pill.style.setProperty('background-color', 'rgba(255, 255, 255, 0.16)', 'important');
                        pill.style.setProperty('color', '#ffffff', 'important');
                    } else {
                        pill.style.removeProperty('background-color');
                        pill.style.removeProperty('color');
                    }
                }
            });
        };

        options.forEach((option) => {
            const input = option.querySelector('input[type="radio"]');

            input?.addEventListener('change', refreshSelection);
        });

        refreshSelection();
    });
};

const setupPrettyConfirm = () => {
    const forms = Array.from(document.querySelectorAll('form[data-pretty-confirm]'));

    if (forms.length === 0) {
        return;
    }

    const modal = document.querySelector('[data-pretty-confirm-modal]') || document.createElement('div');
    modal.dataset.prettyConfirmModal = '1';
    modal.className = 'fixed inset-0 z-[120] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm';
    if (!modal.innerHTML.trim()) {
        modal.innerHTML = `
        <div class="flex min-h-full items-center justify-center">
            <section class="w-full max-w-md rounded-2xl bg-white p-4 text-[#10264a] shadow-[0_28px_80px_rgba(7,26,53,0.38)]">
                <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-[#eef4fb] text-2xl font-black text-[#154a9a]">!</div>
                <h2 data-pretty-confirm-title class="mt-4 text-center text-2xl font-black">Confirmar</h2>
                <p data-pretty-confirm-message class="mt-2 text-center text-sm font-bold leading-6 text-[#52698f]">Revisa la accion antes de continuar.</p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" data-pretty-confirm-cancel class="h-12 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black text-[#10264a] active:scale-[0.98]">Cancelar</button>
                    <button type="button" data-pretty-confirm-action class="h-12 rounded-xl bg-[#10264a] text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.22)] active:scale-[0.98]">Confirmar</button>
                </div>
            </section>
        </div>
    `;

        document.body.appendChild(modal);
    }

    const title = modal.querySelector('[data-pretty-confirm-title]');
    const message = modal.querySelector('[data-pretty-confirm-message]');
    const cancel = modal.querySelector('[data-pretty-confirm-cancel]');
    const action = modal.querySelector('[data-pretty-confirm-action]');

    const close = () => {
        modal.__activeForm = null;
        modal.classList.add('hidden');
    };

    forms.forEach((form) => {
        if (form.dataset.prettyConfirmBound === '1') {
            return;
        }

        form.dataset.prettyConfirmBound = '1';
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') {
                return;
            }

            event.preventDefault();
            modal.__activeForm = form;
            title.textContent = form.dataset.prettyTitle || 'Confirmar accion';
            message.textContent = form.dataset.prettyMessage || 'Revisa la informacion antes de continuar.';
            action.textContent = form.dataset.prettyAction || 'Confirmar';
            modal.classList.remove('hidden');
        });
    });

    if (modal.dataset.prettyConfirmActionsBound !== '1') {
        modal.dataset.prettyConfirmActionsBound = '1';
        cancel.addEventListener('click', close);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                close();
            }
        });
        action.addEventListener('click', () => {
            const activeForm = modal.__activeForm;

            if (!activeForm) {
                return;
            }

            activeForm.dataset.confirmed = '1';
            HTMLFormElement.prototype.submit.call(activeForm);
        });
    }
};

const setupAdminTouchKeyboard = () => {
    const editableSelector = [
        'textarea:not([disabled]):not([readonly])',
        'input:not([type])',
        'input[type="text"]',
        'input[type="search"]',
        'input[type="email"]',
        'input[type="tel"]',
        'input[type="url"]',
        'input[type="password"]',
        'input[type="number"]',
    ].map((selector) => `${selector}:not([disabled]):not([readonly])`).join(',');
    const appScreenWithInputs = Boolean(document.querySelector(editableSelector));
    const shouldEnableKeyboard = !document.body.hasAttribute('data-touch-keyboard-disabled') && (
        appScreenWithInputs
        || document.body.classList.contains('admin-page')
        || window.location.pathname.includes('/admin/')
        || window.location.pathname.includes('/caja')
        || window.location.pathname.includes('/mesero')
        || window.location.pathname.includes('/servicio-rapido')
        || window.location.pathname.includes('/tablet')
    );

    if (!shouldEnableKeyboard) {
        appState.touchKeyboard?.disable?.();
        return;
    }

    if (appState.touchKeyboard || document.querySelector('[data-admin-touch-keyboard]')) {
        appState.touchKeyboard?.refresh?.();
        return;
    }

    const editableInputTypes = new Set([
        '',
        'text',
        'search',
        'email',
        'tel',
        'url',
        'password',
        'number',
    ]);
    const numericHints = [
        'cantidad',
        'precio',
        'costo',
        'stock',
        'total',
        'subtotal',
        'importe',
        'monto',
        'pago',
        'cambio',
        'efectivo',
        'tarjeta',
        'descuento',
        'porcentaje',
        'numero',
        'mesa',
        'comensales',
        'dias',
        'telefono',
        'pin',
        'minimo',
        'maximo',
    ];
    const integerHints = [
        'cantidad',
        'cant',
        'comensales',
        'mesa',
        'dias',
        'pin',
        'recibido',
        'dinero',
        'cash',
        'received',
        'efectivo recibido',
    ];
    const textRows = [
        ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'],
        ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
        ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'ñ'],
        ['shift', 'z', 'x', 'c', 'v', 'b', 'n', 'm', 'backspace'],
        ['clear', '@', 'space', '-', '.', ',', 'enter'],
    ];
    const decimalNumberRows = [
        ['7', '8', '9', 'backspace'],
        ['4', '5', '6', 'clear'],
        ['1', '2', '3', 'close'],
        ['abc', '0', '00', '.', 'enter'],
    ];
    const integerNumberRows = [
        ['7', '8', '9', 'backspace'],
        ['4', '5', '6', 'clear'],
        ['1', '2', '3', 'close'],
        ['abc', '0', '00', 'enter'],
    ];
    const keyLabels = {
        abc: 'ABC',
        backspace: 'Borrar',
        clear: 'Limpiar',
        close: 'Cerrar',
        enter: 'Listo',
        numbers: '123',
        shift: 'Mayus',
        space: 'Espacio',
    };

    let activeField = null;
    let mode = 'text';
    let shift = false;
    let integerNumberMode = false;

    const keyboard = document.createElement('section');
    keyboard.className = 'admin-touch-keyboard is-hidden';
    keyboard.dataset.adminTouchKeyboard = '1';
    keyboard.setAttribute('aria-label', 'Teclado tactil');
    keyboard.innerHTML = `
        <header class="admin-touch-keyboard-head">
            <div>
                <div class="admin-touch-keyboard-kicker">Entrada tactil</div>
                <h2 data-touch-keyboard-title>Teclado</h2>
            </div>
            <div class="admin-touch-keyboard-preview" aria-live="polite">
                <span data-touch-keyboard-field>Campo activo</span>
                <strong data-touch-keyboard-preview></strong>
            </div>
            <button type="button" class="admin-touch-keyboard-close" data-touch-key="close">Cerrar</button>
        </header>
        <div class="admin-touch-keyboard-grid" data-touch-keyboard-grid></div>
    `;

    document.body.appendChild(keyboard);

    const launcher = document.createElement('button');
    launcher.type = 'button';
    launcher.className = 'admin-touch-keyboard-launcher';
    launcher.dataset.touchKeyboardLauncher = '1';
    launcher.setAttribute('aria-label', 'Abrir teclado tactil');
    launcher.textContent = '\u2328';
    document.body.appendChild(launcher);
    document.body.classList.toggle('has-purchase-footer', Boolean(document.querySelector('[data-purchase-footer]')));

    const grid = keyboard.querySelector('[data-touch-keyboard-grid]');
    const title = keyboard.querySelector('[data-touch-keyboard-title]');
    const fieldLabel = keyboard.querySelector('[data-touch-keyboard-field]');
    const fieldPreview = keyboard.querySelector('[data-touch-keyboard-preview]');

    const keyboardPreference = (field) => String(field?.dataset?.touchKeyboard || '').toLowerCase();

    const usesNativeKeyboard = (field) => (
        field?.hasAttribute?.('data-allow-native-keyboard')
        || keyboardPreference(field) === 'none'
    );

    const isEditable = (field) => {
        if (field instanceof HTMLTextAreaElement) {
            return !field.disabled && !field.readOnly && !usesNativeKeyboard(field);
        }

        if (!(field instanceof HTMLInputElement)) {
            return false;
        }

        return !field.disabled && !field.readOnly && !usesNativeKeyboard(field) && editableInputTypes.has(field.type);
    };

    const fieldSearchText = (field) => [
        field.name,
        field.id,
        field.placeholder,
        field.getAttribute('aria-label'),
    ].filter(Boolean).join(' ').toLowerCase();

    const fieldDisplayName = (field) => {
        const explicitLabel = field.getAttribute('aria-label') || field.placeholder;

        if (explicitLabel) {
            return explicitLabel;
        }

        if (field.id) {
            const escapedId = window.CSS?.escape ? CSS.escape(field.id) : field.id.replace(/"/g, '\\"');
            const label = document.querySelector(`label[for="${escapedId}"]`);

            if (label?.textContent?.trim()) {
                return label.textContent.trim();
            }
        }

        return field.name ? field.name.replace(/\[[^\]]*]/g, ' ').replace(/_/g, ' ').trim() : 'Campo activo';
    };

    const findScrollParent = (element) => {
        let parent = element?.parentElement;

        while (parent && parent !== document.body) {
            const style = window.getComputedStyle(parent);

            if (/(auto|scroll)/.test(`${style.overflow}${style.overflowY}`) && parent.scrollHeight > parent.clientHeight) {
                return parent;
            }

            parent = parent.parentElement;
        }

        return document.scrollingElement || document.documentElement;
    };

    const syncKeyboardSpace = () => {
        const keyboardHeight = keyboard.classList.contains('is-hidden')
            ? 0
            : Math.ceil(keyboard.getBoundingClientRect().height + 22);

        document.documentElement.style.setProperty('--admin-touch-keyboard-space', `${keyboardHeight}px`);
        document.body.classList.toggle('admin-touch-keyboard-open', keyboardHeight > 0);
    };

    const updatePreview = () => {
        if (!activeField) {
            fieldLabel.textContent = 'Campo activo';
            fieldPreview.textContent = '';
            return;
        }

        fieldLabel.textContent = fieldDisplayName(activeField);
        fieldPreview.textContent = activeField.value || 'Sin texto';
    };

    const revealActiveField = () => {
        if (!activeField || keyboard.classList.contains('is-hidden')) {
            return;
        }

        window.requestAnimationFrame(() => {
            const keyboardRect = keyboard.getBoundingClientRect();
            const fieldRect = activeField.getBoundingClientRect();
            const footer = document.querySelector('[data-purchase-footer]');
            const footerTop = footer ? footer.getBoundingClientRect().top : window.innerHeight;
            const safeBottom = Math.min(keyboardRect.top, footerTop) - 18;
            const safeTop = 76;
            const scrollParent = findScrollParent(activeField);

            if (fieldRect.bottom > safeBottom) {
                scrollParent.scrollBy({ top: fieldRect.bottom - safeBottom, behavior: 'smooth' });
                return;
            }

            if (fieldRect.top < safeTop) {
                scrollParent.scrollBy({ top: fieldRect.top - safeTop, behavior: 'smooth' });
            }
        });
    };

    const looksNumeric = (field) => {
        if (!(field instanceof HTMLInputElement)) {
            return false;
        }

        const preference = keyboardPreference(field);

        if (preference === 'text') {
            return false;
        }

        if (['integer', 'decimal', 'number'].includes(preference) || field.type === 'number') {
            return true;
        }

        const inputMode = String(field.inputMode || '').toLowerCase();

        if (['numeric', 'decimal', 'tel'].includes(inputMode) || field.type === 'tel') {
            return true;
        }

        const fieldText = fieldSearchText(field);

        return numericHints.some((hint) => fieldText.includes(hint));
    };

    const allowsDecimalValue = (field) => {
        const inputMode = String(field.inputMode || '').toLowerCase();

        if (inputMode === 'decimal') {
            return true;
        }

        const numericAttributes = [
            field.getAttribute('step'),
            field.getAttribute('min'),
            field.getAttribute('max'),
            field.getAttribute('value'),
        ].filter(Boolean);

        return numericAttributes.some((value) => {
            const normalized = String(value).trim().toLowerCase();

            if (normalized === 'any') {
                return true;
            }

            return normalized.includes('.') || (
                Number.isFinite(Number(normalized))
                && !Number.isInteger(Number(normalized))
            );
        });
    };

    const looksInteger = (field) => {
        if (!(field instanceof HTMLInputElement)) {
            return false;
        }

        const preference = keyboardPreference(field);

        if (preference === 'integer') {
            return true;
        }

        if (preference === 'decimal') {
            return false;
        }

        const inputMode = String(field.inputMode || '').toLowerCase();

        if (allowsDecimalValue(field)) {
            return false;
        }

        const fieldText = fieldSearchText(field);

        return inputMode === 'numeric' || integerHints.some((hint) => fieldText.includes(hint));
    };

    const normalizeIntegerValue = (value) => {
        const raw = String(value || '').trim();

        if (raw === '') {
            return '';
        }

        const normalized = raw.replace(',', '.');

        if (/^\d+(\.\d+)?$/.test(normalized)) {
            return String(Math.floor(Number(normalized)));
        }

        return raw.replace(/\D/g, '');
    };

    const render = () => {
        const rows = mode === 'number'
            ? (integerNumberMode ? integerNumberRows : decimalNumberRows)
            : textRows;

        title.textContent = mode === 'number' ? 'Teclado numerico' : 'Teclado de texto';
        keyboard.classList.toggle('is-number-mode', mode === 'number');
        grid.innerHTML = '';

        rows.forEach((row) => {
            const rowElement = document.createElement('div');
            rowElement.className = 'admin-touch-keyboard-row';

            row.forEach((key) => {
                const button = document.createElement('button');
                const isAction = Object.prototype.hasOwnProperty.call(keyLabels, key);
                const value = shift && key.length === 1 && /[a-zñ]/i.test(key) ? key.toUpperCase() : key;

                button.type = 'button';
                button.className = 'admin-touch-key';
                button.dataset.touchKey = key;
                button.textContent = isAction ? keyLabels[key] : value;

                if (isAction) {
                    button.classList.add('is-action');
                }

                if (key === 'shift' && shift) {
                    button.classList.add('is-active');
                }

                if (['space', 'enter', 'backspace', 'clear', 'close'].includes(key)) {
                    button.dataset.size = key === 'space' ? 'space' : 'wide';
                }

                rowElement.appendChild(button);
            });

            grid.appendChild(rowElement);
        });
    };

    const focusActiveField = () => {
        if (!activeField) {
            return;
        }

        activeField.focus({ preventScroll: true });
    };

    const getSelection = () => {
        if (!activeField) {
            return [0, 0];
        }

        try {
            const valueLength = activeField.value.length;

            return [
                activeField.selectionStart ?? valueLength,
                activeField.selectionEnd ?? valueLength,
            ];
        } catch {
            const valueLength = activeField.value.length;

            return [valueLength, valueLength];
        }
    };

    const setSelection = (position) => {
        if (!activeField || typeof activeField.setSelectionRange !== 'function') {
            return;
        }

        try {
            activeField.setSelectionRange(position, position);
        } catch {
            // Number inputs in some browsers do not expose selection ranges.
        }
    };

    const notifyField = () => {
        if (!activeField) {
            return;
        }

        activeField.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const replaceFieldValue = (nextValue, caretPosition = nextValue.length) => {
        if (!activeField) {
            return;
        }

        activeField.value = nextValue;
        setSelection(caretPosition);
        notifyField();
        updatePreview();
        revealActiveField();
    };

    const prepareFieldForKeyboard = (field) => {
        if (field instanceof HTMLInputElement && field.type === 'number') {
            field.dataset.touchKeyboardOriginalType = 'number';
            field.type = 'text';
        }

        field.setAttribute('autocomplete', 'off');
        field.setAttribute('autocorrect', 'off');
        field.setAttribute('spellcheck', 'false');
        field.setAttribute('inputmode', 'none');
    };

    const restoreFieldAfterKeyboard = (field) => {
        if (!(field instanceof HTMLInputElement) || !field.dataset.touchKeyboardOriginalType) {
            return;
        }

        field.type = field.dataset.touchKeyboardOriginalType;
        delete field.dataset.touchKeyboardOriginalType;
    };

    const insertText = (text) => {
        if (!activeField) {
            return;
        }

        const currentValue = activeField.value;
        const [start, end] = getSelection();
        const nextValue = `${currentValue.slice(0, start)}${text}${currentValue.slice(end)}`;

        replaceFieldValue(nextValue, start + text.length);
    };

    const insertNumberText = (text) => {
        if (!activeField) {
            return;
        }

        const currentValue = activeField.value;
        const [start, end] = getSelection();

        if (integerNumberMode && text === '.') {
            return;
        }

        if (text === '.' && currentValue.includes('.')) {
            return;
        }

        if (text === '-' && (currentValue.includes('-') || start !== 0)) {
            return;
        }

        const nextValue = `${currentValue.slice(0, start)}${text}${currentValue.slice(end)}`;

        if (integerNumberMode && !/^\d*$/.test(nextValue)) {
            return;
        }

        if (!integerNumberMode && !/^-?\d*(\.\d*)?$/.test(nextValue)) {
            return;
        }

        replaceFieldValue(nextValue, start + text.length);
    };

    const backspace = () => {
        if (!activeField) {
            return;
        }

        const currentValue = activeField.value;
        const [start, end] = getSelection();

        if (start !== end) {
            replaceFieldValue(`${currentValue.slice(0, start)}${currentValue.slice(end)}`, start);
            return;
        }

        if (start === 0) {
            return;
        }

        replaceFieldValue(`${currentValue.slice(0, start - 1)}${currentValue.slice(start)}`, start - 1);
    };

    const closeKeyboard = () => {
        if (activeField) {
            activeField.dispatchEvent(new Event('change', { bubbles: true }));
            restoreFieldAfterKeyboard(activeField);
        }

        activeField = null;
        keyboard.classList.add('is-hidden');
        launcher.classList.remove('is-hidden');
        syncKeyboardSpace();
        updatePreview();
    };

    const refreshKeyboard = () => {
        document.body.classList.toggle('has-purchase-footer', Boolean(document.querySelector('[data-purchase-footer]')));
        syncKeyboardSpace();
        revealActiveField();
    };

    const disableKeyboard = () => {
        closeKeyboard();
        launcher.classList.add('is-hidden');
        document.body.classList.remove('has-purchase-footer');
    };

    const showForField = (field) => {
        if (!isEditable(field)) {
            closeKeyboard();
            return;
        }

        if (activeField && activeField !== field) {
            restoreFieldAfterKeyboard(activeField);
        }

        const nextMode = looksNumeric(field) ? 'number' : 'text';
        const nextIntegerNumberMode = looksInteger(field);

        prepareFieldForKeyboard(field);
        activeField = field;
        mode = nextMode;
        integerNumberMode = nextIntegerNumberMode;
        shift = false;

        if (integerNumberMode) {
            const normalized = normalizeIntegerValue(activeField.value);

            if (activeField.value !== normalized) {
                activeField.value = normalized;
                activeField.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }

        render();
        keyboard.classList.remove('is-hidden');
        launcher.classList.add('is-hidden');
        syncKeyboardSpace();
        updatePreview();
        revealActiveField();
    };

    const showFromEventTarget = (target) => {
        const field = target?.closest?.('input, textarea');

        if (!field || keyboard.contains(field) || launcher.contains(field)) {
            return;
        }

        showForField(field);
    };

    const handleKey = (key) => {
        if (!activeField) {
            return;
        }

        focusActiveField();

        if (key === 'close' || key === 'enter') {
            closeKeyboard();
            return;
        }

        if (key === 'clear') {
            replaceFieldValue('', 0);
            updatePreview();
            revealActiveField();
            return;
        }

        if (key === 'backspace') {
            backspace();
            updatePreview();
            revealActiveField();
            return;
        }

        if (key === 'numbers') {
            mode = 'number';
            render();
            syncKeyboardSpace();
            revealActiveField();
            return;
        }

        if (key === 'abc') {
            mode = 'text';
            render();
            syncKeyboardSpace();
            revealActiveField();
            return;
        }

        if (key === 'shift') {
            shift = !shift;
            render();
            return;
        }

        if (key === 'space') {
            insertText(' ');
            updatePreview();
            revealActiveField();
            return;
        }

        if (mode === 'number') {
            insertNumberText(key);
            updatePreview();
            revealActiveField();
            return;
        }

        insertText(shift && /[a-zñ]/i.test(key) ? key.toUpperCase() : key);

        if (shift) {
            shift = false;
            render();
        }
    };

    keyboard.addEventListener('pointerdown', (event) => {
        event.preventDefault();
    });

    keyboard.addEventListener('click', (event) => {
        const button = event.target.closest('[data-touch-key]');

        if (!button) {
            return;
        }

        handleKey(button.dataset.touchKey);
    });

    launcher.addEventListener('click', () => {
        const focusedField = isEditable(document.activeElement) ? document.activeElement : null;
        const firstField = focusedField || document.querySelector(editableSelector);

        if (firstField) {
            firstField.focus({ preventScroll: true });
            showForField(firstField);
        }
    });

    document.addEventListener('focusin', (event) => {
        if (keyboard.contains(event.target)) {
            return;
        }

        showForField(event.target);
    });

    document.addEventListener('pointerup', (event) => {
        showFromEventTarget(event.target);
    });

    document.addEventListener('click', (event) => {
        showFromEventTarget(event.target);
    });

    document.addEventListener('input', (event) => {
        const field = event.target;

        if (field === activeField) {
            updatePreview();
            revealActiveField();
        }

        if (!isEditable(field) || !looksInteger(field)) {
            return;
        }

        const normalized = normalizeIntegerValue(field.value);

        if (field.value !== normalized) {
            field.value = normalized;
        }
    });

    document.addEventListener('pointerdown', (event) => {
        const target = event.target;

        if (keyboard.contains(target) || launcher.contains(target) || isEditable(target)) {
            return;
        }

        closeKeyboard();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !keyboard.classList.contains('is-hidden')) {
            closeKeyboard();
        }
    });

    window.addEventListener('resize', () => {
        syncKeyboardSpace();
        revealActiveField();
    });

    document.addEventListener('livewire:navigating', closeKeyboard);
    window.addEventListener('pagehide', closeKeyboard);

    appState.touchKeyboard = {
        close: closeKeyboard,
        disable: disableKeyboard,
        refresh: refreshKeyboard,
        reveal: revealActiveField,
    };
};

const setupDeviceMonitor = () => {
    appState.deviceMonitor?.stop?.();
    appState.deviceMonitor = null;

    const heartbeatUrl = document.querySelector('meta[name="device-monitor-heartbeat-url"]')?.content;

    if (!heartbeatUrl) {
        return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const statusUrl = document.querySelector('meta[name="device-monitor-status-url"]')?.content || '';
    const storageKey = 'restaurante_demo.device.monitor';
    const path = window.location.pathname;
    const role = document.body.classList.contains('admin-page') ? 'ADMINISTRACION' : '';

    const detectType = () => {
        if (path.includes('/cocina')) return 'COCINA';
        if (path.includes('/barra')) return 'BARRA';
        if (path.includes('/caja')) return 'CAJA';
        if (path.includes('/mesero')) return 'TABLETA';
        if (path.includes('/admin')) return 'ADMINISTRACION';

        return role || 'TABLETA';
    };

    const detectScreen = () => {
        if (path.includes('/cocina')) return 'Pantalla cocina';
        if (path.includes('/barra')) return 'Pantalla barra';
        if (path.includes('/caja')) return 'Caja';
        if (path.includes('/servicio-rapido')) return 'Servicio rapido';
        if (path.includes('/mesero')) return 'Tableta mesero';
        if (path.includes('/admin')) return 'Administracion';

        return document.title || 'Pantalla';
    };

    const readDevice = () => {
        try {
            const current = JSON.parse(localStorage.getItem(storageKey) || '{}');

            if (current.codigo) {
                return current;
            }
        } catch {
            // Ignore corrupt local storage.
        }

        const suffix = Math.random().toString(36).slice(2, 8).toUpperCase();
        const device = {
            codigo: `${detectType()}-${suffix}`,
            nombre: `${detectScreen()} ${suffix}`,
        };
        localStorage.setItem(storageKey, JSON.stringify(device));

        return device;
    };

    const device = readDevice();
    const badge = document.createElement('div');
    badge.dataset.connectionBadge = '1';
    badge.className = 'fixed bottom-3 right-3 z-[140] hidden rounded-full border px-3 py-2 text-xs font-black shadow-[0_16px_36px_rgba(15,23,42,0.22)]';
    document.body.appendChild(badge);

    const setBadge = (state, text) => {
        badge.textContent = text;
        badge.className = 'fixed bottom-3 right-3 z-[140] rounded-full border px-3 py-2 text-xs font-black shadow-[0_16px_36px_rgba(15,23,42,0.22)]';

        if (state === 'ok') {
            badge.classList.add('hidden', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-700');
            return;
        }

        if (state === 'slow') {
            badge.classList.add('border-amber-200', 'bg-amber-50', 'text-amber-800');
            return;
        }

        badge.classList.add('border-red-200', 'bg-red-50', 'text-red-700');
    };

    const payloadBase = () => ({
        codigo: device.codigo,
        nombre: device.nombre,
        tipo: detectType(),
        pantalla: detectScreen(),
        online: navigator.onLine,
        url: window.location.pathname,
    });

    const sendHeartbeat = async () => {
        const startedAt = performance.now();

        if (!navigator.onLine) {
            setBadge('error', 'Sin red local');
            return;
        }

        try {
            const response = await fetch(heartbeatUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    ...payloadBase(),
                    latencia_ms: Math.round(performance.now() - startedAt),
                }),
            });

            const elapsed = Math.round(performance.now() - startedAt);

            if (!response.ok) {
                setBadge('error', 'Servidor sin respuesta');
                return;
            }

            setBadge(elapsed > 2500 ? 'slow' : 'ok', elapsed > 2500 ? `Servidor lento ${elapsed} ms` : 'Servidor conectado');
        } catch {
            setBadge('error', 'Sin conexion al servidor');
        }
    };

    const renderStatusPanel = async () => {
        const panel = document.querySelector('[data-device-monitor-panel]');

        if (!panel || !statusUrl) {
            return;
        }

        try {
            const response = await fetch(statusUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
            const deviceRows = (data.dispositivos || []).map((item) => {
                const tone = item.estado === 'EN_LINEA'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-100'
                    : item.estado === 'LENTO'
                        ? 'bg-amber-50 text-amber-700 border-amber-100'
                        : item.estado === 'MANTENIMIENTO'
                            ? 'bg-slate-100 text-slate-600 border-slate-200'
                            : 'bg-red-50 text-red-700 border-red-100';
                const ping = item.segundos_desde_ping === null ? 'Sin ping' : `Hace ${item.segundos_desde_ping}s`;

                return `
                    <article class="rounded-xl border border-[#d9e5f3] bg-white p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="break-words text-sm font-black text-[#10264a]">${escapeHtml(item.nombre)}</div>
                                <div class="mt-1 break-words text-xs font-bold text-[#64748B]">${escapeHtml(item.tipo)} · ${escapeHtml(item.pantalla || '-')} · ${escapeHtml(item.ip || 'sin ip')}</div>
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-1 text-[11px] font-black ${tone}">${escapeHtml(item.estado)}</span>
                        </div>
                        <div class="mt-2 text-xs font-bold text-[#64748B]">${escapeHtml(ping)}${item.latencia_ms ? ` · ${escapeHtml(item.latencia_ms)} ms` : ''}</div>
                    </article>
                `;
            }).join('');
            const printerRows = (data.impresoras || []).map((item) => {
                const tone = item.estado === 'EN_LINEA'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-100'
                    : item.estado === 'SIN_CONEXION'
                        ? 'bg-red-50 text-red-700 border-red-100'
                        : 'bg-amber-50 text-amber-700 border-amber-100';

                return `
                    <article class="rounded-xl border border-[#d9e5f3] bg-white p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="break-words text-sm font-black text-[#10264a]">${escapeHtml(item.nombre)}</div>
                                <div class="mt-1 break-words text-xs font-bold text-[#64748B]">${escapeHtml(item.tipo)} · ${escapeHtml(item.area || '-')} · ${escapeHtml(item.ip || 'sin ip')}</div>
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-1 text-[11px] font-black ${tone}">${escapeHtml(item.estado)}</span>
                        </div>
                        <div class="mt-2 text-xs font-bold text-[#64748B]">${escapeHtml(item.detalle || '')}</div>
                    </article>
                `;
            }).join('');

            panel.innerHTML = `
                <div class="grid gap-3 lg:grid-cols-[1fr_1fr]">
                    <section>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h2 class="text-sm font-black uppercase tracking-wide text-[#31527f]">Pantallas y tabletas</h2>
                            <span class="rounded-full bg-[#edf4ff] px-3 py-1 text-xs font-black text-[#154a9a]">${data.resumen.en_linea}/${data.resumen.total} en linea</span>
                        </div>
                        <div class="grid gap-2">${deviceRows || '<div class="rounded-xl border border-dashed border-[#d9e5f3] bg-white p-4 text-sm font-bold text-[#64748B]">Sin dispositivos registrados.</div>'}</div>
                    </section>
                    <section>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h2 class="text-sm font-black uppercase tracking-wide text-[#31527f]">Impresoras</h2>
                            <span class="rounded-full bg-[#fff7df] px-3 py-1 text-xs font-black text-[#9a5b11]">Revision cada 15s</span>
                        </div>
                        <div class="grid gap-2">${printerRows || '<div class="rounded-xl border border-dashed border-[#d9e5f3] bg-white p-4 text-sm font-bold text-[#64748B]">Configura impresoras en Sistema > Impresoras.</div>'}</div>
                    </section>
                </div>
            `;
        } catch {
            return;
        }
    };

    const onlineHandler = () => sendHeartbeat();
    const offlineHandler = () => setBadge('error', 'Sin red local');
    const heartbeatInterval = window.setInterval(sendHeartbeat, 10000);
    let statusInterval = null;

    window.addEventListener('online', onlineHandler);
    window.addEventListener('offline', offlineHandler);
    sendHeartbeat();

    if (statusUrl) {
        renderStatusPanel();
        statusInterval = window.setInterval(renderStatusPanel, 15000);
    }

    appState.deviceMonitor = {
        stop: () => {
            window.removeEventListener('online', onlineHandler);
            window.removeEventListener('offline', offlineHandler);
            window.clearInterval(heartbeatInterval);

            if (statusInterval) {
                window.clearInterval(statusInterval);
            }

            badge.remove();
        },
    };
};

const setupCriticalForms = () => {
    document.querySelectorAll('form[data-critical-form]').forEach((form) => {
        if (form.dataset.criticalFormBound === '1') {
            return;
        }

        form.dataset.criticalFormBound = '1';

        const uuidInput = form.querySelector('input[name="request_uuid"]');
        const submitButtons = Array.from(form.querySelectorAll('button[type="submit"], button:not([type])'));
        let submitting = false;

        const createUuid = () => {
            if (window.crypto?.randomUUID) {
                return window.crypto.randomUUID();
            }

            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
                const value = Math.floor(Math.random() * 16);
                const resolved = char === 'x' ? value : ((value & 0x3) | 0x8);

                return resolved.toString(16);
            });
        };

        const ensureUuid = () => {
            if (uuidInput && !uuidInput.value) {
                uuidInput.value = createUuid();
            }
        };

        const lockForm = () => {
            submitButtons.forEach((button) => {
                button.dataset.originalText = button.dataset.originalText || button.textContent.trim();
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
                button.textContent = 'Procesando...';
            });
        };

        ensureUuid();

        form.addEventListener('input', ensureUuid);
        form.addEventListener('change', ensureUuid);

        form.addEventListener('submit', (event) => {
            ensureUuid();

            if (submitting) {
                event.preventDefault();
                return;
            }

            submitting = true;
            lockForm();
        });
    });
};

const setupWindowControls = () => {
    const moduleControls = document.querySelector('[data-module-window-controls]');
    const moduleTarget = document.querySelector(moduleControls?.dataset.moduleWindowTarget || '.admin-stage');
    const fullscreenTarget = document.querySelector(moduleControls?.dataset.moduleWindowFullscreenTarget || '.admin-layout');
    const minimizeButton = moduleControls?.querySelector('[data-module-window-minimize]');
    const expandButton = moduleControls?.querySelector('[data-module-window-expand]');

    const syncModuleState = () => {
        const isCollapsed = document.body.classList.contains('admin-module-collapsed');
        const isExpanded = document.body.classList.contains('admin-module-expanded')
            || document.fullscreenElement === fullscreenTarget;

        minimizeButton?.setAttribute('aria-label', isCollapsed ? 'Restaurar modulo' : 'Contraer modulo');
        minimizeButton?.setAttribute('title', isCollapsed ? 'Restaurar' : 'Contraer');
        minimizeButton?.classList.toggle('is-active', isCollapsed);
        expandButton?.setAttribute('aria-label', isExpanded ? 'Restaurar modulo' : 'Agrandar modulo');
        expandButton?.setAttribute('title', isExpanded ? 'Restaurar' : 'Agrandar');
        expandButton?.classList.toggle('is-active', isExpanded);
    };

    if (minimizeButton && minimizeButton.dataset.windowControlBound !== '1') {
        minimizeButton.dataset.windowControlBound = '1';
        minimizeButton.addEventListener('click', () => {
            document.body.classList.toggle('admin-module-collapsed');
            syncModuleState();
        });
    }

    if (expandButton && expandButton.dataset.windowControlBound !== '1') {
        expandButton.dataset.windowControlBound = '1';
        expandButton.addEventListener('click', async () => {
            const isFullscreen = document.fullscreenElement === fullscreenTarget;

            try {
                if (isFullscreen) {
                    await document.exitFullscreen();
                    document.body.classList.remove('admin-module-expanded');
                } else if (fullscreenTarget?.requestFullscreen) {
                    document.body.classList.add('admin-module-expanded');
                    await fullscreenTarget.requestFullscreen();
                } else {
                    document.body.classList.toggle('admin-module-expanded');
                }
            } catch {
                document.body.classList.toggle('admin-module-expanded');
            }

            syncModuleState();
        });
    }

    if (moduleTarget && moduleTarget.dataset.windowControlPlaceholder !== '1') {
        moduleTarget.dataset.windowControlPlaceholder = '1';
        const placeholder = document.createElement('div');
        placeholder.className = 'admin-module-collapsed-placeholder';
        placeholder.textContent = 'Modulo contraido. Usa Restaurar para volver al area de trabajo.';
        moduleTarget.before(placeholder);
    }

    if (!appState.windowControlsFullscreenBound) {
        appState.windowControlsFullscreenBound = true;
        document.addEventListener('fullscreenchange', () => {
            document.body.classList.toggle('admin-module-expanded', document.fullscreenElement === fullscreenTarget);
            syncModuleState();
        });
    }

    syncModuleState();

    document.querySelectorAll('[data-window-modal]').forEach((modal) => {
        if (modal.dataset.windowModalBound === '1') {
            return;
        }

        modal.dataset.windowModalBound = '1';
        const panel = modal.querySelector('[data-window-modal-panel]') || modal.querySelector('form, section, article, [role="dialog"]');
        const minimize = modal.querySelector('[data-modal-window-minimize]');
        const maximize = modal.querySelector('[data-modal-window-maximize]');
        const close = modal.querySelector('[data-modal-window-close]');

        const syncModalState = () => {
            const isCollapsed = modal.classList.contains('is-window-modal-collapsed');
            const isMaximized = modal.classList.contains('is-window-modal-maximized');

            minimize?.setAttribute('aria-label', isCollapsed ? 'Restaurar modal' : 'Contraer modal');
            minimize?.setAttribute('title', isCollapsed ? 'Restaurar modal' : 'Contraer modal');
            minimize?.classList.toggle('is-active', isCollapsed);
            maximize?.setAttribute('aria-label', isMaximized ? 'Restaurar modal' : 'Agrandar modal');
            maximize?.setAttribute('title', isMaximized ? 'Restaurar modal' : 'Agrandar modal');
            maximize?.classList.toggle('is-active', isMaximized);
        };

        minimize?.addEventListener('click', () => {
            modal.classList.toggle('is-window-modal-collapsed');
            modal.classList.remove('is-window-modal-maximized');
            syncModalState();
        });

        maximize?.addEventListener('click', () => {
            modal.classList.toggle('is-window-modal-maximized');
            modal.classList.remove('is-window-modal-collapsed');
            syncModalState();
        });

        close?.addEventListener('click', () => {
            const targetSelector = close.dataset.windowModalCloseTarget;
            const target = targetSelector ? modal.querySelector(targetSelector) || document.querySelector(targetSelector) : null;

            modal.classList.remove('is-window-modal-collapsed', 'is-window-modal-maximized');

            if (target) {
                target.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
            } else if (modal instanceof HTMLDialogElement) {
                modal.close();
            } else {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
            }

            if (panel) {
                panel.scrollTop = panel.scrollTop;
            }
        });

        syncModalState();
    });
};

const initializeInterface = () => {
    runModule('PWA', setupPwaServiceWorker);
    runModule('sidebar', setupAdminSidebar);
    runModule('controles de ventana', setupWindowControls);
    runModule('selector de mesas', setupMesaSwitcher);
    runModule('formularios criticos', setupCriticalForms);
    runModule('confirmaciones', setupPrettyConfirm);
    runModule('teclado tactil', setupAdminTouchKeyboard);
    runModule('monitor de conexion', setupDeviceMonitor);
    window.setTimeout(() => setupEchoSafely(), 0);
};

const closeTransientInterface = () => {
    appState.touchKeyboard?.close?.();
};

const bindLifecycleEvents = () => {
    if (appState.lifecycleBound) {
        return;
    }

    appState.lifecycleBound = true;
    document.addEventListener('livewire:navigating', closeTransientInterface);
    document.addEventListener('livewire:navigated', initializeInterface);
};

bindLifecycleEvents();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeInterface, { once: true });
} else {
    initializeInterface();
}

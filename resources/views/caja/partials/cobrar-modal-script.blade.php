<script>
    window.initWorkspaceCashPayment = function (scope) {
        const root = scope || document;
        const form = root.querySelector('#cash-payment-form');

        if (!form || form.dataset.bound === '1') return;
        form.dataset.bound = '1';

        const receivedInput = root.querySelector('#received-input');
        const mixedCashInput = root.querySelector('#mixed-cash-input');
        const paymentAmount = root.querySelector('#payment-amount');
        const paymentMethod0 = root.querySelector('#payment-method-0');
        const paymentReference0 = root.querySelector('#payment-reference-0');
        const paymentAuthorization0 = root.querySelector('#payment-authorization-0');
        const paymentMethod1 = root.querySelector('#payment-method-1');
        const paymentAmount1 = root.querySelector('#payment-amount-1');
        const paymentReceived1 = root.querySelector('#payment-received-1');
        const paymentReference1 = root.querySelector('#payment-reference-1');
        const paymentAuthorization1 = root.querySelector('#payment-authorization-1');
        const visibleReference = root.querySelector('#reference-input-visible');
        const dueOutput = root.querySelector('#due-output');
        const changeOutput = root.querySelector('#change-output');
        const transferOutput = root.querySelector('#transfer-output');
        const transferTimeOutput = root.querySelector('#transfer-time-output');
        const mixedTransferOutput = root.querySelector('#mixed-transfer-output');
        const mixedTransferTimeOutput = root.querySelector('#mixed-transfer-time-output');
        const chargeButtonAmount = root.querySelector('#charge-button-amount');
        const modeButtons = Array.from(root.querySelectorAll('[data-payment-mode]'));
        const sections = Array.from(root.querySelectorAll('.payment-section'));
        const subtotal = Number(form.dataset.subtotal || 0);
        const paid = Number(form.dataset.paid || 0);
        const methodCash = form.dataset.methodCash || '';
        const methodTransfer = form.dataset.methodTransfer || methodCash;
        const methodCourtesy = form.dataset.methodCourtesy || methodCash;
        let mode = 'cash';

        const money = (value) => new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(Number(value || 0));
        const due = () => Math.max(0, subtotal - paid);

        const updateSections = () => {
            sections.forEach((section) => {
                const key = section.dataset.section || '';
                const visible = (mode === 'cash' && ['cash', 'cash-change'].includes(key))
                    || (mode === 'transfer' && key === 'transfer')
                    || (mode === 'mixed' && key === 'mixed');
                section.classList.toggle('hidden', !visible);
            });

            modeButtons.forEach((button) => {
                const active = button.dataset.paymentMode === mode;
                button.classList.toggle('bg-[#154a9a]', active);
                button.classList.toggle('text-white', active);
                button.classList.toggle('border-[#154a9a]', active);
                button.classList.toggle('bg-white', !active);
                button.classList.toggle('text-[#154a9a]', !active);
                button.classList.toggle('border-[#d9e5f3]', !active);
            });
        };

        const updatePayment = () => {
            const totalDue = due();
            const received = Number(receivedInput?.value || 0);
            const mixedCash = Number(mixedCashInput?.value || 0);
            const transfer = Math.max(0, totalDue - mixedCash);
            const reference = visibleReference?.value || '';
            const now = new Date().toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' });

            if (dueOutput) dueOutput.textContent = money(totalDue);
            if (chargeButtonAmount) chargeButtonAmount.textContent = money(totalDue);
            if (paymentReference0) paymentReference0.value = reference;
            if (paymentAuthorization0) paymentAuthorization0.value = reference;
            if (paymentReference1) paymentReference1.value = reference;
            if (paymentAuthorization1) paymentAuthorization1.value = reference;

            paymentAmount1.value = '';
            paymentMethod1.value = '';
            paymentReceived1.value = '';

            if (mode === 'transfer') {
                paymentMethod0.value = methodTransfer;
                paymentAmount.value = totalDue.toFixed(2);
                receivedInput.required = false;
                if (transferOutput) transferOutput.textContent = money(totalDue);
                if (transferTimeOutput) transferTimeOutput.textContent = now;
            } else if (mode === 'mixed') {
                paymentMethod0.value = methodCash;
                paymentAmount.value = Math.min(totalDue, mixedCash).toFixed(2);
                paymentMethod1.value = methodTransfer;
                paymentAmount1.value = transfer.toFixed(2);
                paymentReceived1.value = transfer.toFixed(2);
                receivedInput.required = false;
                if (mixedTransferOutput) mixedTransferOutput.textContent = money(transfer);
                if (mixedTransferTimeOutput) mixedTransferTimeOutput.textContent = now;
            } else if (mode === 'courtesy') {
                paymentMethod0.value = methodCourtesy;
                paymentAmount.value = totalDue.toFixed(2);
                receivedInput.required = false;
            } else {
                paymentMethod0.value = methodCash;
                paymentAmount.value = totalDue.toFixed(2);
                receivedInput.required = true;
                if (changeOutput) changeOutput.textContent = money(Math.max(0, received - totalDue));
            }

            updateSections();
        };

        modeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                mode = button.dataset.paymentMode || 'cash';
                updatePayment();
                if (mode === 'cash') receivedInput?.focus();
                if (mode === 'mixed') mixedCashInput?.focus();
            });
        });

        [receivedInput, mixedCashInput, visibleReference].forEach((input) => input?.addEventListener('input', updatePayment));

        form.querySelector('[data-request-uuid]').value = crypto.randomUUID();
        updatePayment();
    };

    window.initWorkspaceCashPayment(document.currentScript.closest('[data-modal-fragment]') || document);
</script>

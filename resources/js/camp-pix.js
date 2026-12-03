const code = document.querySelector('#pix-code');
if (code) {
    const feedback = document.querySelector('[data-copy-feedback]');
    const selectCode = () => {
        code.hidden = false;
        code.focus();
        code.select();
        feedback.textContent = 'Código selecionado. Use a opção Copiar do seu dispositivo.';
    };
    document.querySelector('[data-show-qr]').addEventListener('click', async () => {
        const panel = document.querySelector('[data-confirmation-qr]');
        if (panel) {
            panel.hidden = !panel.hidden;
            const toggle = document.querySelector('[data-show-qr]');
            toggle.setAttribute('aria-expanded', String(!panel.hidden));
            toggle.querySelector('span').textContent = panel.hidden ? 'Ver QR Code' : 'Ocultar QR Code';
            if (panel.hidden) return;
        }
        try {
            const { default: QRCode } = await import('qrcode');
            await QRCode.toCanvas(document.querySelector('.camp-qr'), code.value, { width: 260, margin: 4 });
        } catch {
            selectCode();
        }
    });
    const copy = document.querySelector('[data-copy-pix]');
    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(code.value);
            copy.textContent = 'Código copiado ✓';
            feedback.textContent = 'Código Pix copiado.';
        } catch {
            selectCode();
        }
    });
}

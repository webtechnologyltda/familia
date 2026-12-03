import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);
gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    gsap.from('.sun-rays path', { opacity: 0, scale: .4, transformOrigin: 'center', duration: .4, stagger: .09 });

    const story = gsap.timeline({
        scrollTrigger: { trigger: '.camp-story', start: 'top 85%', once: true },
        defaults: { ease: 'power2.out' },
    });
    story.from('.camp-story-photo img', { scale: 1.07, duration: 1.1 })
        .from('.camp-story h2, .camp-devotion, .camp-story blockquote', {
            y: 14, opacity: .75, duration: .65, stagger: .12, clearProps: 'transform,opacity',
        }, 0);

    for (const [selector, trigger] of [['.hero-trail', null], ['.camp-register-head', '.camp-register-head']]) {
        const mask = document.querySelector(selector + ' .camp-mask');
        const length = document.querySelector(mask.getAttribute('href')).getTotalLength();
        gsap.fromTo(mask, { strokeDasharray: length, strokeDashoffset: length }, {
            strokeDashoffset: 0, duration: .7, ease: 'power1.inOut',
            scrollTrigger: trigger ? { trigger, start: 'top 95%', once: true } : undefined,
        });
    }
});

// Keep the current photo painted until the responsive source for its successor is decoded.
gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    const frame = document.querySelector('.camp-hero-photos');
    const first = frame.querySelector('picture');
    const photos = [first, ...frame.querySelector('template').content.querySelectorAll('picture')];
    let current = first;
    let index = 0;
    let stopped = false;
    let timer;
    let fade;

    async function advance() {
        if (stopped) return;
        const bounds = frame.getBoundingClientRect();
        if (!document.hidden && bounds.bottom > 0 && bounds.top < innerHeight) {
            index = (index + 1) % photos.length;
            const next = photos[index].cloneNode(true);
            next.style.opacity = '0';
            next.setAttribute('aria-hidden', 'true');
            frame.append(next);
            try {
                await next.querySelector('img').decode();
                if (stopped) return;
                fade = gsap.to(next, {
                    opacity: 1, duration: 1, ease: 'sine.inOut',
                    onComplete() {
                        current.remove();
                        current = next;
                        current.removeAttribute('aria-hidden');
                        timer = setTimeout(advance, 5000);
                    },
                });
                return;
            } catch {
                next.remove();
            }
        }
        if (!stopped) timer = setTimeout(advance, 5000);
    }

    timer = setTimeout(advance, 5000);
    return () => {
        stopped = true;
        clearTimeout(timer);
        fade?.kill();
        frame.querySelectorAll('picture').forEach(photo => photo.remove());
        frame.prepend(first);
    };
});

const menu = document.querySelector('.camp-mobile-menu');
menu.querySelector('nav').addEventListener('click', () => { menu.open = false; });
menu.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});

const form = document.querySelector('.camp-form');
let currentPanel = form.querySelector('.fi-sc-wizard-step.fi-active');
new MutationObserver(() => {
    const active = form.querySelector('.fi-sc-wizard-step.fi-active');
    if (currentPanel?.isConnected && active && currentPanel !== active) {
        active.querySelector('.camp-step-heading')?.focus();
    }
    currentPanel = active;
}).observe(form, { attributes: true, attributeFilter: ['class'], subtree: true, childList: true });

window.addEventListener('form-validation-error', () => {
    requestAnimationFrame(() => {
        const error = form.querySelector('.fi-active [data-validation-error]');
        const field = error?.closest('[data-field-wrapper]');
        field?.querySelector('input:not([type="hidden"]), select, textarea, button')?.focus();
    });
});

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
        try {
            const { default: QRCode } = await import('qrcode');
            await QRCode.toCanvas(document.querySelector('.camp-qr'), code.value, { width: 260, margin: 4 });
        } catch {
            selectCode();
        }
    }, { once: true });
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

document.querySelector('.camp-form').addEventListener('click', (event) => {
    if (event.target.closest('a[href="#pagamento"]')) {
        const toggle = document.querySelector('.payment-toggle');
        if (toggle.offsetWidth && toggle.getAttribute('aria-expanded') !== 'true') toggle.click();
    }
});

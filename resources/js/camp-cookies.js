const panel = document.querySelector('[data-cookie-panel]');
const preferences = document.querySelector('[data-cookie-preferences]');
const cookieName = 'camp_cookie_consent';
const maxAge = 180 * 24 * 60 * 60;
const secure = location.protocol === 'https:' ? '; Secure' : '';

function readChoice() {
    return document.cookie.split('; ').find((cookie) => cookie.startsWith(cookieName + '='))?.split('=')[1];
}

function loadAnalytics(id) {
    window['ga-disable-' + id] = false;
    if (document.querySelector('[data-camp-analytics]')) return;

    window.dataLayer = window.dataLayer || [];
    function gtag() { window.dataLayer.push(arguments); }

    gtag('consent', 'default', {
        analytics_storage: 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
    });
    gtag('consent', 'update', { analytics_storage: 'granted' });
    gtag('js', new Date());
    gtag('config', id, {
        allow_google_signals: false,
        allow_ad_personalization_signals: false,
        cookie_domain: 'none',
        page_location: location.origin + location.pathname,
        page_referrer: document.referrer ? new URL(document.referrer).origin : '',
    });

    const script = document.createElement('script');
    script.async = true;
    script.dataset.campAnalytics = '';
    script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.append(script);
}

function clearAnalyticsCookies() {
    const domains = location.hostname.split('.').map((_, index, labels) => labels.slice(index).join('.'));
    for (const entry of document.cookie.split('; ')) {
        const name = entry.split('=')[0];
        if (name !== '_ga' && !name.startsWith('_ga_')) continue;

        const expired = name + '=; Max-Age=0; Path=/; SameSite=Lax' + secure;
        document.cookie = expired;
        for (const domain of domains) document.cookie = expired + '; Domain=' + domain;
    }
}

if (panel && preferences) {
    const id = panel.dataset.analyticsId;
    const choice = readChoice();
    panel.hidden = choice === 'essential' || choice === 'analytics';
    preferences.hidden = false;

    if (id && choice === 'analytics') loadAnalytics(id);

    preferences.addEventListener('click', () => {
        panel.hidden = false;
        panel.querySelector('h2').focus();
    });

    panel.addEventListener('click', (event) => {
        const selected = event.target.closest('[data-cookie-choice]')?.dataset.cookieChoice;
        if (!selected) return;

        document.cookie = cookieName + '=' + selected + '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax' + secure;

        if (selected === 'essential') {
            if (id) window['ga-disable-' + id] = true;
            clearAnalyticsCookies();
            // Start a fresh page without the Google tag after revoking consent.
            if (document.querySelector('[data-camp-analytics]')) location.reload();
        } else if (id) {
            loadAnalytics(id);
        }

        panel.hidden = true;
        preferences.focus();
    });
}

/**
 * Wayamba Provincial Treasury - Optimized High-Performance Interactive Frontend Script
 */

// 1. Language Selection Handler
function nwpSelectLang(lang, label, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    if (!lang) lang = 'si';

    // Save language cookie & localStorage
    document.cookie = `nwp_lang=${lang};path=/;max-age=${86400 * 30};SameSite=Lax`;
    try {
        localStorage.setItem('nwp_preferred_lang', lang);
    } catch(e){}

    // Update URL parameter and reload so PHP renders 100% clean language instantly
    const url = new URL(window.location.href);
    url.searchParams.set('lang', lang);

    // If at top or in hero section, or if hash was #section-home, clear hash so page doesn't scroll/jump
    if (window.scrollY < 200 || url.hash === '#section-home') {
        url.hash = '';
    }

    // Save current scroll position so page restores smoothly without unexpected jumping
    try {
        sessionStorage.setItem('nwp_lang_scroll_pos', window.scrollY.toString());
    } catch(e){}

    window.location.href = url.toString();
}

// ==========================================================================
// OPTIMIZED LIGHTWEIGHT DYNAMIC TRANSLATION (NON-BLOCKING)
// ==========================================================================
const NWP_TRANSLATION_CACHE_KEY = 'nwp_dynamic_trans_cache_v2';
let nwpMemTransCache = null;

function nwpGetTransCache() {
    if (nwpMemTransCache) return nwpMemTransCache;
    try {
        const raw = localStorage.getItem(NWP_TRANSLATION_CACHE_KEY);
        nwpMemTransCache = raw ? JSON.parse(raw) : {};
    } catch(e) {
        nwpMemTransCache = {};
    }
    return nwpMemTransCache;
}

function nwpSetTransCache(key, val) {
    try {
        const cache = nwpGetTransCache();
        cache[key] = val;
        localStorage.setItem(NWP_TRANSLATION_CACHE_KEY, JSON.stringify(cache));
    } catch(e){}
}

async function nwpTranslateText(text, targetLang, srcLang = 'auto') {
    if (!text || !text.trim()) return text;
    text = text.trim();

    const cacheKey = `${srcLang}_${targetLang}_${text}`;
    const cache = nwpGetTransCache();
    if (cache[cacheKey]) {
        return cache[cacheKey];
    }

    let translated = '';
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 4000);

    // 1. Google Translate GTX Public Endpoint
    try {
        const gtxUrl = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${srcLang}&tl=${targetLang}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(gtxUrl, { signal: controller.signal });
        clearTimeout(timeoutId);
        if (res.ok) {
            const data = await res.json();
            if (data && data[0]) {
                for (let i = 0; i < data[0].length; i++) {
                    if (data[0][i][0]) translated += data[0][i][0];
                }
                translated = translated.trim();
            }
        }
    } catch(e) {
        clearTimeout(timeoutId);
    }

    // 2. MyMemory Fallback if GTX failed or returned identical text
    if (!translated || translated === text) {
        try {
            const detectedSrc = srcLang === 'auto'
                ? (/[\u0D80-\u0DFF]/.test(text) ? 'si' : (/[\u0B80-\u0BFF]/.test(text) ? 'ta' : 'en'))
                : srcLang;
            if (detectedSrc !== targetLang) {
                const memUrl = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(text)}&langpair=${detectedSrc}|${targetLang}`;
                const res2 = await fetch(memUrl);
                if (res2.ok) {
                    const data2 = await res2.json();
                    const out2 = data2?.responseData?.translatedText?.trim() || '';
                    if (out2 && out2 !== text) translated = out2;
                }
            }
        } catch(e2) {}
    }

    if (translated && translated !== text) {
        nwpSetTransCache(cacheKey, translated);
        return translated;
    }

    return text;
}

// Auto-detect if current rendered text still needs translation
function nwpTextNeedsTranslation(currentText, targetLang) {
    if (!currentText || !currentText.trim()) return false;
    const text = currentText.trim();
    const hasSinhala = /[\u0D80-\u0DFF]/.test(text);
    const hasTamil   = /[\u0B80-\u0BFF]/.test(text);

    // If active language is Sinhala and text already has Sinhala, it is already translated!
    if (targetLang === 'si' && hasSinhala) return false;
    // If active language is Tamil and text already has Tamil, it is already translated!
    if (targetLang === 'ta' && hasTamil) return false;
    // If active language is English and text has neither Sinhala nor Tamil, it is already in English!
    if (targetLang === 'en' && !hasSinhala && !hasTamil) return false;

    // Otherwise, text needs translation to match target language
    if (targetLang === 'si' && !hasSinhala) return true;
    if (targetLang === 'ta' && !hasTamil) return true;
    if (targetLang === 'en' && (hasSinhala || hasTamil)) return true;
    return false;
}

// Low-priority background translation queue (Non-blocking)
let isTranslating = false;
async function nwpAutoTranslateDynamicElements() {
    if (isTranslating) return;
    const targetLang = document.documentElement.lang || 'si';

    const selector = [
        '.nwp-doc-title',
        '.nwp-doc-sub',
        '.nwp-dept-tag',
        '.featured-card-title',
        '[data-i18n-dynamic="true"]'
    ].join(', ');

    const elements = document.querySelectorAll(selector);
    const toTranslate = [];

    elements.forEach(el => {
        const currentText = el.textContent.trim();
        if (nwpTextNeedsTranslation(currentText, targetLang)) {
            toTranslate.push({ el, text: currentText });
        }
    });

    if (toTranslate.length === 0) return;

    isTranslating = true;
    // Process items in chunks of 2 with idle time to never block main thread
    for (let i = 0; i < toTranslate.length; i++) {
        const item = toTranslate[i];
        try {
            const translated = await nwpTranslateText(item.text, targetLang, 'auto');
            if (translated && translated !== item.text) {
                const badge = item.el.querySelector('.nwp-badge-new');
                item.el.textContent = translated;
                if (badge) {
                    item.el.appendChild(document.createTextNode(' '));
                    item.el.appendChild(badge);
                }
            }
        } catch(e){}
        // Yield to browser execution
        if (i % 2 === 0) {
            await new Promise(r => setTimeout(r, 60));
        }
    }
    isTranslating = false;
}

// Run translation gently once DOM is idle
if ('requestIdleCallback' in window) {
    window.requestIdleCallback(() => nwpAutoTranslateDynamicElements());
} else {
    setTimeout(nwpAutoTranslateDynamicElements, 400);
}

// Treasury Print Protected Download PIN Modal
let nwpPinCooldownTimer = null;

function nwpClearPinCooldown() {
    if (nwpPinCooldownTimer) {
        clearInterval(nwpPinCooldownTimer);
        nwpPinCooldownTimer = null;
    }
    const submitBtn = document.getElementById('nwpPinSubmitBtn');
    if (submitBtn) submitBtn.disabled = false;
}

function nwpStartPinCooldown(seconds, message) {
    nwpClearPinCooldown();
    const errEl = document.getElementById('nwpPinError');
    const submitBtn = document.getElementById('nwpPinSubmitBtn');
    const pinInput = document.getElementById('nwpPinInput');
    let remaining = parseInt(seconds, 10) || 0;
    if (remaining <= 0 || !errEl) return;

    const template = String(message || '').replace(String(remaining), '{sec}');
    if (submitBtn) submitBtn.disabled = true;

    const renderTick = () => {
        errEl.textContent = template.includes('{sec}')
            ? template.replace('{sec}', String(remaining))
            : `Please try again in ${remaining}s.`;
        errEl.classList.add('is-visible');
    };

    renderTick();
    nwpPinCooldownTimer = setInterval(() => {
        remaining -= 1;
        if (remaining <= 0) {
            nwpClearPinCooldown();
            errEl.textContent = '';
            errEl.classList.remove('is-visible');
            if (pinInput) pinInput.focus();
        } else {
            renderTick();
        }
    }, 1000);
}

function nwpOpenPinModal(el, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    nwpClearPinCooldown();
    const modal = document.getElementById('nwpPinModal');
    if (!modal) return false;

    const docId = el.getAttribute('data-doc-id') || '';
    const docTitle = el.getAttribute('data-doc-title') || '';
    const idInput = document.getElementById('nwpPinDocId');
    const titleEl = document.getElementById('nwpPinDocTitle');
    const pinInput = document.getElementById('nwpPinInput');
    const errEl = document.getElementById('nwpPinError');

    if (idInput) idInput.value = docId;
    if (titleEl) titleEl.textContent = docTitle;
    if (pinInput) {
        pinInput.value = '';
        pinInput.type = 'password';
    }
    const toggleBtn = document.getElementById('nwpPinToggleBtn');
    if (toggleBtn) {
        toggleBtn.classList.remove('is-shown');
        toggleBtn.setAttribute('aria-pressed', 'false');
        toggleBtn.setAttribute('aria-label', 'Show PIN');
    }
    if (errEl) {
        errEl.textContent = '';
        errEl.classList.remove('is-visible');
    }

    nwpSwitchDlMode('pin');
    nwpResetPublicOtpStep();

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    if (pinInput) {
        setTimeout(() => pinInput.focus(), 60);
    }
    return false;
}

function nwpSwitchDlMode(mode) {
    const isPub = (mode === 'public');
    const tabPin = document.getElementById('nwpModeTabPin');
    const tabPub = document.getElementById('nwpModeTabPublic');
    const panelPin = document.getElementById('nwpDlPanelPin');
    const panelPub = document.getElementById('nwpDlPanelPublic');
    if (tabPin) tabPin.classList.toggle('active', !isPub);
    if (tabPub) tabPub.classList.toggle('active', isPub);
    if (panelPin) panelPin.style.display = isPub ? 'none' : 'block';
    if (panelPub) panelPub.style.display = isPub ? 'block' : 'none';
}

let nwpPubOtpTimerId = null;

function nwpClearPublicOtpTimer() {
    if (nwpPubOtpTimerId) {
        clearInterval(nwpPubOtpTimerId);
        nwpPubOtpTimerId = null;
    }
}

function nwpStartPublicOtpTimer(seconds) {
    nwpClearPublicOtpTimer();
    let remaining = Math.max(0, parseInt(seconds, 10) || 300);
    const timerEl = document.getElementById('nwpPubOtpTimer');
    const cdEl = document.getElementById('nwpPubOtpCountdown');
    const verifyBtn = document.getElementById('nwpPubVerifyBtn');
    const otpInput = document.getElementById('nwpPubOtpInput');
    const resendBtn = document.getElementById('nwpPubResendBtn');
    const errEl = document.getElementById('nwpPubStep2Error');

    if (timerEl) timerEl.classList.remove('is-warning');
    if (verifyBtn) verifyBtn.disabled = false;
    if (otpInput) otpInput.disabled = false;
    if (resendBtn) resendBtn.style.display = 'none';

    const renderTick = () => {
        const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
        const secs = String(remaining % 60).padStart(2, '0');
        if (cdEl) cdEl.textContent = mins + ':' + secs;
        if (timerEl) timerEl.classList.toggle('is-warning', remaining <= 30);

        if (remaining <= 0) {
            nwpClearPublicOtpTimer();
            if (verifyBtn) verifyBtn.disabled = true;
            if (otpInput) otpInput.disabled = true;
            if (resendBtn) resendBtn.style.display = 'inline-block';
            if (errEl && timerEl) {
                errEl.textContent = timerEl.getAttribute('data-expired-msg') || 'OTP expired.';
                errEl.classList.add('is-visible');
            }
        }
    };

    renderTick();
    nwpPubOtpTimerId = setInterval(() => {
        remaining--;
        renderTick();
    }, 1000);
}

function nwpResetPublicOtpStep() {
    nwpClearPublicOtpTimer();
    const s1 = document.getElementById('nwpPubStep1Form');
    const s2 = document.getElementById('nwpPubStep2Form');
    const e1 = document.getElementById('nwpPubStep1Error');
    const e2 = document.getElementById('nwpPubStep2Error');
    const otpInput = document.getElementById('nwpPubOtpInput');
    const verifyBtn = document.getElementById('nwpPubVerifyBtn');
    if (s1) s1.style.display = 'block';
    if (s2) s2.style.display = 'none';
    if (e1) { e1.textContent = ''; e1.classList.remove('is-visible'); }
    if (e2) { e2.textContent = ''; e2.classList.remove('is-visible'); }
    if (otpInput) { otpInput.value = ''; otpInput.disabled = false; }
    if (verifyBtn) verifyBtn.disabled = false;
}

function nwpSendPublicOtp(event) {
    if (event) event.preventDefault();
    const modal = document.getElementById('nwpPinModal');
    const docId = document.getElementById('nwpPinDocId')?.value || '';
    const fullName = (document.getElementById('nwpPubName')?.value || '').trim();
    const nic = (document.getElementById('nwpPubNic')?.value || '').trim();
    const mobile = (document.getElementById('nwpPubMobile')?.value || '').trim();
    const email = (document.getElementById('nwpPubEmail')?.value || '').trim();
    const errEl = document.getElementById('nwpPubStep1Error');
    const btn = document.getElementById('nwpPubSendBtn');

    if (errEl) { errEl.textContent = ''; errEl.classList.remove('is-visible'); }
    if (!fullName || !nic || !mobile || !email) {
        if (errEl) { errEl.textContent = 'Please fill in all fields.'; errEl.classList.add('is-visible'); }
        return false;
    }

    const endpoint = modal?.getAttribute('data-endpoint') || 'download_protected.php';
    if (btn) btn.disabled = true;

    fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'send_public_otp',
            id: docId,
            full_name: fullName,
            nic: nic,
            mobile: mobile,
            email: email
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res && res.success) {
            const s1 = document.getElementById('nwpPubStep1Form');
            const s2 = document.getElementById('nwpPubStep2Form');
            const msgEl = document.getElementById('nwpPubOtpSentMsg');
            if (msgEl) msgEl.textContent = res.message || ('OTP sent to ' + email);
            if (s1) s1.style.display = 'none';
            if (s2) s2.style.display = 'block';
            nwpStartPublicOtpTimer(res.expires_in || 300);
            setTimeout(() => document.getElementById('nwpPubOtpInput')?.focus(), 60);
        } else {
            if (errEl) {
                errEl.textContent = (res && res.message) ? res.message : 'Failed to send OTP.';
                errEl.classList.add('is-visible');
            }
        }
    })
    .catch(() => {
        if (errEl) {
            errEl.textContent = modal?.getAttribute('data-err-net') || 'Connection error.';
            errEl.classList.add('is-visible');
        }
    })
    .finally(() => { if (btn) btn.disabled = false; });
    return false;
}

function nwpVerifyPublicOtp(event) {
    if (event) event.preventDefault();
    const modal = document.getElementById('nwpPinModal');
    const docId = document.getElementById('nwpPinDocId')?.value || '';
    const otp = (document.getElementById('nwpPubOtpInput')?.value || '').trim();
    const errEl = document.getElementById('nwpPubStep2Error');
    const btn = document.getElementById('nwpPubVerifyBtn');

    if (errEl) { errEl.textContent = ''; errEl.classList.remove('is-visible'); }
    if (!otp) {
        if (errEl) { errEl.textContent = 'Please enter the 6-digit OTP.'; errEl.classList.add('is-visible'); }
        return false;
    }

    const endpoint = modal?.getAttribute('data-endpoint') || 'download_protected.php';
    if (btn) btn.disabled = true;

    fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'verify_public_otp',
            id: docId,
            otp: otp
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res && res.success && res.download_url) {
            nwpClosePinModal();
            window.location.href = res.download_url;
        } else {
            if (errEl) {
                errEl.textContent = (res && res.message) ? res.message : 'Invalid OTP.';
                errEl.classList.add('is-visible');
            }
        }
    })
    .catch(() => {
        if (errEl) {
            errEl.textContent = modal?.getAttribute('data-err-net') || 'Connection error.';
            errEl.classList.add('is-visible');
        }
    })
    .finally(() => { if (btn) btn.disabled = false; });
    return false;
}

function nwpClosePinModal() {
    nwpClearPinCooldown();
    nwpClearPublicOtpTimer();
    const modal = document.getElementById('nwpPinModal');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

function nwpTogglePinVisibility() {
    const pinInput = document.getElementById('nwpPinInput');
    const toggleBtn = document.getElementById('nwpPinToggleBtn');
    if (!pinInput || !toggleBtn) return;

    const show = pinInput.type === 'password';
    pinInput.type = show ? 'text' : 'password';
    toggleBtn.classList.toggle('is-shown', show);
    toggleBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
    toggleBtn.setAttribute('aria-label', show ? 'Hide PIN' : 'Show PIN');
    pinInput.focus();
}

function nwpSubmitPinDownload(event) {
    if (event) event.preventDefault();
    const modal = document.getElementById('nwpPinModal');
    const docId = document.getElementById('nwpPinDocId')?.value || '';
    const pinInput = document.getElementById('nwpPinInput');
    const errEl = document.getElementById('nwpPinError');
    const submitBtn = document.getElementById('nwpPinSubmitBtn');
    const pin = pinInput ? pinInput.value.trim() : '';

    if (!pin) {
        if (errEl) {
            errEl.textContent = modal?.getAttribute('data-err-empty') || 'Please enter the PIN.';
            errEl.classList.add('is-visible');
        }
        return false;
    }

    const endpoint = modal?.getAttribute('data-endpoint') || '/download_protected.php';
    let isCooldownActive = false;
    if (submitBtn) submitBtn.disabled = true;
    if (errEl) errEl.classList.remove('is-visible');

    fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: docId, pin: pin })
    })
    .then(res => res.json())
    .then(data => {
        if (data && data.success && data.download_url) {
            nwpClosePinModal();
            window.location.href = data.download_url;
        } else if (data && Number(data.retry_after) > 0) {
            isCooldownActive = true;
            nwpStartPinCooldown(Number(data.retry_after), data.message);
        } else {
            if (errEl) {
                errEl.textContent = (data && data.message) ? data.message : 'Incorrect PIN.';
                errEl.classList.add('is-visible');
            }
            if (pinInput) {
                pinInput.select();
                pinInput.focus();
            }
        }
    })
    .catch(() => {
        if (errEl) {
            errEl.textContent = modal?.getAttribute('data-err-net') || 'Connection error.';
            errEl.classList.add('is-visible');
        }
    })
    .finally(() => {
        if (submitBtn && !isCooldownActive) submitBtn.disabled = false;
    });

    return false;
}

document.addEventListener('click', function(e) {
    const modal = document.getElementById('nwpPinModal');
    if (modal && modal.classList.contains('is-open') && e.target === modal) {
        nwpClosePinModal();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        nwpClosePinModal();
    }
});

// Desktop Font Size Switcher (Web Only)
const NWP_DEFAULT_FONT_PX = 17;
const NWP_ALLOWED_FONT_SIZES = [15, 17, 19];

function nwpApplyFontSize(px, save = true) {
    const parsed = parseInt(px, 10);
    const chosen = NWP_ALLOWED_FONT_SIZES.includes(parsed) ? parsed : NWP_DEFAULT_FONT_PX;
    const isTamil = (document.documentElement.getAttribute('lang') === 'ta');
    const effectivePx = isTamil ? (chosen - 1.5) : chosen;
    if (window.innerWidth > 960) {
        document.documentElement.style.fontSize = effectivePx + 'px';
    } else {
        document.documentElement.style.fontSize = '';
    }
    if (save) {
        try {
            localStorage.setItem('nwp_font_size', String(chosen));
        } catch (e) {}
    }
    const badge = document.getElementById('nwp-font-badge');
    if (badge) {
        const pct = Math.round((chosen / NWP_DEFAULT_FONT_PX) * 100);
        badge.textContent = pct + '%';
    }
    document.querySelectorAll('.font-preset-item').forEach(btn => {
        const sz = parseInt(btn.getAttribute('data-size'), 10);
        btn.classList.toggle('active', sz === chosen);
    });
}

function nwpToggleFontDropdown(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const langDd = document.getElementById('nav-lang-dropdown');
    if (langDd) langDd.classList.remove('is-open');
    const fontDd = document.getElementById('nav-font-dropdown');
    if (fontDd) {
        const isOpen = fontDd.classList.toggle('is-open');
        const btn = fontDd.querySelector('.nav-font-trigger');
        if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }
}

function nwpSetFontSize(px, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    nwpApplyFontSize(px, true);
}

function nwpAdjustFontSize(delta, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    let current = NWP_DEFAULT_FONT_PX;
    try {
        const saved = parseInt(localStorage.getItem('nwp_font_size'), 10);
        if (!isNaN(saved)) current = saved;
    } catch (e) {}
    nwpApplyFontSize(current + delta, true);
}

(function initNwpFontSize() {
    let saved = NWP_DEFAULT_FONT_PX;
    try {
        const v = parseInt(localStorage.getItem('nwp_font_size'), 10);
        if (!isNaN(v)) saved = v;
    } catch (e) {}
    nwpApplyFontSize(saved, false);
    window.addEventListener('resize', function() {
        let cur = NWP_DEFAULT_FONT_PX;
        try {
            const v = parseInt(localStorage.getItem('nwp_font_size'), 10);
            if (!isNaN(v)) cur = v;
        } catch (e) {}
        nwpApplyFontSize(cur, false);
    });
})();

// Language Dropdown Toggle
function nwpToggleLangDropdown(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    nwpCloseMobileMenu();
    const fontDd = document.getElementById('nav-font-dropdown');
    if (fontDd) fontDd.classList.remove('is-open');
    const dd = document.getElementById('nav-lang-dropdown');
    if (dd) {
        dd.classList.toggle('is-open');
    }
}

document.addEventListener('click', function(e) {
    const fontDd = document.getElementById('nav-font-dropdown');
    if (fontDd && !fontDd.contains(e.target)) {
        fontDd.classList.remove('is-open');
    }
    const dd = document.getElementById('nav-lang-dropdown');
    if (dd && !dd.contains(e.target)) {
        dd.classList.remove('is-open');
    }
    const popup = document.getElementById('nav-mobile-popup');
    const toggleBtn = document.getElementById('menu-toggle-btn');
    if (popup && popup.classList.contains('is-open')) {
        if (!popup.contains(e.target) && (!toggleBtn || !toggleBtn.contains(e.target))) {
            nwpCloseMobileMenu();
        }
    }
});

// 2. Mobile Menu Toggle
function nwpToggleMobileMenu(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const dd = document.getElementById('nav-lang-dropdown');
    if (dd) dd.classList.remove('is-open');

    const popup = document.getElementById('nav-mobile-popup');
    const backdrop = document.getElementById('mobile-popup-backdrop');
    const toggleBtn = document.getElementById('menu-toggle-btn');
    if (popup && backdrop) {
        const isOpen = popup.classList.toggle('is-open');
        backdrop.classList.toggle('is-open');
        if (toggleBtn) toggleBtn.classList.toggle('is-active', isOpen);
    }
}

function nwpCloseMobileMenu() {
    const popup = document.getElementById('nav-mobile-popup');
    const backdrop = document.getElementById('mobile-popup-backdrop');
    const toggleBtn = document.getElementById('menu-toggle-btn');
    if (popup && backdrop) {
        popup.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        if (toggleBtn) toggleBtn.classList.remove('is-active');
    }
}

// 2b. Fluid Curved Cutout Bottom Navigation Bar Handler (Reference Design Match)
window.isNavClickScrolling = false;
window.navClickTimeout = null;

function nwpInitCurvedBottomNav() {
    const nav = document.getElementById('nwp-bottom-nav');
    if (!nav) return;
    const items = nav.querySelectorAll('.nwp-bnav-item');
    const pathEl = document.getElementById('nwp-bnav-path');
    const rimEl = document.getElementById('nwp-bnav-rim');
    const circleEl = document.getElementById('nwp-floating-circle');
    const floatingIcon = document.getElementById('nwp-floating-icon');
    if (!items.length || !pathEl || !rimEl || !circleEl) return;

    let currentCenter = 0;
    let targetCenter = 0;
    let animId = null;
    let activeIndex = 0;

    function getSlotCenter(idx) {
        const width = nav.offsetWidth;
        if (!width) return 0;
        return (idx + 0.5) * (width / items.length);
    }

    function renderCurve(c) {
        const w = nav.offsetWidth;
        if (!w) return;
        const h = nav.offsetHeight || 60;
        const r = Math.min(20, Math.floor(h * 0.35)); // corner radius of floating dock
        const nd = 22; // notch depth matching 40px floating circle
        const halfW = Math.max(14, Math.min(30, c - r, (w - r) - c));

        // Symmetric scoop bounds centered on c
        const l = c - halfW;
        const r_edge = c + halfW;
        const cpOut = halfW * 0.42;
        const cpIn = halfW * 0.52;

        // SVG Path: Floating dock with smooth symmetric concave cutout at the active tab
        const d = `M ${r} 0 L ${l} 0 C ${l + cpOut} 0, ${c - cpIn} ${nd}, ${c} ${nd} C ${c + cpIn} ${nd}, ${r_edge - cpOut} 0, ${r_edge} 0 L ${w - r} 0 Q ${w} 0 ${w} ${r} L ${w} ${h - r} Q ${w} ${h} ${w - r} ${h} L ${r} ${h} Q 0 ${h} 0 ${h - r} L 0 ${r} Q 0 0 ${r} 0 Z`;
        pathEl.setAttribute('d', d);

        // White Contour Rim tracing the symmetric scoop
        const rimD = `M ${l} 0 C ${l + cpOut} 0, ${c - cpIn} ${nd}, ${c} ${nd} C ${c + cpIn} ${nd}, ${r_edge - cpOut} 0, ${r_edge} 0`;
        rimEl.setAttribute('d', rimD);

        // Move the floating circular button (using setProperty to ensure precedence)
        circleEl.style.setProperty('left', c + 'px', 'important');
        circleEl.style.left = c + 'px';
    }

    function animateCurve() {
        const diff = targetCenter - currentCenter;
        if (Math.abs(diff) < 0.25) {
            currentCenter = targetCenter;
            renderCurve(currentCenter);
            animId = null;
            return;
        }
        currentCenter += diff * 0.22; // smooth spring easing
        renderCurve(currentCenter);
        animId = requestAnimationFrame(animateCurve);
    }

    function syncActiveIcon(idx) {
        if (idx < 0 || idx >= items.length) return;
        const iconContainer = items[idx].querySelector('.nwp-bnav-icon');
        if (iconContainer && floatingIcon) {
            floatingIcon.innerHTML = iconContainer.innerHTML;
        }
    }

    window.nwpSetBottomNavActive = function(index) {
        if (index < 0 || index >= items.length) return;
        activeIndex = index;
        items.forEach((it, idx) => {
            if (idx === index) {
                it.classList.add('active');
            } else {
                it.classList.remove('active');
            }
        });

        syncActiveIcon(index);
        targetCenter = getSlotCenter(index);
        if (!animId) {
            animId = requestAnimationFrame(animateCurve);
        }
    };

    window.nwpUpdateBottomNavByTarget = function(targetId) {
        let mappedTarget = targetId;
        if (targetId === 'about') {
            mappedTarget = 'divisions';
        }

        items.forEach((item) => {
            const tgt = item.getAttribute('data-target');
            const idx = parseInt(item.getAttribute('data-index'), 10);
            if (tgt === mappedTarget) {
                window.nwpSetBottomNavActive(idx);
            }
        });
    };

    // Initial setup on load
    function initPosition() {
        const activeItem = nav.querySelector('.nwp-bnav-item.active') || items[0];
        const idx = activeItem ? parseInt(activeItem.getAttribute('data-index'), 10) : 0;
        activeIndex = idx;
        currentCenter = getSlotCenter(idx);
        targetCenter = currentCenter;
        renderCurve(currentCenter);
        syncActiveIcon(idx);
    }

    initPosition();
    requestAnimationFrame(initPosition);
    window.addEventListener('load', initPosition);

    // Recalculate on screen resize or device orientation change
    window.addEventListener('resize', function() {
        currentCenter = getSlotCenter(activeIndex);
        targetCenter = currentCenter;
        renderCurve(currentCenter);
    });

    // Handle Tap/Click on Items
    items.forEach((item) => {
        const link = item.querySelector('.nwp-bnav-link');
        const idx = parseInt(item.getAttribute('data-index'), 10);

        item.addEventListener('click', function(e) {
            const href = link ? link.getAttribute('href') : null;
            if (href && href.startsWith('#')) {
                const targetId = href.substring(1);
                const targetEl = document.getElementById(targetId);
                if (targetEl || targetId === 'section-home') {
                    e.preventDefault();

                    // Immediately lock scrollspy so it doesn't flicker/jump during smooth scroll
                    window.isNavClickScrolling = true;
                    if (window.navClickTimeout) {
                        clearTimeout(window.navClickTimeout);
                    }
                    window.nwpSetBottomNavActive(idx);

                    const targetTop = (targetId === 'section-home')
                        ? 0
                        : (targetEl.getBoundingClientRect().top + window.pageYOffset - 75);

                    window.scrollTo({
                        top: Math.max(0, targetTop),
                        behavior: 'smooth'
                    });

                    window.navClickTimeout = setTimeout(function() {
                        window.isNavClickScrolling = false;
                    }, 950);
                }
            } else {
                window.nwpSetBottomNavActive(idx);
            }
        });
    });
}

// 2c. Mobile Featured Downloads 1-Card Slider Carousel
function nwpInitFeaturedDownloadsSlider() {
    const grid = document.getElementById('featuredDownloadsGrid');
    const dots = document.querySelectorAll('.featured-slider-dot');
    if (!grid || !dots.length) return;

    let autoSlideTimer = null;
    let isUserInteracting = false;
    let pauseTimer = null;

    function getCardWidth() {
        return grid.offsetWidth || 300;
    }

    function updateActiveDot(idx) {
        dots.forEach((dot, i) => {
            if (i === idx) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    function scrollToSlide(idx) {
        const w = getCardWidth();
        grid.scrollTo({
            left: idx * w,
            behavior: 'smooth'
        });
        updateActiveDot(idx);
    }

    // Dot Click Navigation
    dots.forEach((dot) => {
        dot.addEventListener('click', function() {
            const idx = parseInt(this.getAttribute('data-slide'), 10);
            scrollToSlide(idx);
            pauseAutoSlide();
        });
    });

    // Detect scroll & snap to update dots
    let scrollTimeout = null;
    grid.addEventListener('scroll', function() {
        if (scrollTimeout) clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(function() {
            const w = getCardWidth();
            if (w > 0) {
                const currentIdx = Math.round(grid.scrollLeft / w);
                updateActiveDot(currentIdx);
            }
        }, 60);
    }, { passive: true });

    // Touch / interaction pause
    function pauseAutoSlide() {
        isUserInteracting = true;
        if (pauseTimer) clearTimeout(pauseTimer);
        pauseTimer = setTimeout(function() {
            isUserInteracting = false;
        }, 6000);
    }

    grid.addEventListener('touchstart', pauseAutoSlide, { passive: true });
    grid.addEventListener('pointerdown', pauseAutoSlide, { passive: true });

    // Auto-slide loop (slides every 4.2 seconds on mobile)
    function startAutoSlide() {
        if (autoSlideTimer) clearInterval(autoSlideTimer);
        autoSlideTimer = setInterval(function() {
            if (window.innerWidth > 768) return;
            if (isUserInteracting) return;

            const w = getCardWidth();
            if (!w) return;
            const total = dots.length;
            const currentIdx = Math.round(grid.scrollLeft / w);
            const nextIdx = (currentIdx + 1) % total;
            scrollToSlide(nextIdx);
        }, 4200);
    }

    startAutoSlide();
}

// 3. Main Initialization
document.addEventListener('DOMContentLoaded', function() {
    document.documentElement.classList.add('js-ready');
    try { nwpInitCurvedBottomNav(); } catch (e) { console.error('BottomNav init error:', e); }
    try { nwpInitFeaturedDownloadsSlider(); } catch (e) { console.error('Slider init error:', e); }

    // Prevent annoying hero scroll-down on page load / language switch
    if (window.location.hash === '#section-home') {
        window.scrollTo(0, 0);
        if (history.replaceState) {
            history.replaceState(null, null, window.location.pathname + window.location.search);
        }
    } else {
        try {
            const savedScroll = sessionStorage.getItem('nwp_lang_scroll_pos');
            if (savedScroll !== null) {
                sessionStorage.removeItem('nwp_lang_scroll_pos');
                const scrollY = parseInt(savedScroll, 10);
                if (scrollY < 150) {
                    window.scrollTo(0, 0);
                } else {
                    window.scrollTo({ top: scrollY, behavior: 'instant' });
                }
            }
        } catch(e){}
    }

    // Debounced Hero Viewport Fitting
    let heroResizeTimer = null;
    function nwpFitHeroToViewport() {
        const hero = document.getElementById('hero-section');
        const nav = document.getElementById('nwp-main-header');
        if (!hero) return;
        const navH = nav ? nav.offsetHeight : 70;
        const bnav = document.getElementById('nwp-bottom-nav');
        const bnavH = (bnav && window.innerWidth <= 768) ? (bnav.offsetHeight || 52) : 0;
        const availH = window.innerHeight - navH - bnavH;
        if (window.innerWidth <= 768) {
            hero.style.height = availH + 'px';
            hero.style.minHeight = availH + 'px';
            hero.style.maxHeight = availH + 'px';
        } else {
            const deskAvail = window.innerHeight - navH;
            if (deskAvail > 350) {
                hero.style.height = deskAvail + 'px';
                hero.style.minHeight = deskAvail + 'px';
                hero.style.maxHeight = deskAvail + 'px';
            }
        }
    }
    nwpFitHeroToViewport();
    window.addEventListener('resize', () => {
        clearTimeout(heroResizeTimer);
        heroResizeTimer = setTimeout(nwpFitHeroToViewport, 150);
    }, { passive: true });

    // Slideshow
    const slides = document.querySelectorAll('.hero-slide');
    if (slides.length > 1) {
        let currentSlide = 0;
        setInterval(() => {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }, 5500);
    }

    // 4. Smooth 60fps Scroll Handler (Consolidated via requestAnimationFrame)
    const header = document.getElementById('nwp-main-header');
    const progress = document.getElementById('nwp-scroll-progress');
    const spySections = [
        { id: 'section-home', navHref: '#section-home' },
        { id: 'divisions', navHref: '#divisions' },
        { id: 'downloads', navHref: '#downloads' },
        { id: 'about', navHref: '#about' },
        { id: 'rti', navHref: '#rti' },
        { id: 'contact', navHref: '#contact' }
    ];

    let lastMobileScrollY = window.pageYOffset || document.documentElement.scrollTop;
    let mobileNavScrollStopTimer = null;
    let isScrollTicking = false;
    window.addEventListener('scroll', () => {
        if (!isScrollTicking) {
            window.requestAnimationFrame(() => {
                const currentScroll = window.scrollY;
                const scrollTotal = document.documentElement.scrollHeight - window.innerHeight;

                // Mobile Top Nav Auto-Hide while scrolling, visible when stopped or scrolling up
                if (window.innerWidth <= 768 && header) {
                    if (currentScroll <= 30) {
                        header.classList.remove('nav-scroll-hidden');
                    } else {
                        const scrollDiff = currentScroll - lastMobileScrollY;
                        if (scrollDiff > 4) {
                            // Scrolling down: hide header
                            header.classList.add('nav-scroll-hidden');
                            const dd = document.getElementById('nav-lang-dropdown');
                            if (dd) dd.classList.remove('is-open');
                        } else if (scrollDiff < -6) {
                            // Scrolling up: reveal header
                            header.classList.remove('nav-scroll-hidden');
                        } else {
                            // Moving/scrolling: hide while moving
                            header.classList.add('nav-scroll-hidden');
                        }

                        // When user pauses or stops scrolling, reveal header smoothly
                        clearTimeout(mobileNavScrollStopTimer);
                        mobileNavScrollStopTimer = setTimeout(() => {
                            if (window.innerWidth <= 768 && header) {
                                header.classList.remove('nav-scroll-hidden');
                            }
                        }, 650);
                    }
                    lastMobileScrollY = Math.max(0, currentScroll);
                } else if (header) {
                    header.classList.remove('nav-scroll-hidden');
                }

                // Progress Bar
                if (progress && scrollTotal > 0) {
                    progress.style.width = `${(currentScroll / scrollTotal) * 100}%`;
                }

                // Frosted Navbar Header
                if (header) {
                    if (currentScroll > 40) {
                        header.classList.add('is-scrolled');
                    } else {
                        header.classList.remove('is-scrolled');
                    }
                }

                // Scrollspy (Muted during click-navigation smooth scrolls)
                if (window.isNavClickScrolling) {
                    isScrollTicking = false;
                    return;
                }

                const docH = Math.max(document.body.scrollHeight, document.documentElement.scrollHeight);
                const winH = window.innerHeight;
                const isAtBottom = (currentScroll + winH >= docH - 60);

                let activeId = '';
                if (isAtBottom) {
                    activeId = 'contact';
                } else if (currentScroll < 120) {
                    activeId = 'section-home';
                } else {
                    const navH = header ? header.offsetHeight : 76;
                    const scrollPos = currentScroll + navH + 120;
                    for (let i = 0; i < spySections.length; i++) {
                        const el = document.getElementById(spySections[i].id);
                        if (el) {
                            const top = el.offsetTop;
                            const h = el.offsetHeight;
                            if (scrollPos >= top && scrollPos < top + h) {
                                activeId = spySections[i].id;
                                break;
                            }
                        }
                    }
                }

                if (activeId) {
                    if (window.nwpUpdateBottomNavByTarget) {
                        window.nwpUpdateBottomNavByTarget(activeId);
                    }
                    document.querySelectorAll('.nav-link').forEach(link => {
                        const href = link.getAttribute('href');
                        if (href === '#' + activeId || (activeId === 'section-home' && (href === '#section-home' || href === '/treasury-new/' || href === '/treasury-new'))) {
                            link.classList.add('active');
                        } else if (href && href.startsWith('#')) {
                            link.classList.remove('active');
                        }
                    });
                }

                isScrollTicking = false;
            });
            isScrollTicking = true;
        }
    }, { passive: true });

    // 5. Interactive Table Search & Category Filter (Downloads Page)
    const searchInput = document.getElementById('nwpTableSearch');
    const categorySelect = document.getElementById('nwpCategorySelect');
    const filterPills = document.querySelectorAll('.nwp-filter-pills .nwp-pill');
    const tableRows = document.querySelectorAll('#nwpMasterTable tbody tr');
    const noResults = document.getElementById('nwpNoResults');
    const dateFilterBar = document.getElementById('nwpTreasuryDateFilter');
    const filterInstSelect = document.getElementById('nwpFilterInstitution');
    const filterYearSelect = document.getElementById('nwpFilterYear');
    const filterMonthSelect = document.getElementById('nwpFilterMonth');
    const dateResetBtn = document.getElementById('nwpDateFilterReset');
    const instDropdown = document.getElementById('nwpInstDropdown');
    const instTrigger = document.getElementById('nwpInstTrigger');
    const instItems = instDropdown ? instDropdown.querySelectorAll('.nwp-custom-dd-item') : [];
    const instSelected = document.getElementById('nwpInstSelected');

    function resetInstMobileDropdown() {
        if (!instDropdown) return;
        const defLabel = instDropdown.getAttribute('data-default-label') || 'All Institutions';
        instItems.forEach((i, idx) => {
            i.classList.toggle('active', idx === 0);
            i.setAttribute('aria-selected', idx === 0 ? 'true' : 'false');
        });
        if (instSelected) {
            instSelected.innerHTML = `<span class="nwp-dd-text">${defLabel}</span>`;
        }
    }

    let activeCategory = 'all';

    function filterTable() {
        if (!tableRows.length) return;
        const isTreasuryPrint = (activeCategory.toLowerCase() === 'treasury_print');
        if (dateFilterBar) {
            dateFilterBar.style.display = isTreasuryPrint ? 'flex' : 'none';
            if (!isTreasuryPrint) {
                if (filterInstSelect) filterInstSelect.value = 'all';
                resetInstMobileDropdown();
                if (filterYearSelect) filterYearSelect.value = 'all';
                if (filterMonthSelect) filterMonthSelect.value = 'all';
            }
        }

        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const selectedInst = (isTreasuryPrint && filterInstSelect) ? filterInstSelect.value : 'all';
        const selectedYear = (isTreasuryPrint && filterYearSelect) ? filterYearSelect.value : 'all';
        const selectedMonth = (isTreasuryPrint && filterMonthSelect) ? filterMonthSelect.value : 'all';
        let visibleCount = 0;

        tableRows.forEach(row => {
            const rowCat = (row.getAttribute('data-category') || '').toLowerCase();
            const rowCats = rowCat.split(/\s+/).filter(Boolean);
            const rowInst = (row.getAttribute('data-institution') || '').trim();
            const rowYear = (row.getAttribute('data-year') || '');
            const rowMonth = (row.getAttribute('data-month') || '');
            const rowText = (row.textContent || '').toLowerCase();

            const matchesCategory = (activeCategory === 'all' || rowCats.includes(activeCategory.toLowerCase()));
            const matchesQuery = !query || rowText.includes(query);
            const matchesInst = (selectedInst === 'all' || rowInst === selectedInst);
            const matchesYear = (selectedYear === 'all' || rowYear === selectedYear);
            const matchesMonth = (selectedMonth === 'all' || rowMonth === selectedMonth);

            if (matchesCategory && matchesQuery && matchesInst && matchesYear && matchesMonth) {
                row.classList.remove('nwp-row-hidden');
                row.style.removeProperty('display');
                visibleCount++;
            } else {
                row.classList.add('nwp-row-hidden');
                row.style.setProperty('display', 'none', 'important');
            }
        });

        if (noResults) {
            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    if (filterInstSelect) filterInstSelect.addEventListener('change', filterTable);
    if (filterYearSelect) filterYearSelect.addEventListener('change', filterTable);
    if (filterMonthSelect) filterMonthSelect.addEventListener('change', filterTable);
    if (dateResetBtn) {
        dateResetBtn.addEventListener('click', function() {
            if (filterInstSelect) filterInstSelect.value = 'all';
            resetInstMobileDropdown();
            if (filterYearSelect) filterYearSelect.value = 'all';
            if (filterMonthSelect) filterMonthSelect.value = 'all';
            filterTable();
        });
    }

    if (instDropdown && instTrigger) {
        instTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = instDropdown.classList.contains('is-open');
            instDropdown.classList.toggle('is-open', !isOpen);
            instTrigger.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function(e) {
            if (!instDropdown.contains(e.target)) {
                instDropdown.classList.remove('is-open');
                instTrigger.setAttribute('aria-expanded', 'false');
            }
        });

        instItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.stopPropagation();
                const val = this.getAttribute('data-value') || 'all';
                const iconEl = this.querySelector('.nwp-dd-item-icon');
                const titleEl = this.querySelector('.nwp-dd-item-title');
                const codeText = iconEl ? iconEl.textContent.trim() : '';
                const titleText = titleEl ? titleEl.textContent.trim() : val;

                instItems.forEach(i => {
                    i.classList.remove('active');
                    i.setAttribute('aria-selected', 'false');
                });
                this.classList.add('active');
                this.setAttribute('aria-selected', 'true');

                if (instSelected) {
                    const displayTxt = (val === 'all') ? titleText : `${codeText} - ${titleText}`;
                    instSelected.innerHTML = `<span class="nwp-dd-text">${displayTxt}</span>`;
                }

                instDropdown.classList.remove('is-open');
                instTrigger.setAttribute('aria-expanded', 'false');

                if (filterInstSelect) filterInstSelect.value = val;
                filterTable();
            });
        });
    }

    if (searchInput) {
        let searchTimer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(filterTable, 100);
        });
    }

    // Custom Mobile Category Dropdown Logic (Beautiful UI & Zero Side-Scroll)
    const customDropdown = document.getElementById('nwpCustomDropdown');
    const dropdownTrigger = document.getElementById('nwpDropdownTrigger');
    const dropdownItems = customDropdown ? customDropdown.querySelectorAll('.nwp-custom-dd-item') : [];
    const dropdownSelected = document.getElementById('nwpDropdownSelected');

    if (customDropdown && dropdownTrigger) {
        // Toggle dropdown menu
        dropdownTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = customDropdown.classList.contains('is-open');
            customDropdown.classList.toggle('is-open', !isOpen);
            dropdownTrigger.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
        });

        // Close on click outside
        document.addEventListener('click', function(e) {
            if (!customDropdown.contains(e.target)) {
                customDropdown.classList.remove('is-open');
                dropdownTrigger.setAttribute('aria-expanded', 'false');
            }
        });

        // Handle item selection
        dropdownItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.stopPropagation();
                const val = this.getAttribute('data-value') || 'all';
                const icon = this.querySelector('.nwp-dd-item-icon') ? this.querySelector('.nwp-dd-item-icon').innerHTML : '📁';
                const title = this.querySelector('.nwp-dd-item-title') ? this.querySelector('.nwp-dd-item-title').innerText : val;

                // Update active state in menu
                dropdownItems.forEach(i => {
                    i.classList.remove('active');
                    i.setAttribute('aria-selected', 'false');
                });
                this.classList.add('active');
                this.setAttribute('aria-selected', 'true');

                // Update trigger label
                if (dropdownSelected) {
                    dropdownSelected.innerHTML = `<span class="nwp-dd-icon">${icon}</span> <span class="nwp-dd-text">${title}</span>`;
                }

                // Close menu
                customDropdown.classList.remove('is-open');
                dropdownTrigger.setAttribute('aria-expanded', 'false');

                // Update filter category & table
                activeCategory = val;
                if (categorySelect) categorySelect.value = val;

                // Sync desktop pills
                if (filterPills) {
                    filterPills.forEach(p => {
                        if (p.getAttribute('data-filter') === activeCategory) {
                            p.classList.add('active');
                        } else {
                            p.classList.remove('active');
                        }
                    });
                }

                filterTable();
            });
        });
    }

    // Desktop Filter Pills (event delegation so it always works)
    const categoryFiltersContainer = document.getElementById('nwpCategoryFilters');
    if (categoryFiltersContainer) {
        categoryFiltersContainer.addEventListener('click', function(e) {
            const pill = e.target.closest('.nwp-pill');
            if (!pill) return;
            e.preventDefault();
            const currentPills = categoryFiltersContainer.querySelectorAll('.nwp-pill');
            currentPills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            activeCategory = (pill.getAttribute('data-filter') || 'all').trim();

            // Sync custom dropdown
            if (dropdownItems) {
                dropdownItems.forEach(item => {
                    if (item.getAttribute('data-value') === activeCategory) {
                        item.classList.add('active');
                        item.setAttribute('aria-selected', 'true');
                        const icon = item.querySelector('.nwp-dd-item-icon') ? item.querySelector('.nwp-dd-item-icon').innerHTML : '📁';
                        const title = item.querySelector('.nwp-dd-item-title') ? item.querySelector('.nwp-dd-item-title').innerText : activeCategory;
                        if (dropdownSelected) {
                            dropdownSelected.innerHTML = `<span class="nwp-dd-icon">${icon}</span> <span class="nwp-dd-text">${title}</span>`;
                        }
                    } else {
                        item.classList.remove('active');
                        item.setAttribute('aria-selected', 'false');
                    }
                });
            }

            if (categorySelect) {
                categorySelect.value = activeCategory;
            }

            filterTable();
        });
    }

    // 6. Interactive Contact Inquiry Form
    const inquiryForm = document.getElementById('nwpInquiryForm');
    const formFeedback = document.getElementById('inquiryFeedback');

    if (inquiryForm) {
        inquiryForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = inquiryForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Sending...';

            const formData = new FormData(inquiryForm);

            fetch('/treasury-new/submit_inquiry.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (formFeedback) {
                        formFeedback.className = 'inquiry-alert success';
                        formFeedback.innerHTML = '✅ ' + data.message;
                        formFeedback.style.display = 'block';
                    } else {
                        alert(data.message);
                    }
                    inquiryForm.reset();
                } else {
                    if (formFeedback) {
                        formFeedback.className = 'inquiry-alert error';
                        formFeedback.innerHTML = '⚠️ ' + data.message;
                        formFeedback.style.display = 'block';
                    } else {
                        alert(data.message);
                    }
                }
            })
            .catch(() => {
                alert('A problem occurred while submitting. Please try again.');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
    }

    // 7. Hardware-Accelerated IntersectionObserver for Full-System Scroll Reveals
    // Auto-discover and apply reveal animations to all key sections, cards, and content blocks
    const autoRevealSelectors = [
        '.landing-section',
        '.section-head',
        '.nwp-card-white',
        '.nwp-division-card',
        '.division-card',
        '.leader-card',
        '.objective-item',
        '.nwp-table-card',
        '.nwp-dl-toolbar',
        '.nmf-col',
        '.nmf-map-card',
        '.downloads-preview-card',
        '.rti-act-card',
        '.rti-officer-card',
        '.contact-card',
        '.nwp-page-banner',
        '.strategic-objectives-card'
    ];

    autoRevealSelectors.forEach(sel => {
        document.querySelectorAll(sel).forEach(el => {
            if (!el.classList.contains('reveal-on-scroll')) {
                el.classList.add('reveal-on-scroll');
            }
        });
    });

    // Auto-stagger children in grid/list containers for smooth cascading entrance
    const staggerContainers = [
        '.divisions-grid',
        '.exec-leaders-grid',
        '.strategic-objectives-list',
        '.downloads-preview-grid',
        '.rti-landing-grid',
        '.nmf-container'
    ];

    staggerContainers.forEach(containerSel => {
        document.querySelectorAll(containerSel).forEach(container => {
            Array.from(container.children).forEach((child, idx) => {
                child.classList.add('reveal-on-scroll');
                const delay = (idx % 6) + 1;
                child.classList.add(`reveal-delay-${delay}`);
            });
        });
    });

    const revealElements = document.querySelectorAll('.reveal-on-scroll');
    if (revealElements.length > 0) {
        if ('IntersectionObserver' in window) {
            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                root: null,
                threshold: 0.08,
                rootMargin: '0px 0px -40px 0px'
            });

            revealElements.forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight - 20 && rect.bottom > 0) {
                    requestAnimationFrame(() => el.classList.add('is-revealed'));
                } else {
                    revealObserver.observe(el);
                }
            });
        } else {
            // Fallback for ancient browsers
            revealElements.forEach(el => el.classList.add('is-revealed'));
        }

        // Direct anchor reveal
        if (window.location.hash) {
            try {
                const targetHash = document.querySelector(window.location.hash);
                if (targetHash) {
                    targetHash.classList.add('is-revealed');
                    targetHash.querySelectorAll('.reveal-on-scroll').forEach(child => child.classList.add('is-revealed'));
                }
            } catch(e) {}
        }
    }

    // 8. Smooth On-Page Anchor Scrolling with Navbar Offset
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href').substring(1);
            if (!targetId) return;

            if (targetId === 'section-home') {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                this.classList.add('active');
                if (history.replaceState) {
                    history.replaceState(null, null, window.location.pathname + window.location.search);
                }
                return;
            }

            const targetEl = document.getElementById(targetId);
            if (targetEl) {
                e.preventDefault();
                targetEl.classList.add('is-revealed');
                targetEl.querySelectorAll('.reveal-on-scroll').forEach(child => child.classList.add('is-revealed'));

                const nav = document.getElementById('nwp-main-header');
                const navH = nav ? nav.offsetHeight : 76;
                const topPos = targetEl.getBoundingClientRect().top + window.pageYOffset - navH - 12;
                window.scrollTo({
                    top: Math.max(0, topPos),
                    behavior: 'smooth'
                });

                document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                this.classList.add('active');

                if (history.pushState) {
                    history.pushState(null, null, '#' + targetId);
                }
            }
        });
    });

    // Real-time Analytics: Heartbeat + Download Click Tracking
    if (window.NWP_ANALYTICS && window.NWP_ANALYTICS.endpoint) {
        const analyticsUrl = window.NWP_ANALYTICS.endpoint;
        const analyticsPage = window.NWP_ANALYTICS.page || 'home';

        const sendAnalytics = (type, label) => {
            const payload = new URLSearchParams({ type, page: analyticsPage, label: label || '' });
            if (navigator.sendBeacon) {
                navigator.sendBeacon(analyticsUrl, payload);
            } else {
                fetch(analyticsUrl, { method: 'POST', body: payload, keepalive: true }).catch(() => {});
            }
        };

        setInterval(() => {
            if (!document.hidden) {
                sendAnalytics('heartbeat', '');
            }
        }, 25000);

        document.addEventListener('click', (e) => {
            const link = e.target.closest('a.nwp-table-dl-btn, a.featured-card-btn, a[download], a[href*="uploads/"]');
            if (!link) return;
            const href = link.getAttribute('href') || '';
            const rawName = href.split('/').pop().split('?')[0] || (link.textContent || '').trim();
            sendAnalytics('download', rawName.slice(0, 200));
        });
    }
});

import { isSpeaking, stop as stopVoice } from './voice';
import { interpret, decisiveAction, earlyDelay, perform, stepPage, closeTop, toast } from './voice-nav';

/**
 * Header microphone: voice navigation for every menu. Listens continuously (until tapped again, hidden tab,
 * or two minutes of silence), runs spoken menu/language/scroll/step commands at once, and hands anything
 * else to the AI agent. Remembered per visit, so it carries on after a page change where the browser
 * already allows the microphone.
 */
const KEY = 'agent_navmic';
const IDLE_MS = 120000;
const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
const LOCALES = { id: 'id-ID', en: 'en-US', ja: 'ja-JP', th: 'th-TH', zh: 'zh-TW' };

function initNavMic() {
    const button = document.querySelector('[data-nav-mic]');
    if (!button || !Recognition) return;

    const locale = document.documentElement.lang?.slice(0, 2) || 'en';
    const labels = { opening: button.dataset.opening, here: button.dataset.here };
    let session = null;
    let on = false;
    let lastActivity = Date.now();
    let fastFails = 0;

    button.hidden = false;

    const render = () => {
        button.classList.toggle('is-listening', on);
        button.setAttribute('aria-pressed', String(on));
        const label = on ? button.dataset.labelOn : button.dataset.label;
        button.setAttribute('aria-label', label);
        button.title = label;
    };

    const remember = (value) => {
        try {
            if (value) sessionStorage.setItem(KEY, 'on');
            else sessionStorage.removeItem(KEY);
        } catch { /* only a convenience */ }
    };

    function stop({ forget = true } = {}) {
        on = false;
        if (forget) remember(false);
        session?.abort();
        session = null;
        render();
    }

    function handle(text, { whileSpeaking = false } = {}) {
        lastActivity = Date.now();
        const action = interpret(text);

        // While the agent is talking, only an outright switch (menu, language, stop) counts: anything else
        // is most likely its own voice coming back through the microphone.
        if (whileSpeaking && !['menu', 'lang', 'hangup'].includes(action?.type)) return;
        if (whileSpeaking && action?.type !== 'hangup') stopVoice();

        if (action?.type === 'hangup') {
            stop();
            return;
        }

        // Steps and closing work on whatever is open: photos, booking steps, the next listing.
        const spaced = text.toLowerCase().replace(/[.,!?。、，！？]/g, ' ').replace(/\s+/g, ' ').trim();
        if (/^(?:next|forward|next car|next vehicle|selanjutnya|berikutnya|lanjut|mobil berikutnya|kendaraan berikutnya|次|つぎ|次へ|次の車|ถัดไป|ต่อไป|รถคันถัดไป|คันถัดไป|下一[張张個个頁页筆笔]?|下一台|下一輛|下一辆)$/.test(spaced) && stepPage(1)) return;
        if (/^(?:previous|previous car|previous vehicle|sebelumnya|mobil sebelumnya|kendaraan sebelumnya|前|まえ|前へ|前の車|ก่อนหน้า|รถคันก่อนหน้า|คันก่อนหน้า|上一[張张個个頁页筆笔]?|上一台|上一輛|上一辆)$/.test(spaced) && stepPage(-1)) return;
        if (/^(?:close|tutup|閉じて|閉じる|ปิด|關閉|关闭)$/.test(spaced) && closeTop()) return;

        if (action && perform(action, labels)) return;

        // Not a navigation command: the agent answers it.
        if (spaced.length > 1) window.dispatchEvent(new CustomEvent('agent:voice-ask', { detail: { message: text.trim() } }));
        else toast(button.dataset.hint);
    }

    function listen() {
        if (!on || session) return;

        // The chat's own microphone has the floor while it listens. The agent's voice does not block us:
        // a visitor can switch menu while it is still talking (see handle()).
        if (document.querySelector('.chat-mic.is-listening, .chat-call.is-calling')) {
            lastActivity = Date.now();
            window.setTimeout(listen, 600);
            return;
        }

        const current = new Recognition();
        const startedAt = Date.now();
        let transcript = '';
        let failure = null;
        const startedWhileSpeaking = isSpeaking();

        current.lang = LOCALES[locale] || 'en-US';
        current.interimResults = true;
        current.continuous = false;
        current.maxAlternatives = 1;
        let earlyTimer = null;
        const fireEarly = () => {
            // A clear menu/language/stop command: act now instead of waiting for the browser's silence timeout.
            if (session !== current || !transcript) return;
            session = null;
            try { current.abort(); } catch { /* already finished */ }
            fastFails = 0;
            handle(transcript, { whileSpeaking: startedWhileSpeaking || isSpeaking() });
            if (on) window.setTimeout(listen, 300);
        };
        current.onresult = (event) => {
            transcript = Array.from(event.results).map((result) => result[0].transcript).join('').trim();

            window.clearTimeout(earlyTimer);
            const finished = Array.from(event.results).every((result) => result.isFinal !== false);
            if (!finished && decisiveAction(transcript)) earlyTimer = window.setTimeout(fireEarly, earlyDelay(transcript));
        };
        current.onerror = (event) => { failure = event.error; };
        current.onend = () => {
            window.clearTimeout(earlyTimer);
            if (session !== current) return;
            session = null;

            if (failure === 'not-allowed' || failure === 'service-not-allowed') {
                stop();
                toast(document.getElementById('agent-app')?.dataset.labelMicDenied);
                return;
            }

            if (transcript) {
                fastFails = 0;
                handle(transcript, { whileSpeaking: startedWhileSpeaking || isSpeaking() });
            } else {
                fastFails = Date.now() - startedAt < 1500 ? fastFails + 1 : 0;
            }

            if (!on) return;
            if (fastFails >= 3 || Date.now() - lastActivity >= IDLE_MS) {
                stop();
                return;
            }
            window.setTimeout(listen, 300);
        };

        session = current;
        try {
            current.start();
        } catch {
            session = null;
            stop();
        }
    }

    function start() {
        if (on) return;
        on = true;
        lastActivity = Date.now();
        fastFails = 0;
        remember(true);
        render();
        window.dispatchEvent(new CustomEvent('agent:navmic-start'));
        listen();
    }

    button.addEventListener('click', () => (on ? stop() : start()));

    // The chat's own microphone and the nav mic never listen at once.
    // The header mic stays switched on: it only steps aside while the chat/photo-window mic has the floor
    // (listen() waits for it) and takes over again the moment that one stops, so it is never left off.
    window.addEventListener('agent:chat-mic-start', () => {
        if (!on) return;
        const yielded = session;
        session = null;
        try { yielded?.abort(); } catch { /* already finished */ }
        window.setTimeout(listen, 700);
    });

    document.addEventListener('visibilitychange', () => {
        if (!on) return;
        if (document.hidden) {
            session?.abort();
            session = null;
        } else {
            lastActivity = Date.now();
            listen();
        }
    });
    window.addEventListener('pagehide', () => { session?.abort(); });

    // Carry on after a page change where the microphone is already allowed (Safari has no permission API: tap again).
    (async () => {
        let wanted = false;
        try { wanted = sessionStorage.getItem(KEY) === 'on'; } catch { wanted = false; }
        if (!wanted || !navigator.permissions?.query) return;

        try {
            const status = await navigator.permissions.query({ name: 'microphone' });
            if (status.state === 'granted') start();
        } catch { /* tap again */ }
    })();

    render();
}

document.addEventListener('DOMContentLoaded', initNavMic);

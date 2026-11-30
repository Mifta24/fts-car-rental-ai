/**
 * Spoken navigation: turns a short utterance ("cars", "buka mobil", "車を見せて", "english") into an
 * action for the page. Pure functions (no DOM), so it can be tested with plain node.
 * Whole-utterance matching only: a real question ("how much is this car?") never navigates, it goes to the AI.
 */

const normalise = (text) => String(text || '')
    .normalize('NFKC')
    .toLowerCase()
    .replace(/[.,!?。、，！？"“”「」'’:;]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();

// Patterns are compared against NFKC-normalised speech, so Thai sara am (ำ) must be normalised in them too.
const nfkc = (pattern) => new RegExp(pattern.source.normalize('NFKC'), pattern.flags);

// Polite filler around a menu name, per language; removed before matching.
const FILLER = [
    // Conversational lead-ins before a menu name: "ok now cars", "can you open services", "skip this and go to services".
    /\b(?:ok|okay|alright|now|then|so|also|and|just|actually|can you|could you|would you|will you|i would like to go to|i would like to|i'd like to go to|i'd like to|i d like to|i wanna go to|i wanna|let's go to|let's see|let's|let s see|let s go to|let s|lets go to|move on to|move on|move to|jump to|skip this and|skip this|skip to|skip|bring me to|bring me|head to|see the|look at|check out|check)\b/g,
    /\b(?:sekarang|coba|ayo|yuk|lanjut ke|pindah ke|langsung ke|skip ke|lewati ini dan)\b/g,
    /(?:次は|今度は|じゃあ|では|まず|ちょっと|今から)/g,
    /\b(?:please|go to|go|open|show me|show|take me to|take me|navigate to|let us see|lets see|i want to see|i want to go to|i want to|switch to|change language to|change to|language|the|page|menu|section|to)\b/g,
    /\b(?:tolong|buka|ke|halaman|lihat|tampilkan|menu|ya|dong|saya|mau|ingin|ganti|ubah|bahasa)\b/g,
    /(?:を|へ|に|は|開いて|開く|見せて|見たい|行きたい|行って|移動して|移動|お願いします|お願い|ください|戻って|戻る|もどって|もどる|ページ|画面|メニュー|にして|に変更|に切り替え|切り替えて|言語)/g,
    /(?:โปรด|กรุณา|ไปที่|ไปหน้า|ไป|เปิด|ดู|หน้า|เมนู|ครับ|ค่ะ|คะ|ภาษา|เปลี่ยน|กลับไป)/g,
    /(?:請|请|打開|打开|前往|去|看|顯示|显示|帶我去|带我去|我要|我想|頁面|页面|選單|菜单|吧|啊|換成|切換|切换|語言|语言)/g,
];

FILLER.forEach((pattern, index) => { FILLER[index] = nfkc(pattern); });

export function stripFiller(text) {
    let value = normalise(text);
    FILLER.forEach((pattern) => { value = value.replace(pattern, ' '); });

    return value.replace(/\s+/g, ' ').trim();
}

const MENU = {
    home: /^(?:home|welcome|showroom|start|main|main page|beranda|awal|utama|halaman utama|ruang pamer|ホーム|トップ|ウェルカム|ショールーム|หน้าแรก|หน้าหลัก|ต้อนรับ|โชว์รูม|首頁|首页|歡迎|主頁|展示間|展廳)$/,
    vehicles: /^(?:vehicles?|cars?|fleet|our fleet|our cars|rental cars?|browse (?:the )?fleet|find (?:a )?car|see (?:the )?cars|show (?:the )?cars|mobil|kendaraan|armada|daftar mobil|cari mobil|lihat mobil|lihat armada|車|車両|車両一覧|車を見る|車を探す|レンタカー|フリート|รถ|รถของเรา|ดูรถ|ค้นหารถ|รถเช่า|รถทั้งหมด|車輛|車款|車隊|租車|看車|找車|查看車輛|我們的車)$/,
    services: /^(?:services?|packages?|extras?|add-?ons?|delivery|driver services?|layanan|paket|jasa|サービス|パッケージ|オプション|บริการ|แพ็กเกจ|บริการเสริม|服務|方案|套餐|加購|加购|服务)$/,
    info: /^(?:info|information|rental info|rental information|rental terms|terms|terms and conditions|policies|faq|about|about us|informasi|syarat|ketentuan|syarat dan ketentuan|ご案内|案内|情報|レンタル情報|利用規約|規約|よくある質問|ข้อมูล|ข้อมูลการเช่า|เงื่อนไข|เงื่อนไขการเช่า|คำถามที่พบบ่อย|租車資訊|租車須知|資訊|资讯|須知|條款|常見問題)$/,
    reservation: /^(?:reservations?|booking|book|book now|book a car|rent a car|rent now|reserve|reserve a car|plan my rental|make a reservation|make a booking|reservasi|pesan|pemesanan|pesan mobil|sewa mobil|sewa|予約|ご予約|予約する|レンタル予約|การจอง|จอง|จองรถ|เช่ารถ|วางแผนการเช่า|預約|預訂|訂車|租車預約|預約租車|订车|预约)$/,
    staff: /^(?:staff|team|rental team|talk to staff|talk to the team|talk staff|talk team|contact|contact us|tim|staf|hubungi|bicara dengan staf|bicara dengan tim|スタッフ|チーム|相談|スタッフに相談|お問い合わせ|ทีมงาน|คุยกับเจ้าหน้าที่|คุยกับทีมงาน|ติดต่อ|ติดต่อทีมงาน|聯繫團隊|聯絡團隊|團隊|团队|聯絡|聯繫|联系|客服|工作人員)$/,
};

const LANGUAGES = {
    en: /^(?:english|inggris|bahasa inggris|英語|英文|อังกฤษ|ภาษาอังกฤษ)$/,
    id: /^(?:indonesian|indonesia|bahasa indonesia|インドネシア語|インドネシア|อินโดนีเซีย|印尼文|印尼語)$/,
    ja: /^(?:japanese|jepang|日本語|日語|日文|ญี่ปุ่น|ภาษาญี่ปุ่น)$/,
    th: /^(?:thai|thailand|タイ語|タイ|ไทย|ภาษาไทย|泰文|泰語|泰语)$/,
    zh: /^(?:chinese|mandarin|cina|tiongkok|中国語|中文|繁體中文|繁体中文|จีน|ภาษาจีน)$/,
};

const SCROLL = {
    scrollDown: /^(?:scroll )?(?:down|further down|lower)$|^(?:scroll )?bawah$|^(?:turun|gulir bawah)$|^(?:下|下へ|下に)(?:スクロール)?$|^スクロール下$|^(?:ลง|เลื่อนลง|ล่าง)$|^(?:向下|往下|下滑|下捲|下卷)$/,
    scrollUp: /^(?:scroll )?(?:up|back up|higher)$|^(?:scroll )?atas$|^(?:naik|gulir atas)$|^(?:上|上へ|上に)(?:スクロール)?$|^スクロール上$|^(?:ขึ้น|เลื่อนขึ้น|บน)$|^(?:向上|往上|上滑|上捲|上卷)$/,
};

const BACK = /^(?:back|go back|previous page|return|kembali|balik|mundur|戻る|戻って|前のページ|กลับ|ย้อนกลับ|返回|上一頁|上一页)$/;

const HANGUP = /^(?:stop|stop listening|hang up|end call|that is all|that's all|berhenti|stop mic|matikan mic|マイクを止めて|マイク停止|通話終了|止めて|やめて|หยุด|หยุดฟัง|停止|停止聆聽|結束通話|掛斷)$/;

for (const group of [MENU, LANGUAGES, SCROLL]) Object.keys(group).forEach((key) => { group[key] = nfkc(group[key]); });
const BACK_RE = nfkc(BACK);
const HANGUP_RE = nfkc(HANGUP);

/**
 * @returns {{type: 'menu', key: string}|{type: 'lang', code: string}|{type: 'scrollDown'|'scrollUp'|'hangup'|'back'}|{type: 'item', query: string}|null}
 */
export function interpret(text) {
    const raw = normalise(text);
    if (!raw) return null;

    if (HANGUP_RE.test(raw) || HANGUP_RE.test(raw.replace(/\s/g, ''))) return { type: 'hangup' };

    if (BACK_RE.test(raw) || BACK_RE.test(raw.replace(/\s/g, ''))) return { type: 'back' };

    const stripped = stripFiller(text);
    if (!stripped) return null;
    const compact = stripped.replace(/\s/g, '');

    for (const [type, pattern] of Object.entries(SCROLL)) {
        if (pattern.test(raw) || pattern.test(stripped) || pattern.test(compact)) return { type };
    }

    const rawCompact = raw.replace(/\s/g, '');
    for (const [key, pattern] of Object.entries(MENU)) {
        if (pattern.test(raw) || pattern.test(rawCompact) || pattern.test(stripped) || pattern.test(compact)) return { type: 'menu', key };
    }

    for (const [code, pattern] of Object.entries(LANGUAGES)) {
        if (pattern.test(stripped) || pattern.test(compact)) return { type: 'lang', code };
    }

    // A short phrase can still be the name of a car, a service or a tab: the page decides whether one matches.
    const words = stripped.split(' ').length;
    if (words <= 6 && compact.length <= 40) return { type: 'item', query: compact };

    return null;
}

/** How long a recognised command must stay unchanged before it is acted on without waiting for the silence. */
export const EARLY_MS = 700;

/** A lone word ("cars", "book") may still be the start of a question, so it waits a little longer. */
export const earlyDelay = (text) => (String(text).trim().split(/\s+/).length <= 1 ? 1200 : EARLY_MS);

/**
 * An unmistakable switch (menu, language, stop) heard so far, or null. Used on interim speech so the page can react
 * as soon as the command is clear instead of after the browser's silence timeout. Anything that could still grow
 * into a question ("show me cars for 100 guests") is not decisive until the final result.
 */
export function decisiveAction(text) {
    const action = interpret(text);

    return action && ['menu', 'lang', 'hangup'].includes(action.type) ? action : null;
}

/** Picks the candidate whose label best matches a spoken query (labels and query compared without spaces). */
export function bestLabelMatch(query, candidates) {
    const wanted = normalise(query).replace(/\s/g, '');
    if (wanted.length < 2) return null;

    let best = null;
    candidates.forEach((candidate) => {
        const label = normalise(candidate.label).replace(/\s/g, '');
        if (label.length < 2) return;

        let score = 0;
        if (label === wanted) score = 1000 + label.length;
        else if (label.includes(wanted) && wanted.length >= 3) score = 500 + wanted.length;
        else if (wanted.includes(label) && label.length >= 3) score = 300 + label.length;

        if (score > 0 && (!best || score > best.score)) best = { candidate, score };
    });

    return best?.candidate ?? null;
}

/* ───────────────────────── DOM side: carries the actions out on the page ───────────────────────── */

const visible = (element) => !!element && element.getClientRects().length > 0 && !element.closest('[hidden]');
const textOf = (element) => (element.getAttribute('aria-label') || element.textContent || '').replace(/[›→←‹]/g, ' ').replace(/\s+/g, ' ').trim();

let toastTimer = null;

/** A small spoken-feedback line near the top of the stage ("Opening Fleet"). */
export function toast(text) {
    if (!text) return;

    let element = document.querySelector('[data-voicenav-toast]');
    if (!element) {
        element = document.createElement('p');
        element.className = 'voicenav-toast';
        element.dataset.voicenavToast = '';
        element.setAttribute('role', 'status');
        element.setAttribute('aria-live', 'polite');
        (document.querySelector('.stage') || document.body).appendChild(element);
    }

    element.textContent = text;
    element.classList.add('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => element.classList.remove('is-visible'), 3600);
}

function scroller() {
    const candidates = [...document.querySelectorAll('dialog[open], .stage-main, .info-tabpanels')];

    return candidates.find((element) => visible(element) && element.scrollHeight > element.clientHeight + 8
        && ['auto', 'scroll'].includes(getComputedStyle(element).overflowY)) || null;
}

function scrollPage(direction) {
    const target = scroller();
    const distance = (target ? target.clientHeight : window.innerHeight) * 0.8 * direction;
    (target || window).scrollBy({ top: distance, behavior: 'smooth' });
}

/** "next" / "previous" on whatever the page is showing: the booking steps, the photos of a car, or the next car/service. */
export function stepPage(direction) {
    const forward = direction > 0;

    const wizard = [...document.querySelectorAll(forward ? '[data-wizard-next]' : '[data-wizard-back]')].find((el) => visible(el) && !el.disabled);
    if (wizard) { wizard.click(); return true; }

    const thumbs = [...document.querySelectorAll('[data-vehicle-thumb]')].filter(visible);
    if (thumbs.length > 1) {
        const current = Math.max(0, thumbs.findIndex((thumb) => thumb.hasAttribute('aria-current')));
        const target = thumbs[(current + (forward ? 1 : -1) + thumbs.length) % thumbs.length];
        target.click();

        return true;
    }

    const deck = [...document.querySelectorAll(forward ? '[data-deck-next]' : '[data-deck-prev]')].find((el) => visible(el) && !el.disabled);
    if (deck) { deck.click(); return true; }

    const link = [...document.querySelectorAll(forward ? 'a[rel="next"]' : 'a[rel="prev"]')].find(visible);
    if (link) { link.click(); return true; }

    return false;
}

/** Closes an open dialog, if any (the stage has no other pop-ups). */
export function closeTop() {
    const dialog = [...document.querySelectorAll('dialog[open]')].pop();
    if (!dialog) return false;
    dialog.close();

    return true;
}

function goBack() {
    if (closeTop()) return true;

    const wizardBack = [...document.querySelectorAll('[data-wizard-back]')].find((el) => visible(el) && !el.disabled);
    if (wizardBack) { wizardBack.click(); return true; }

        const home = document.querySelector('[data-menu-key="home"]');
    if (home && home.pathname !== window.location.pathname) { home.click(); return true; }

    return false;
}

/** Everything on this page that can be opened by saying its name. */
function nameables() {
    const items = [];
    const add = (element, label) => { if (visible(element) && label) items.push({ element, label }); };

    document.querySelectorAll('.vslide-name a').forEach((link) => add(link, textOf(link)));
    document.querySelectorAll('a.service-tile').forEach((link) => add(link, textOf(link.querySelector('.service-tile-title') || link)));
    document.querySelectorAll('.info-tablist label').forEach((label) => add(label, textOf(label)));
    document.querySelectorAll('[data-menu-key]').forEach((link) => add(link, textOf(link)));

    return items;
}

/**
 * Carries out a command from `interpret()`. Returns true when the page handled it (nothing goes to the AI then).
 * `labels` are the page's own phrases for the toasts.
 */
export function perform(action, labels = {}) {
    if (!action) return false;

    switch (action.type) {
        case 'menu': {
            const link = document.querySelector(`[data-menu-key="${action.key}"]`);
            if (!link) return false;
            if (link.pathname === window.location.pathname) {
                toast(labels.here);
                return true;
            }
            toast(`${labels.opening || ''} ${textOf(link)}`.trim());
            link.click();

            return true;
        }
        case 'lang': {
            const link = document.querySelector(`.lang-switch a[lang="${action.code}"]`);
            if (!link) return false;
            if (link.hasAttribute('aria-current')) {
                toast(labels.here);
                return true;
            }
            link.click();
            window.location.href = link.href;

            return true;
        }
        case 'scrollDown':
            scrollPage(1);
            return true;
        case 'scrollUp':
            scrollPage(-1);
            return true;
        case 'back':
            return goBack();
        case 'item': {
            const match = bestLabelMatch(action.query, nameables());
            if (!match) return false;
            toast(`${labels.opening || ''} ${match.label}`.trim());
            match.element.click();

            return true;
        }
        default:
            return false;
    }
}

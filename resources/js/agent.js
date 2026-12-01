import { aiState } from './ai-state';
import { canSpeakLocale, speak as sayAloud, stop as stopVoice, unlock as unlockVoice } from './voice';
import { interpret as interpretNav, decisiveAction, earlyDelay, perform as performNav } from './voice-nav';

/**
 * AI Rental Agent chat panel. Vanilla JS, no framework: sends customer messages to
 * the Laravel backend and renders both plain text and the structured
 * ui_payload the AI's tools attach (vehicle cards, price quotes, booking
 * confirmations, handover notices) as real DOM, not markdown-in-a-bubble.
 */
function initAgent() {
    const root = document.getElementById('agent-app');
    const widget = document.querySelector('[data-chat-widget]');
    if (!root || !widget) return;

    const config = {
        startUrl: root.dataset.startUrl,
        messageUrl: root.dataset.messageUrl,
        historyUrl: root.dataset.historyUrl,
        storageKey: root.dataset.storageKey,
        locale: root.dataset.locale,
        currency: root.dataset.currency,
        showroomUrl: root.dataset.showroomUrl,
        vehicleUrlTemplate: root.dataset.vehicleUrl,
        staffUrl: root.dataset.staffUrl,
        reservationUrlTemplate: root.dataset.reservationUrl,
        labels: {
            placeholder: root.dataset.labelPlaceholder,
            send: root.dataset.labelSend,
            open: root.dataset.labelOpen,
            close: root.dataset.labelClose,
            intro: root.dataset.labelIntro,
            insuranceIncluded: root.dataset.labelInsuranceIncluded,
            maxPassengers: root.dataset.labelMaxPassengers,
            noInsurance: root.dataset.labelNoInsurance,
            day: root.dataset.labelDay,
            noAvailability: root.dataset.labelNoAvailability,
            bookingReceived: root.dataset.labelBookingReceived,
            reference: root.dataset.labelReference,
            thinking: root.dataset.labelThinking,
            handedOver: root.dataset.labelHandedOver,
            statusSent: root.dataset.labelStatusSent,
            statusWaiting: root.dataset.labelStatusWaiting,
            statusReplied: root.dataset.labelStatusReplied,
            draftTitle: root.dataset.labelDraftTitle,
            draftBody: root.dataset.labelDraftBody,
            draftKeep: root.dataset.labelDraftKeep,
            draftDiscard: root.dataset.labelDraftDiscard,
            viewDetails: root.dataset.labelViewDetails,
            vehicleDetailsQuestion: root.dataset.labelVehicleDetailsQuestion,
            bookNow: root.dataset.labelBookNow,
            menuHeading: root.dataset.labelMenuHeading,
            staff: root.dataset.labelStaff,
            error: root.dataset.labelError,
            slow: root.dataset.labelSlow,
            retry: root.dataset.labelRetry,
            mic: root.dataset.labelMic,
            micListening: root.dataset.labelMicListening,
            micDenied: root.dataset.labelMicDenied,
            micNoSpeech: root.dataset.labelMicNospeech,
            voice: root.dataset.labelVoice,
            voiceOn: root.dataset.labelVoiceOn,
            call: root.dataset.labelCall,
            callOn: root.dataset.labelCallOn,
            callEnded: root.dataset.labelCallEnded,
        },
    };

    const speechLocales = { id: 'id-ID', en: 'en-US', ja: 'ja-JP', th: 'th-TH', zh: 'zh-TW' };

    const messagesEl = root.querySelector('[data-messages]');
    const formEl = root.querySelector('[data-chat-form]');
    const inputEl = root.querySelector('[data-chat-input]');
    const submitEl = root.querySelector('[data-chat-submit]');
    const micEl = root.querySelector('[data-chat-mic]');
    const voiceEl = root.querySelector('[data-chat-voice]');
    const callEl = root.querySelector('[data-chat-call]');
    const statusBanner = root.querySelector('[data-status-banner]');
    const chatStatus = root.querySelector('[data-chat-status]');
    const thinkingIndicator = root.querySelector('[data-thinking-indicator]');
    const draftDialog = root.querySelector('[data-draft-dialog]');
    const draftKeep = root.querySelector('[data-draft-keep]');
    const draftDiscard = root.querySelector('[data-draft-discard]');
    const chatLog = root.querySelector('#agent-chat-log');
    const closeButton = widget.querySelector('[data-chat-close]');
    const newChatButton = widget.querySelector('[data-chat-new]');
    const launcher = widget.querySelector('[data-chat-launcher]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let replyingTimer = null;

    /** The AI avatar stays "alive" while a fresh reply is being revealed. */
    function markReplying(duration) {
        root.classList.add('is-replying');
        window.clearTimeout(replyingTimer);
        replyingTimer = window.setTimeout(() => root.classList.remove('is-replying'), duration + 400);
    }

    /**
     * Fill `target` with the text, each word in its own span that fades in one
     * after another. The whole text is in the DOM from the start (same final
     * size, one announcement for screen readers); only the opacity is animated.
     * Returns the total reveal time in ms.
     */
    function revealWords(target, text) {
        let tokens = text.split(/(\s+)/);
        if (tokens.length < 3 && text.length > 8) tokens = text.match(/.{1,4}/gsu) ?? [text];

        const wordCount = tokens.filter((token) => token.trim() !== '').length;
        const step = Math.min(45, 1100 / Math.max(wordCount, 1));
        let index = 0;

        tokens.forEach((token) => {
            if (token.trim() === '') {
                target.appendChild(document.createTextNode(token));
                return;
            }

            const word = document.createElement('span');
            word.className = 'chat-word';
            word.style.setProperty('--w', `${Math.round(index * step)}ms`);
            word.textContent = token;
            target.appendChild(word);
            index += 1;
        });

        return index * step;
    }

    let ready = false;
    let busy = false;
    let handedOver = false;
    let knownMessageCount = 0;
    let pollTimer = null;
    let isOpen = false;
    let draftDialogOpen = false;

    function setChatStatus(text, tone = '') {
        if (!chatStatus) return;

        chatStatus.textContent = text || '';
        chatStatus.className = `chat-status${text ? ` is-${tone}` : ''}`;
        chatStatus.hidden = !text;
    }

    function showDraftDialog() {
        if (!draftDialog) return;

        draftDialogOpen = true;
        draftDialog.hidden = false;
        draftDialog.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => draftKeep?.focus());
    }

    function hideDraftDialog({ focusInput = false } = {}) {
        if (!draftDialog) return;

        draftDialogOpen = false;
        draftDialog.hidden = true;
        draftDialog.setAttribute('aria-hidden', 'true');
        if (focusInput) inputEl.focus();
    }

    function syncPanelState() {
        root.classList.toggle('is-open', isOpen);
        root.dataset.chatState = isOpen ? 'open' : 'closed';
        chatLog?.setAttribute('aria-hidden', String(!isOpen));
        formEl?.setAttribute('aria-hidden', String(!isOpen));
        launcher?.setAttribute('aria-expanded', String(isOpen));
    }

    function openPanel({ focus = false } = {}) {
        isOpen = true;
        syncPanelState();
        scrollToBottom();

        if (focus) {
            requestAnimationFrame(() => inputEl.focus());
        }
    }

    function finishClosePanel({ restoreFocus = true } = {}) {
        isOpen = false;
        endCall();
        stopListening({ discard: true });
        stopReading();
        syncPanelState();
        hideDraftDialog();
        if (restoreFocus) launcher?.focus();
    }

    function closePanel({ confirmDraft = true, restoreFocus = true } = {}) {
        if (confirmDraft && inputEl?.value.trim()) {
            showDraftDialog();
            return;
        }

        finishClosePanel({ restoreFocus });
    }

    closeButton?.addEventListener('click', () => closePanel());
    launcher?.addEventListener('click', () => openPanel({ focus: true }));
    draftKeep?.addEventListener('click', () => hideDraftDialog({ focusInput: true }));
    draftDiscard?.addEventListener('click', () => {
        inputEl.value = '';
        finishClosePanel();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        if (draftDialogOpen) {
            hideDraftDialog({ focusInput: true });
            return;
        }

        if (resultsStage) {
            closeResults();
            return;
        }

        if (isOpen) closePanel();
    });
    syncPanelState();

    function titleCase(value) {
        return String(value ?? '').replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase());
    }

    function money(value) {
        const n = Number(value) || 0;
        const numberLocale = config.locale === 'ja' ? 'ja-JP' : config.locale === 'en' ? 'en-US' : 'id-ID'; // th and zh use the same grouping as id, matching the server-rendered prices
        return `${config.currency} ${new Intl.NumberFormat(numberLocale, { maximumFractionDigits: 0 }).format(n)}`;
    }

    // Cloudflare drops a request that is still unanswered after 100s, so give
    // up just before that and let the customer retry instead of waiting forever.
    const API_TIMEOUT_MS = 95000;

    async function api(url, body) {
        let response;

        try {
            response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify(body || {}),
                signal: AbortSignal.timeout(API_TIMEOUT_MS),
            });
        } catch (err) {
            const error = new Error(err.name === 'TimeoutError' ? 'Request timed out' : 'Network error');
            error.status = err.name === 'TimeoutError' ? 408 : 0;
            throw error;
        }

        if (!response.ok) {
            const payload = await response.json().catch(() => ({}));
            const error = new Error(payload.message || `Request failed (${response.status})`);
            error.status = response.status;
            throw error;
        }

        return response.json();
    }

    function avatarMark() {
        const el = document.createElement('span');
        el.className = 'chat-mark';
        el.textContent = 'AI';
        el.setAttribute('aria-hidden', 'true');
        return el;
    }

    function bubble(role, text, live = false) {
        const wrap = document.createElement('div');
        wrap.className =
            role === 'customer' ? 'flex justify-end' : 'flex items-end justify-start gap-2';

        if (role !== 'customer') {
            wrap.appendChild(avatarMark());
        }

        const inner = document.createElement('div');
        inner.className =
            role === 'customer'
                ? 'max-w-[85%] rounded-2xl rounded-br-sm bg-slate-900 px-3 py-2 text-sm text-white'
                : 'max-w-[85%] rounded-2xl rounded-bl-sm bg-slate-100 px-3 py-2 text-sm text-slate-900';

        if (live && role !== 'customer' && !reducedMotion && text) {
            const duration = revealWords(inner, text);
            const mark = wrap.querySelector('.chat-mark');
            mark?.classList.add('is-speaking');
            window.setTimeout(() => mark?.classList.remove('is-speaking'), duration + 400);
            markReplying(duration);
            inner.addEventListener('click', () => inner.classList.add('is-skipped'), { once: true });
        } else {
            inner.textContent = text;
        }

        wrap.appendChild(inner);
        return wrap;
    }

    function card(children, live = false) {
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-start';
        const inner = document.createElement('div');
        inner.className = 'w-full max-w-[92%] space-y-2';
        children.forEach((c, i) => {
            if (live) {
                c.style.setProperty('--i', String(i));
                c.classList.add('chat-stack-item');
            }
            inner.appendChild(c);
        });
        wrap.appendChild(inner);
        return wrap;
    }

    function vehicleResultCard(vehicle) {
        const el = document.createElement('div');
        el.className = 'overflow-hidden rounded-xl border border-slate-200 bg-white';
        el.innerHTML = `
            ${vehicle.thumbnail_url ? `<img src="${vehicle.thumbnail_url}" alt="${vehicle.name}" class="h-32 w-full object-cover">` : ''}
            <div class="p-3">
                <p class="font-medium text-slate-900">${vehicle.name}</p>
                <p class="mt-0.5 text-xs text-slate-500">${vehicle.seats} ${config.labels.maxPassengers} · ${vehicle.luggage_capacity} 🧳 · ${titleCase(vehicle.transmission)}${vehicle.insurance_included ? ` · ${config.labels.insuranceIncluded}` : ''}</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">${money(vehicle.total_price)} <span class="font-normal text-slate-500">/ ${vehicle.days} ${config.labels.day}</span></p>
                <button type="button" class="mt-2 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50" data-detail-slug="${vehicle.vehicle_slug}">
                    ${config.labels.viewDetails}
                </button>
            </div>
        `;
        el.querySelector('[data-detail-slug]').addEventListener('click', () => {
            sendMessage(config.labels.vehicleDetailsQuestion.replace(':vehicle', vehicle.name));
        });
        return el;
    }

    function vehicleDetailCard(vehicle) {
        const el = document.createElement('div');
        el.className = 'overflow-hidden rounded-xl border border-slate-200 bg-white';

        const images = (vehicle.images || [])
            .slice(0, 4)
            .map((img) => `<img src="${img.url}" alt="${img.alt || vehicle.name}" class="h-20 w-full rounded-lg object-cover">`)
            .join('');

        el.innerHTML = `
            <div class="p-3">
                <p class="font-medium text-slate-900">${vehicle.name}</p>
                <p class="mt-1 text-xs text-slate-500">${vehicle.description || ''}</p>
                <div class="mt-2 grid grid-cols-4 gap-1">${images}</div>
                <dl class="mt-2 grid grid-cols-2 gap-1 text-xs text-slate-500">
                    <div>${vehicle.seats} ${config.labels.maxPassengers} · ${vehicle.luggage_capacity} 🧳</div>
                    <div>${titleCase(vehicle.transmission)} · ${titleCase(vehicle.fuel_type)}</div>
                    <div>${vehicle.insurance_included ? config.labels.insuranceIncluded : config.labels.noInsurance}</div>
                    <div>${[vehicle.body_type ? titleCase(vehicle.body_type) : '', vehicle.model_year || ''].filter(Boolean).join(' · ')}</div>
                </dl>
            </div>
        `;
        return el;
    }

    function availabilityCard(payload) {
        const el = document.createElement('div');
        el.className = 'rounded-xl border border-slate-200 bg-white p-3';

        if (!payload.available) {
            el.innerHTML = `<p class="text-sm text-slate-600">${config.labels.noAvailability}</p>`;
            return el;
        }

        const q = payload.quote;
        el.innerHTML = `
            <p class="font-medium text-slate-900">${q.name}</p>
            <p class="text-xs text-slate-500">${q.pickup_date} → ${q.return_date} · ${q.days} ${config.labels.day}</p>
            <p class="mt-1 text-base font-semibold text-slate-900">${money(q.grand_total)}</p>
        `;
        const savings = (q.long_rental_discount?.amount || 0) + (q.promo?.amount || 0);
        if (savings > 0 || q.extras_total > 0) {
            const note = document.createElement('p');
            note.className = 'text-xs text-slate-500';
            note.textContent = [
                q.extras_total > 0 ? `+ ${money(q.extras_total)}` : '',
                savings > 0 ? `− ${money(savings)}` : '',
            ].filter(Boolean).join('  ');
            el.appendChild(note);
        }
        return el;
    }

    function bookingConfirmationCard(payload) {
        const b = payload.booking;
        const el = document.createElement('div');
        el.className = 'rounded-xl border border-emerald-200 bg-emerald-50 p-3';
        el.innerHTML = `
            <p class="text-sm font-semibold text-emerald-900">${config.labels.bookingReceived}</p>
            <p class="mt-1 text-xs text-emerald-800">${config.labels.reference}: ${b.booking_reference} · ${b.name}</p>
            <p class="text-xs text-emerald-800">${b.pickup_date} → ${b.return_date} · ${b.days} ${config.labels.day}</p>
            <p class="mt-1 text-sm font-semibold text-emerald-900">${money(b.total_price)}</p>
        `;
        return el;
    }

    function handoverCard(payload) {
        const el = document.createElement('div');
        el.className = 'rounded-xl border border-orange-200 bg-orange-50 p-3 text-xs text-orange-800';
        el.textContent = config.labels.handedOver;
        return el;
    }

    /**
     * Search results get the middle of the screen: a dimmed backdrop and a row
     * of large cards that rise in one after another. The chat keeps its own
     * compact copy, so history stays readable. Only live replies open it.
     */
    let resultsStage = null;
    let resultsReturnFocus = null;

    function closeResults({ restoreFocus = true } = {}) {
        if (!resultsStage) return;

        const stage = resultsStage;
        resultsStage = null;
        document.body.classList.remove('has-results');
        stage.classList.add('is-closing');
        window.setTimeout(() => stage.remove(), reducedMotion ? 0 : 280);

        if (restoreFocus && resultsReturnFocus?.isConnected) resultsReturnFocus.focus();
        resultsReturnFocus = null;
    }

    function openResults(payload) {
        closeResults({ restoreFocus: false });
        resultsReturnFocus = document.activeElement;

        const vehicleUrl = (slug) => config.vehicleUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
        const reservationUrl = (slug) => config.reservationUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
        const group = config.locale === 'id' ? '.' : ',';
        const heading = `${payload.pickup_date} → ${payload.return_date}`;

        const stage = document.createElement('div');
        stage.className = 'results-stage';
        stage.setAttribute('role', 'dialog');
        stage.setAttribute('aria-label', heading);

        const backdrop = document.createElement('div');
        backdrop.className = 'results-backdrop';
        backdrop.addEventListener('click', () => closeResults());

        const panel = document.createElement('div');
        panel.className = 'results-panel';

        const head = document.createElement('div');
        head.className = 'results-head';
        const title = document.createElement('p');
        title.className = 'results-title';
        title.textContent = heading;
        const count = document.createElement('span');
        count.className = 'results-count';
        count.textContent = String(payload.vehicles.length);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'results-close';
        close.setAttribute('aria-label', config.labels.close);
        close.innerHTML = '<span aria-hidden="true">×</span>';
        close.addEventListener('click', () => closeResults());
        head.append(title, count, close);

        const row = document.createElement('div');
        row.className = 'results-row';

        const goTo = (link) => (event) => {
            closePanel({ confirmDraft: false, restoreFocus: false });
            closeResults({ restoreFocus: false });

            if (link.pathname !== window.location.pathname && window.rentalStage) {
                event.preventDefault();
                window.rentalStage.leave(link.href);
            }
        };

        payload.vehicles.forEach((vehicle, index) => {
            const item = document.createElement('article');
            item.className = 'results-card';
            item.style.setProperty('--i', String(index));

            if (vehicle.thumbnail_url) {
                const photo = document.createElement('div');
                photo.className = 'results-photo';
                const img = document.createElement('img');
                img.src = vehicle.thumbnail_url;
                img.alt = vehicle.name;
                photo.appendChild(img);
                item.appendChild(photo);
            }

            const body = document.createElement('div');
            body.className = 'results-body';

            const name = document.createElement('h3');
            name.textContent = vehicle.name;

            const specs = document.createElement('p');
            specs.className = 'results-specs';
            specs.textContent = [
                `${vehicle.seats} ${config.labels.maxPassengers}`,
                titleCase(vehicle.transmission),
                vehicle.insurance_included ? config.labels.insuranceIncluded : '',
            ].filter(Boolean).join(' · ');

            const price = document.createElement('p');
            price.className = 'results-price';
            const total = document.createElement('strong');
            total.textContent = money(vehicle.total_price);
            total.dataset.countup = String(Number(vehicle.total_price) || 0);
            total.dataset.countupGroup = group;
            const per = document.createElement('small');
            per.textContent = `/ ${vehicle.days} ${config.labels.day}`;
            price.append(total, per);

            const actions = document.createElement('div');
            actions.className = 'results-actions';
            const details = document.createElement('a');
            details.href = vehicleUrl(vehicle.vehicle_slug);
            details.className = 'btn btn-ghost btn-sm';
            details.textContent = config.labels.viewDetails;
            details.addEventListener('click', goTo(details));
            const book = document.createElement('a');
            book.href = reservationUrl(vehicle.vehicle_slug);
            book.className = 'btn btn-primary btn-sm';
            book.textContent = config.labels.bookNow;
            book.addEventListener('click', goTo(book));
            actions.append(details, book);

            body.append(name, specs, price, actions);
            item.appendChild(body);
            row.appendChild(item);
        });

        const prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'deck-arrow results-arrow results-prev';
        prev.setAttribute('aria-hidden', 'true');
        prev.tabIndex = -1;
        prev.textContent = '←';
        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'deck-arrow results-arrow results-next';
        next.setAttribute('aria-hidden', 'true');
        next.tabIndex = -1;
        next.textContent = '→';
        const scrollRow = (direction) => row.scrollBy({ left: direction * row.clientWidth * 0.8, behavior: reducedMotion ? 'auto' : 'smooth' });
        prev.addEventListener('click', () => scrollRow(-1));
        next.addEventListener('click', () => scrollRow(1));

        panel.append(head, row);
        if (payload.vehicles.length > 1) panel.append(prev, next);
        stage.append(backdrop, panel);
        document.body.appendChild(stage);
        document.body.classList.add('has-results');
        resultsStage = stage;

        requestAnimationFrame(() => {
            close.focus({ preventScroll: true });
            stage.querySelectorAll('[data-countup]').forEach((el) => window.rentalMotion?.countUp(el));
        });
    }

    function renderUiPayload(uiPayload, live = false) {
        if (!uiPayload || !uiPayload.length) return;

        uiPayload.forEach((payload) => {
            if (payload.type === 'vehicle_results') {
                messagesEl.appendChild(card(payload.vehicles.map(vehicleResultCard), live));
                if (live && payload.vehicles.length) openResults(payload);
            } else if (payload.type === 'vehicle_detail') {
                messagesEl.appendChild(card([vehicleDetailCard(payload.vehicle)], live));
            } else if (payload.type === 'availability') {
                messagesEl.appendChild(card([availabilityCard(payload)], live));
            } else if (payload.type === 'booking_confirmation') {
                messagesEl.appendChild(card([bookingConfirmationCard(payload)], live));
            } else if (payload.type === 'handover') {
                messagesEl.appendChild(card([handoverCard(payload)], live));
            }
        });
    }

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function setBusy(value) {
        busy = value;
        const disabled = busy || !ready || handedOver;
        inputEl.disabled = disabled;
        submitEl.disabled = disabled;
        if (micEl) micEl.disabled = disabled;
        if (voiceEl) voiceEl.disabled = !ready;
        if (callEl) callEl.disabled = !ready || handedOver;
        if (disabled) stopListening({ discard: true });
        if (launcher) launcher.disabled = busy || !ready;
        if (newChatButton) newChatButton.disabled = busy || !ready;
        document.querySelectorAll('[data-ask-form] input, [data-ask-form] button').forEach((el) => { el.disabled = disabled; });
        root.setAttribute('aria-busy', String(busy));
        document.body.classList.toggle('is-thinking', busy);
        if (thinkingIndicator) {
            thinkingIndicator.hidden = !busy;
        }
        document.querySelectorAll('[data-hero-quick-message], [data-ask-ai-button], [data-quick-message]')
            .forEach((button) => { button.disabled = disabled; });
        submitEl.textContent = busy ? config.labels.thinking : config.labels.send;
        if (busy) scrollToBottom();
    }

    function showHandedOverBanner() {
        handedOver = true;
        endCall({ quiet: true });
        statusBanner.textContent = config.labels.handedOver;
        statusBanner.classList.remove('hidden');
        setChatStatus(config.labels.statusWaiting, 'waiting');
        setBusy(busy);
        startPolling();
    }

    function clearHandedOverBanner() {
        handedOver = false;
        statusBanner.classList.add('hidden');
        setBusy(busy);
        stopPolling();
    }

    function startPolling() {
        if (pollTimer) return;
        pollTimer = setInterval(pollForStaffReplies, 4000);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    async function pollForStaffReplies() {
        const customerToken = localStorage.getItem(config.storageKey);
        if (!customerToken) return;

        try {
            const response = await fetch(`${config.historyUrl}?customer_token=${encodeURIComponent(customerToken)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;

            const data = await response.json();

            if (data.messages.length > knownMessageCount) {
                const newMessages = data.messages.slice(knownMessageCount);
                newMessages.forEach((message) => renderMessage(message, true));
                if (newMessages.some((message) => message.role === 'staff')) {
                    setChatStatus(config.labels.statusReplied, 'replied');
                }
                window.rentalSound?.play('incoming');
                knownMessageCount = data.messages.length;
                scrollToBottom();
            }

            if (data.status !== 'handed_over') {
                clearHandedOverBanner();
            }
        } catch {
            // transient network hiccup — try again on the next tick
        }
    }

    function renderMessage(message, live = false) {
        if (message.role === 'customer') {
            messagesEl.appendChild(bubble('customer', message.content));
        } else if (message.role === 'assistant') {
            if (message.content) {
                messagesEl.appendChild(bubble('assistant', message.content, live));
            }
            renderUiPayload(message.ui_payload, live);
            const chips = actionChips(message.suggested_actions);
            if (chips) messagesEl.appendChild(chips);
        } else if (message.role === 'staff') {
            messagesEl.appendChild(card([staffBubble(message.content)], live));
            setChatStatus(config.labels.statusReplied, 'replied');
        } else if (message.role === 'system') {
            messagesEl.appendChild(bubble('assistant', message.content));
        }
    }

    function quickMenuCard() {
        const template = document.querySelector('[data-quick-menu-items]');
        if (!template) return null;

        const el = document.createElement('div');
        el.className = 'overflow-hidden rounded-xl border border-slate-200 bg-white';

        const heading = document.createElement('p');
        heading.className = 'border-b border-slate-100 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-400';
        heading.textContent = config.labels.menuHeading;
        el.appendChild(heading);

        const list = document.createElement('div');
        list.className = 'divide-y divide-slate-100';

        template.content.querySelectorAll('[data-quick-message]').forEach((source) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'flex w-full items-center justify-between px-3 py-2.5 text-left text-sm text-slate-700 hover:bg-orange-50';
            item.innerHTML = `<span>${source.textContent}</span><span class="text-slate-300">›</span>`;
            item.addEventListener('click', () => sendMessage(source.dataset.quickMessage));
            list.appendChild(item);
        });

        el.appendChild(list);
        return el;
    }

    function staffBubble(text) {
        const el = document.createElement('div');
        el.className = 'rounded-2xl rounded-bl-sm border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-900';
        el.innerHTML = `<p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide text-sky-500">${config.labels.staff}</p>${text}`;
        return el;
    }

    const sceneNames = { home: 'reception', showroom: 'reception', info: 'reception', vehicles: 'vehicles', vehicle: 'vehicle_detail', services: 'services', service: 'service_detail', reservation: 'reservation', staff: 'handover' };

    /**
     * Where the customer is in the showroom, so the agent can answer for "this
     * vehicle" or the reservation on screen. Never includes name or contact data.
     */
    function uiContext() {
        const pageScene = document.querySelector('[data-showroom]')?.dataset.scene || 'showroom';
        const context = { scene: sceneNames[pageScene] || 'reception' };

        const lastSegment = decodeURIComponent(window.location.pathname.split('/').pop());
        if (pageScene === 'vehicle') context.selected_vehicle = lastSegment;
        if (pageScene === 'service') context.selected_service = Number(lastSegment);

        if (pageScene === 'reservation') {
            try {
                const draft = JSON.parse(sessionStorage.getItem(`reservation_draft_${root.dataset.rentalSlug}`) || 'null');
                const { pickup_date, return_date, passengers, units, vehicle_slug } = draft?.values || {};
                context.reservation = { pickup_date, return_date, passengers, units, vehicle_slug };
                if (vehicle_slug) context.selected_vehicle = vehicle_slug;
            } catch { /* no draft to share */ }
        }

        return context;
    }

    function actionChips(actions) {
        if (!actions || !actions.length) return null;

        const vehicleUrl = (slug) => config.vehicleUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
        const reservationUrl = (slug) => config.reservationUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
        const targets = {
            view_vehicle: [config.labels.viewDetails, (action) => vehicleUrl(action.vehicle)],
            reserve: [config.labels.bookNow, (action) => reservationUrl(action.vehicle)],
            staff: [config.labels.staff, () => config.staffUrl],
        };

        const wrap = document.createElement('div');
        wrap.className = 'flex flex-wrap gap-2 pl-10';

        actions.forEach((action) => {
            const target = targets[action.action];
            if (!target) return;
            const link = document.createElement('a');
            link.href = target[1](action);
            link.className = 'rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50';
            link.textContent = target[0];
            link.addEventListener('click', (event) => {
                closePanel({ confirmDraft: false, restoreFocus: false });

                // Another page: walk there the way the menu does. A panel on
                // this page is just a hash change, so leave it to the browser.
                if (link.pathname !== window.location.pathname && window.rentalStage) {
                    event.preventDefault();
                    window.rentalStage.leave(link.href);
                }
            });
            wrap.appendChild(link);
        });

        return wrap.childElementCount ? wrap : null;
    }

    function errorCard(text, err) {
        const el = document.createElement('div');
        el.className = 'rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900';

        const message = document.createElement('p');
        message.textContent = err.status === 429 ? config.labels.slow : config.labels.error;

        const actions = document.createElement('div');
        actions.className = 'mt-3 flex flex-wrap gap-2';

        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'rounded-full bg-slate-900 px-3 py-1.5 text-xs font-medium text-white';
        retry.textContent = config.labels.retry;
        retry.addEventListener('click', () => {
            el.remove();
            sendMessage(text, { retry: true });
        });

        const staff = document.createElement('a');
        staff.href = config.staffUrl;
        staff.className = 'rounded-full border border-rose-300 bg-white px-3 py-1.5 text-xs font-medium text-rose-900';
        staff.textContent = config.labels.staff;
        staff.addEventListener('click', (event) => {
            closePanel({ confirmDraft: false, restoreFocus: false });

            if (window.rentalStage) {
                event.preventDefault();
                window.rentalStage.leave(staff.href);
            }
        });

        actions.append(retry, staff);
        el.append(message, actions);
        return el;
    }

    const REPLY_POLL_MS = 1500;
    const REPLY_WAIT_MS = 125000;

    /**
     * The agent answers off the web request: wait here until the conversation
     * reports a finished reply, then show whatever the server added since.
     */
    async function receiveQueuedReply(customerToken) {
        const deadline = Date.now() + REPLY_WAIT_MS;

        while (Date.now() < deadline) {
            await new Promise((resolve) => setTimeout(resolve, REPLY_POLL_MS));

            let data;
            try {
                const response = await fetch(`${config.historyUrl}?customer_token=${encodeURIComponent(customerToken)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (response.status === 429) continue;
                if (!response.ok) continue;
                data = await response.json();
            } catch {
                continue; // transient network hiccup — keep waiting
            }

            if (data.reply_status === 'processing') continue;

            if (data.reply_status === 'failed') {
                const error = new Error('agent_unavailable');
                error.status = 503;
                throw error;
            }

            // The customer's own message is already on screen; show the rest.
            data.messages.slice(knownMessageCount).filter((message) => message.role !== 'customer').forEach((message) => renderMessage(message, true));
            knownMessageCount = data.messages.length;

            if (data.status === 'handed_over') {
                showHandedOverBanner();
            }

            return;
        }

        const error = new Error('Request timed out');
        error.status = 408;
        throw error;
    }

    async function sendMessage(text, { retry = false, spoken = false } = {}) {
        if (!text.trim() || handedOver || busy || !ready) return;
        stopReading();

        const customerToken = localStorage.getItem(config.storageKey);
        if (!customerToken) return;

        openPanel();
        if (!retry) messagesEl.appendChild(bubble('customer', text));
        window.rentalSound?.play('sent');
        scrollToBottom();
        setBusy(true);
        const endThinking = aiState.track('thinking');

        try {
            const data = await api(config.messageUrl, { customer_token: customerToken, message: text, ...uiContext() });

            if (data.pending) {
                await receiveQueuedReply(customerToken);
            } else {
                renderMessage(data.message, true);
                knownMessageCount += 2; // the customer message just sent + the reply just rendered
                if (inCall) {
                    // In a call the agent always answers aloud, then the mic opens again by itself.
                    lastActivity = Date.now();
                    if (data.status === 'handed_over') endCall({ quiet: true });
                    else if (data.message.content) readAloud(data.message.content, continueCall);
                    else continueCall();
                } else if (voiceReplies || spoken) {
                    readAloud(data.message.content);
                }
                if (data.status === 'handed_over') {
                    showHandedOverBanner();
                }
            }

            setChatStatus(config.labels.statusSent, 'sent');
            window.rentalSound?.play('incoming');
        } catch (err) {
            messagesEl.appendChild(errorCard(text, err));
            endCall({ quiet: true });
        } finally {
            endThinking();
            setBusy(false);
            scrollToBottom();
        }
    }

    async function boot() {
        let customerToken = localStorage.getItem(config.storageKey);

        if (!customerToken) {
            const data = await api(config.startUrl, { locale: config.locale });
            customerToken = data.customer_token;
            localStorage.setItem(config.storageKey, customerToken);
            messagesEl.appendChild(bubble('assistant', config.labels.intro));
            const menu = quickMenuCard();
            if (menu) messagesEl.appendChild(card([menu]));
            return;
        }

        try {
            const response = await fetch(`${config.historyUrl}?customer_token=${encodeURIComponent(customerToken)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) throw new Error('history_unavailable');

            const data = await response.json();

            if (!data.messages.length) {
                messagesEl.appendChild(bubble('assistant', config.labels.intro));
                const menu = quickMenuCard();
                if (menu) messagesEl.appendChild(card([menu]));
            } else {
                data.messages.forEach((message) => renderMessage(message));
            }
            knownMessageCount = data.messages.length;

            if (data.status === 'handed_over') {
                showHandedOverBanner();
            }
            if (data.messages.some((message) => message.role === 'staff')) {
                setChatStatus(config.labels.statusReplied, 'replied');
            }

            // The page was reloaded while the agent was still answering.
            if (data.reply_status === 'processing') {
                await receiveQueuedReply(customerToken).catch(() => {});
            }
        } catch {
            localStorage.removeItem(config.storageKey);
            return boot();
        }

        scrollToBottom();
    }

    /** Forget the current conversation and start a fresh one with a new customer token. */
    async function startNewChat() {
        if (busy || !ready) return;

        ready = false;
        setBusy(true);
        closeResults({ restoreFocus: false });
        stopPolling();
        localStorage.removeItem(config.storageKey);
        messagesEl.replaceChildren();
        knownMessageCount = 0;
        handedOver = false;
        statusBanner.classList.add('hidden');
        setChatStatus('');
        inputEl.value = '';

        try {
            await boot();
            ready = true;
        } catch {
            statusBanner.textContent = root.dataset.labelConnectionError;
            statusBanner.classList.remove('hidden');
            messagesEl.appendChild(bubble('assistant', config.labels.intro));
        } finally {
            setBusy(false);
            scrollToBottom();
            if (ready) inputEl.focus();
        }
    }

    newChatButton?.addEventListener('click', startNewChat);


    // Voice input: the browser's speech recognition turns what the customer says
    // into text, which then goes through the same path as a typed message.
    // The button stays hidden where the browser has no speech recognition.
    const SpeechRecognitionClass = window.SpeechRecognition || window.webkitSpeechRecognition;
    let recognition = null;
    let micFailure = null;
    let micDiscard = false;

    function setListening(value) {
        micEl.classList.toggle('is-listening', value);
        micEl.setAttribute('aria-pressed', String(value));
        const label = value ? config.labels.micListening : config.labels.mic;
        micEl.setAttribute('aria-label', label);
        micEl.title = label;
        inputEl.placeholder = value ? config.labels.micListening : config.labels.placeholder;
    }

    function stopListening({ discard = false } = {}) {
        micDiscard = discard;
        if (discard) recognition?.abort();
        else recognition?.stop();
    }

    function startListening() {
        if (!SpeechRecognitionClass || recognition || !ready || busy || handedOver) return;

        stopReading();
        window.dispatchEvent(new CustomEvent('agent:chat-mic-start'));

        const session = new SpeechRecognitionClass();
        const startedAt = Date.now();
        let transcript = '';
        micFailure = null;
        micDiscard = false;
        session.lang = speechLocales[config.locale] || 'en-US';
        session.interimResults = true;
        session.continuous = false;
        session.maxAlternatives = 1;

        let earlyTimer = null;
        session.onresult = (event) => {
            transcript = Array.from(event.results).map((result) => result[0].transcript).join('').trim();
            inputEl.value = transcript;

            // A clear menu/language command is acted on as soon as it is recognised, without the silence timeout.
            window.clearTimeout(earlyTimer);
            const finished = Array.from(event.results).every((result) => result.isFinal !== false);
            if (finished || !decisiveAction(transcript)) return;

            earlyTimer = window.setTimeout(() => {
                if (recognition !== session || busy || handedOver) return;
                const hint = document.querySelector('[data-nav-mic]')?.dataset ?? {};
                if (!performNav(decisiveAction(transcript), { opening: hint.opening, here: hint.here })) return;

                micDiscard = true;
                inputEl.value = '';
                stopReading();
                session.abort();
                if (inCall) continueCall();
            }, earlyDelay(transcript));
        };
        session.onerror = (event) => {
            micFailure = event.error;
        };
        session.onend = () => {
            window.clearTimeout(earlyTimer);
            recognition = null;
            setListening(false);

            if (micDiscard) return;

            if (micFailure === 'not-allowed' || micFailure === 'service-not-allowed') {
                endCall({ quiet: true });
                setChatStatus(config.labels.micDenied, 'error');
            } else if (!transcript && micFailure === 'aborted' && inCall) {
                // The browser cut the mic short (another recognition started, or the voice began): a call never stays dead.
                continueCall();
            } else if (!transcript && micFailure !== 'aborted') {
                if (inCall) {
                    // Nobody spoke. The mic stays on for a natural conversation, but never open for nothing:
                    // hang up after two minutes of silence, or when the browser keeps refusing to listen.
                    fastFails = Date.now() - startedAt < 1500 ? fastFails + 1 : 0;
                    if (fastFails >= 3 || Date.now() - lastActivity >= CALL_IDLE_MS) endCall();
                    else continueCall();
                } else {
                    setChatStatus(config.labels.micNoSpeech, 'error');
                }
            } else if (transcript && !busy && !handedOver) {
                fastFails = 0;
                lastActivity = Date.now();
                inputEl.value = '';

                if (handleVoiceCommand(transcript)) {
                    // A menu or language switch: done right here, no round trip to the AI.
                    if (inCall) continueCall();
                } else {
                    sendMessage(transcript, { spoken: true });
                }
            }
        };

        recognition = session;
        setListening(true);
        try {
            session.start();
        } catch {
            recognition = null;
            setListening(false);
        }
    }

    function toggleMic() {
        unlockVoice(); // a tap now lets the spoken answer start later on iPhone
        if (recognition) stopListening();
        else startListening();
    }

    if (micEl && SpeechRecognitionClass) {
        micEl.hidden = false;
        micEl.addEventListener('click', toggleMic);
    }

    // Voice replies: the agent reads its answers aloud (device voice, or the site's cloud voice when switched on).
    // Off by default and remembered per browser; when the customer speaks with the mic the answer is read once regardless.
    const voiceStorageKey = 'rental_voice_reply';
    const voiceLocale = speechLocales[config.locale] || 'en-US';
    let voiceReplies = false;
    try {
        voiceReplies = localStorage.getItem(voiceStorageKey) === 'on';
    } catch {
        voiceReplies = false;
    }

    function stopReading() {
        stopVoice();
        voiceEl?.classList.remove('is-speaking');
    }

    function readAloud(text, then) {
        if (!text || !isOpen) return;

        sayAloud(text, {
            lang: voiceLocale,
            preference: 'female',
            onstart: () => voiceEl?.classList.add('is-speaking'),
            onend: () => {
                voiceEl?.classList.remove('is-speaking');
                lastActivity = Date.now();
                then?.();
            },
        });
    }

    // Voice call: one tap, then talk. The agent greets, listens, answers aloud and listens again,
    // until the customer hangs up (tap again), closes the chat, or two minutes pass in silence.
    let inCall = false;
    let lastActivity = Date.now();
    let fastFails = 0;
    const CALL_IDLE_MS = 120000;
    const HANDSFREE_KEY = 'rental_handsfree';

    function handleVoiceCommand(text) {
        // Switching menu or language by voice works from the chat and the call too, even mid-conversation.
        const navigation = interpretNav(text);
        if (navigation && (navigation.type === 'menu' || navigation.type === 'lang')) {
            const hint = document.querySelector('[data-nav-mic]')?.dataset ?? {};
            if (performNav(navigation, { opening: hint.opening, here: hint.here })) {
                stopReading();
                return true;
            }
        }

        return false;
    }

    function renderCallButton() {
        if (!callEl) return;

        const label = inCall ? config.labels.callOn : config.labels.call;
        callEl.classList.toggle('is-calling', inCall);
        callEl.setAttribute('aria-pressed', String(inCall));
        callEl.setAttribute('aria-label', label);
        callEl.title = label;
    }

    function continueCall() {
        if (!inCall) return;
        window.setTimeout(() => {
            if (inCall && !busy && !recognition) startListening();
        }, 350);
    }

    function endCall({ quiet = false } = {}) {
        if (!inCall) return;

        inCall = false;
        try {
            sessionStorage.removeItem(HANDSFREE_KEY);
        } catch {
            // the flag is only a convenience
        }
        stopListening({ discard: true });
        stopReading();
        renderCallButton();
        if (!quiet) setChatStatus(config.labels.callEnded, 'sent');
    }

    function startCall({ resume = false } = {}) {
        if (inCall || !ready || busy || handedOver || !SpeechRecognitionClass) return;

        unlockVoice();
        openPanel();
        inCall = true;
        lastActivity = Date.now();
        fastFails = 0;
        setChatStatus('', '');
        renderCallButton();
        try {
            sessionStorage.setItem(HANDSFREE_KEY, 'on');
        } catch {
            // the flag is only a convenience
        }

        // The greeting is the chat's own intro line; when resuming on another page, or with nothing to say, the mic simply opens.
        if (!resume && knownMessageCount === 0 && config.labels.intro) readAloud(config.labels.intro, continueCall);
        else startListening();
    }

    function toggleCall() {
        if (inCall) endCall();
        else startCall();
    }

    // The mic should never keep listening in a hidden tab: pause there, carry on when the customer comes back.
    document.addEventListener('visibilitychange', () => {
        if (!inCall) return;
        if (document.hidden) {
            stopListening({ discard: true });
            stopReading();
        } else {
            lastActivity = Date.now();
            continueCall();
        }
    });

    // Moving to another page in the same visit: pick the conversation up again, but only where the browser
    // already allows the microphone (a first visit always needs one tap).
    async function resumeCall() {
        let wanted = false;
        try {
            wanted = sessionStorage.getItem(HANDSFREE_KEY) === 'on';
        } catch {
            wanted = false;
        }
        if (!wanted || !SpeechRecognitionClass || !navigator.permissions?.query) return;

        try {
            const status = await navigator.permissions.query({ name: 'microphone' });
            if (status.state === 'granted') startCall({ resume: true });
        } catch {
            // no permission API (Safari): the customer taps again
        }
    }

    if (callEl && SpeechRecognitionClass) {
        // A call without a voice to answer would be silent: show the button only where the language can be spoken.
        canSpeakLocale(speechLocales[config.locale] || 'en-US').then((possible) => {
            callEl.hidden = !possible;
        });
        renderCallButton();
        callEl.addEventListener('click', toggleCall);
    }

    function renderVoiceButton() {
        if (!voiceEl) return;

        const label = voiceReplies ? config.labels.voiceOn : config.labels.voice;
        voiceEl.classList.toggle('is-on', voiceReplies);
        voiceEl.setAttribute('aria-pressed', String(voiceReplies));
        voiceEl.setAttribute('aria-label', label);
        voiceEl.title = label;
    }

    if (voiceEl) {
        canSpeakLocale(voiceLocale).then((possible) => {
            voiceEl.hidden = !possible;
            renderVoiceButton();
        });
        voiceEl.addEventListener('click', () => {
            voiceReplies = !voiceReplies;
            try {
                localStorage.setItem(voiceStorageKey, voiceReplies ? 'on' : 'off');
            } catch {
                // remembering the choice is best effort
            }
            renderVoiceButton();
            if (voiceReplies) unlockVoice();
            else stopReading();
        });
    }

    formEl.addEventListener('submit', (event) => {
        event.preventDefault();
        unlockVoice();
        if (!ready || busy || handedOver || !inputEl.value.trim()) return;
        const text = inputEl.value;
        inputEl.value = '';
        sendMessage(text);
    });

    document.querySelectorAll('[data-ask-ai-button]').forEach((button) => {
        button.addEventListener('click', () => {
            const vehicleCard = button.closest('[data-vehicle-card]');
            const vehicleName = vehicleCard?.dataset.vehicleName || '';
            openPanel();
            sendMessage(`Tell me more about the ${vehicleName}`);
        });
    });

    // Hero quick-start menu — same topics as the in-chat menu, always
    // visible up front so passengers see what the AI can do immediately.
    document.querySelectorAll('[data-hero-quick-message]').forEach((button) => {
        button.addEventListener('click', () => {
            openPanel();
            sendMessage(button.dataset.heroQuickMessage);
        });
    });

    // A menu pick in the same scene: the agent answers right where the customer stands.
    window.addEventListener('agent:ask', (event) => sendMessage(event.detail.message));

    // Voice navigation (header mic): anything that is not a menu command goes to the agent, answered aloud.
    window.addEventListener('agent:voice-ask', (event) => {
        unlockVoice();
        if (!ready || busy || handedOver) return;
        openPanel();
        sendMessage(event.detail.message, { spoken: true });
    });

    setBusy(true);
    boot().then(() => {
        ready = true;
        scrollToBottom();
    }).catch(() => {
        statusBanner.textContent = root.dataset.labelConnectionError;
        statusBanner.classList.remove('hidden');
        messagesEl.appendChild(bubble('assistant', config.labels.intro));
    }).finally(() => {
        setBusy(false);

        // The customer chose this topic from the menu on the previous scene:
        // let the new scene settle for a beat, then carry on the conversation.
        const topic = window.takePendingAgentTopic?.();
        if (topic && ready) window.setTimeout(() => sendMessage(topic), 650);
        if (ready) resumeCall();
    });
}

document.addEventListener('DOMContentLoaded', initAgent);

function initVehicleGallery() {
    document.querySelectorAll('[data-vehicle-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-vehicle-gallery-main]');
        const thumbs = [...gallery.querySelectorAll('[data-vehicle-thumb]')];
        if (!main) return;

        thumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                main.src = thumb.dataset.src;
                main.alt = thumb.dataset.alt || '';
                thumbs.forEach((other) => other.toggleAttribute('aria-current', other === thumb));
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', initVehicleGallery);

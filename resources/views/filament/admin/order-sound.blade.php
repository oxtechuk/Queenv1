@if (auth()->check() && auth()->user()->can('orders.view'))
    <script>
        (() => {
            if (window.__qsOrderSoundInit) return;
            window.__qsOrderSoundInit = true;

            const pingUrl = @js(route('admin.orders.ping'));
            const ordersBaseUrl = @js(url('/lunchlab/orders'));
            const STORAGE_KEY = 'qs_admin_sound_enabled';
            const LAST_ID_KEY = 'qs_admin_last_order_id';
            let audioCtx = null;

            const isSoundEnabled = () => {
                try {
                    return localStorage.getItem(STORAGE_KEY) !== '0';
                } catch {
                    return true;
                }
            };

            const setSoundEnabled = (enabled) => {
                try {
                    localStorage.setItem(STORAGE_KEY, enabled ? '1' : '0');
                } catch {
                    /* ignore */
                }
                updateToggleButtons();
            };

            const unlockAudio = () => {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return null;
                if (!audioCtx) audioCtx = new Ctx();
                if (audioCtx.state === 'suspended') {
                    audioCtx.resume().catch(() => {});
                }
                return audioCtx;
            };

            const playChime = () => {
                if (!isSoundEnabled()) return;
                const ctx = unlockAudio();
                if (!ctx) return;
                if (ctx.state === 'suspended') {
                    ctx.resume().catch(() => {});
                }

                const now = ctx.currentTime;
                const notes = [880, 1108.73, 1318.51];
                notes.forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                    gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
                    gain.gain.exponentialRampToValueAtTime(0.18, now + idx * 0.11 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.45);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.11);
                    osc.stop(now + idx * 0.11 + 0.48);
                });
            };

            const showToast = (data) => {
                const existing = document.getElementById('qs-order-alert-toast');
                if (existing) existing.remove();

                const box = document.createElement('div');
                box.id = 'qs-order-alert-toast';
                box.className = 'qs-order-alert-toast';
                const num = data.latestOrderNumber || '';
                const name = data.customerName || '';
                const label = document.documentElement.lang === 'en'
                    ? `New order ${num} from ${name}`
                    : `طلب جديد ${num} من ${name}`;

                const span = document.createElement('span');
                span.textContent = label;
                const link = document.createElement('a');
                link.href = data.latestOrderId ? `${ordersBaseUrl}/${data.latestOrderId}` : ordersBaseUrl;
                link.textContent = document.documentElement.lang === 'en' ? 'View' : 'عرض الطلب';

                box.appendChild(span);
                box.appendChild(link);
                document.body.appendChild(box);
                setTimeout(() => box.remove(), 8000);
            };

            const updateToggleButtons = () => {
                const enabled = isSoundEnabled();
                document.querySelectorAll('[data-qs-sound-toggle]').forEach((btn) => {
                    btn.classList.toggle('is-muted', !enabled);
                    btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
                    btn.textContent = enabled
                        ? (document.documentElement.lang === 'en' ? '🔔 Alert ON' : '🔔 رنة الطلبات')
                        : (document.documentElement.lang === 'en' ? '🔕 Muted' : '🔕 مكتوم');
                });
            };

            document.addEventListener('pointerdown', unlockAudio, { passive: true, once: true });
            document.addEventListener('keydown', unlockAudio, { passive: true, once: true });

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-qs-sound-toggle]');
                if (!btn) return;
                const next = !isSoundEnabled();
                setSoundEnabled(next);
                if (next) {
                    unlockAudio();
                    playChime();
                }
            });

            const pollOrders = async () => {
                try {
                    const res = await fetch(pingUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();
                    const latestId = Number(data.latestOrderId || 0);
                    let prevId = null;
                    try {
                        const saved = sessionStorage.getItem(LAST_ID_KEY);
                        prevId = saved !== null ? Number(saved) : null;
                    } catch {
                        prevId = null;
                    }

                    if (prevId === null) {
                        try { sessionStorage.setItem(LAST_ID_KEY, String(latestId)); } catch {}
                        return;
                    }

                    if (latestId > prevId) {
                        try { sessionStorage.setItem(LAST_ID_KEY, String(latestId)); } catch {}
                        playChime();
                        showToast(data);
                        if (window.Livewire) {
                            window.Livewire.dispatch('database-notifications.refresh');
                        }
                    }
                } catch {
                    /* ignore network glitches */
                }
            };

            document.addEventListener('livewire:navigated', updateToggleButtons);
            updateToggleButtons();
            pollOrders();
            setInterval(pollOrders, 10000);
        })();
    </script>
@endif

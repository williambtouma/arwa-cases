@auth
    {{-- زر تفعيل التنبيهات (بيبيّن بس إذا الموظف لسا ما وافق) --}}
    <button
        type="button"
        id="arwa-enable-alerts"
        style="display:none; position:fixed; inset-inline-start:1rem; bottom:1rem; z-index:50; padding:.6rem 1rem; border-radius:999px; border:none; background:#13968f; color:#fff; font-weight:600; font-size:.85rem; box-shadow:0 4px 14px rgba(0,0,0,.2); cursor:pointer;"
    >
        🔔 Enable alerts & sound
    </button>

    <script>
        (() => {
            if (window.__arwaAlerts) return;
            window.__arwaAlerts = true;

            const POLL_URL = @js(route('notifications.poll'));
            const ICON = @js(asset('images/favicon.png'));
            const button = document.getElementById('arwa-enable-alerts');
            let audioCtx = null;
            let lastId = null;
            let initialized = false;

            const supported = 'Notification' in window;

            const refreshButton = () => {
                if (! button) return;
                const needsPermission = supported && Notification.permission === 'default';
                button.style.display = (needsPermission || ! audioCtx) ? 'block' : 'none';
            };

            // المتصفح ما بيسمح بالصوت قبل أول كبسة من المستخدم
            const unlock = () => {
                try {
                    audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
                    if (audioCtx.state === 'suspended') audioCtx.resume();
                } catch (e) {}
                refreshButton();
            };

            document.addEventListener('click', unlock, { passive: true });

            if (button) {
                button.addEventListener('click', async () => {
                    unlock();
                    if (supported && Notification.permission === 'default') {
                        await Notification.requestPermission();
                    }
                    ding();
                    refreshButton();
                });
            }

            // صوت "طنة" قصير (نغمتين)
            const ding = () => {
                if (! audioCtx) return;
                const t = audioCtx.currentTime;
                [880, 1320].forEach((freq, i) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    const start = t + i * 0.18;
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.0001, start);
                    gain.gain.exponentialRampToValueAtTime(0.35, start + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.5);
                    osc.connect(gain).connect(audioCtx.destination);
                    osc.start(start);
                    osc.stop(start + 0.55);
                });
            };

            const poll = async () => {
                try {
                    const response = await fetch(POLL_URL, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (! response.ok) return;
                    const data = await response.json();

                    if (initialized && data.latest_id && data.latest_id !== lastId) {
                        ding();

                        // إشعار Chrome إذا الصفحة مش قدّام الموظف
                        if (supported && Notification.permission === 'granted' && document.visibilityState !== 'visible') {
                            const n = new Notification(data.title || 'Arwa Cases', {
                                body: data.body || '',
                                icon: ICON,
                                tag: data.latest_id,
                            });
                            n.onclick = () => { window.focus(); window.location.href = data.url; };
                        }
                    }

                    lastId = data.latest_id;
                    initialized = true;
                } catch (e) {}
            };

            refreshButton();
            poll();
            setInterval(poll, 30000);
        })();
    </script>
@endauth

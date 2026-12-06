@auth
    {{-- زر تفعيل التنبيهات: بيبيّن إذا الموظف لسا ما فعّلها على هالمتصفح --}}
    <button
        type="button"
        id="arwa-enable-alerts"
        style="display:none; position:fixed; inset-inline-start:1rem; bottom:1rem; z-index:50; padding:.65rem 1.1rem; border-radius:999px; border:none; background:#13968f; color:#fff; font-weight:600; font-size:.85rem; box-shadow:0 4px 14px rgba(0,0,0,.2); cursor:pointer;"
    >
        🔔 Enable alerts & sound
    </button>

    <script>
        (() => {
            if (window.__arwaAlerts) return;
            window.__arwaAlerts = true;

            const CONFIG = {
                pollUrl: @js(route('notifications.poll')),
                subscribeUrl: @js(route('push.subscribe')),
                csrf: @js(csrf_token()),
                vapidKey: @js(config('webpush.public_key')),
                icon: @js(asset('images/favicon.png')),
            };

            const button = document.getElementById('arwa-enable-alerts');
            const notificationsSupported = 'Notification' in window;
            const pushSupported = notificationsSupported && 'serviceWorker' in navigator && 'PushManager' in window && window.isSecureContext && !! CONFIG.vapidKey;

            let audioCtx = null;
            let pushActive = false;
            let lastId = null;
            let initialized = false;
            let lastDingAt = 0;

            // ---------- الصوت ----------
            const unlockAudio = () => {
                try {
                    audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
                    if (audioCtx.state === 'suspended') audioCtx.resume();
                } catch (e) {}
            };
            document.addEventListener('click', unlockAudio, { passive: true });

            // "طنة" قصيرة بنغمتين، وما بتتكرر إذا وصل نفس الإشعار من طريقين
            const ding = () => {
                if (! audioCtx || Date.now() - lastDingAt < 15000) return;
                lastDingAt = Date.now();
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

            // ---------- إشعارات Chrome (Web Push) ----------
            const urlBase64ToUint8Array = (base64) => {
                const padding = '='.repeat((4 - (base64.length % 4)) % 4);
                const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
                return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
            };

            const subscribePush = async () => {
                if (! pushSupported || Notification.permission !== 'granted') return false;
                try {
                    const registration = await navigator.serviceWorker.register('/sw.js');
                    await navigator.serviceWorker.ready;
                    let subscription = await registration.pushManager.getSubscription();
                    if (! subscription) {
                        subscription = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(CONFIG.vapidKey),
                        });
                    }
                    const json = subscription.toJSON();
                    const response = await fetch(CONFIG.subscribeUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CONFIG.csrf },
                        body: JSON.stringify({
                            endpoint: json.endpoint,
                            keys: json.keys,
                            contentEncoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0],
                        }),
                    });
                    pushActive = response.ok;
                } catch (e) {
                    pushActive = false;
                }
                return pushActive;
            };

            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.addEventListener('message', (event) => {
                    if (event.data && event.data.type === 'arwa-push') ding();
                });
            }

            const refreshButton = () => {
                if (! button) return;
                const needsPermission = notificationsSupported && Notification.permission === 'default';
                const needsPush = pushSupported && Notification.permission === 'granted' && ! pushActive;
                button.style.display = (needsPermission || needsPush) ? 'block' : 'none';
            };

            if (button) {
                button.addEventListener('click', async () => {
                    unlockAudio();
                    if (notificationsSupported && Notification.permission === 'default') {
                        await Notification.requestPermission();
                    }
                    await subscribePush();
                    lastDingAt = 0;
                    ding();
                    refreshButton();
                });
            }

            // ---------- فحص الإشعارات الجديدة (للصوت داخل التطبيق) ----------
            const poll = async () => {
                try {
                    const response = await fetch(CONFIG.pollUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (! response.ok) return;
                    const data = await response.json();

                    if (initialized && data.latest_id && data.latest_id !== lastId) {
                        ding();

                        // احتياط: إذا Web Push مش شغّال على هالمتصفح
                        if (! pushActive && notificationsSupported && Notification.permission === 'granted' && document.visibilityState !== 'visible') {
                            const n = new Notification(data.title || 'Arwa Cases', { body: data.body || '', icon: CONFIG.icon, tag: data.latest_id });
                            n.onclick = () => { window.focus(); window.location.href = data.url; };
                        }
                    }

                    lastId = data.latest_id;
                    initialized = true;
                } catch (e) {}
            };

            (async () => {
                await subscribePush();
                refreshButton();
                poll();
                setInterval(poll, 30000);
            })();
        })();
    </script>
@endauth

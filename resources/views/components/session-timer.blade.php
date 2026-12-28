@auth
    @if (config('filament-saas.session_timer.enable', config('session-timer.enable', true)))
        @php
    $loginTime = session('login_time');
    if (!$loginTime) {
        $loginTime = now()->timestamp;
        session(['login_time' => $loginTime]);
    }
@endphp
        <div
            x-data="sessionTimer({{ $loginTime * 1000 }})"
            x-init="init()"
            class="flex flex-col border-b border-gray-100 transition-all duration-300 dark:border-white/5"
            x-show="show"
        >
            <!-- Toggle Header -->
            <div
                @click="isExpanded = !isExpanded"
                class="group relative flex cursor-pointer items-center gap-3 px-4 py-2.5 transition-colors select-none hover:bg-gray-100/50 dark:hover:bg-white/5"
                :class="isExpanded ? 'bg-gray-50/50 dark:bg-white/[0.02]' : ''"
            >
                <!-- Status Dot (Always Visible - Neutral/Active) -->
                <div
                    x-tooltip="{
                    content: 'Sessão Ativa: ' + formatTime(sessionTime),
                    theme: $store.theme,
                    placement: 'right'
                }"
                    class="relative flex h-1.5 w-1.5 shrink-0"
                >
                    <span
                        class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"
                    ></span>
                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-green-500"></span>
                </div>

                <!-- Info Container -->
                <div class="fi-sidebar-nav-item-label flex min-w-0 flex-1 flex-col overflow-hidden">
                    <div class="flex w-full items-center justify-between gap-2">
                        <div class="flex flex-col">
                            <span
                                class="text-[8px] font-bold tracking-[0.15em] text-gray-400 uppercase dark:text-gray-500"
                                >Sessão</span
                            >
                            <span
                                class="text-primary-500/80 dark:text-primary-400/80 font-mono text-[9px]"
                                x-text="currentTime.substring(0, 5)"
                                >--:--</span
                            >
                        </div>
                        <span
                            x-show="!isExpanded"
                            class="font-mono text-[11px] font-bold text-gray-700 dark:text-gray-200"
                            x-text="formatTime(sessionTime)"
                            >00:00:00</span
                        >
                    </div>
                    <div
                        x-show="isExpanded"
                        class="text-primary-600 dark:text-primary-400 mt-1 font-mono text-[11px] font-bold"
                        x-text="formatTime(sessionTime)"
                    >
                        00:00:00
                    </div>
                </div>

                <!-- Chevron -->
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="fi-sidebar-nav-item-label h-2.5 w-2.5 text-gray-400 transition-transform duration-300"
                    :class="isExpanded ? 'rotate-180' : ''"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M19 9l-7 7-7-7" />
                </svg>
            </div>

            <!-- Collapsible Details -->
            <div
                x-show="isExpanded"
                class="fi-sidebar-nav-item-label grid grid-cols-1 gap-1 bg-gray-50/20 px-4 pb-3 font-mono text-[9px] dark:bg-black/5"
            >
                <!-- Separator -->
                <div class="mb-1.5 h-px w-full bg-gray-100 dark:bg-white/5"></div>

                <!-- Current Time -->
                <div
                    class="text-primary-600 dark:text-primary-400 mb-1 flex items-center justify-between font-bold"
                >
                    <span class="flex items-center gap-1.5 text-[8px]">
                        <span class="h-1 w-1 rounded-full bg-current"></span>
                        <span class="tracking-wider uppercase">Agora</span>
                    </span>
                    <span x-text="currentTime">--:--:--</span>
                </div>

                <!-- Login Details -->
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1.5">
                        <span class="h-1 w-1 rounded-full bg-current"></span>
                        <span class="tracking-wider uppercase">Início</span>
                    </span>
                    <span
                        class="shrink-0 font-bold"
                        x-text="loginTimeDisplay"
                        >--:--</span
                    >
                </div>

                <!-- Idle Time -->
                <div
                    class="flex items-center justify-between transition-colors duration-300"
                    :class="idleTime > 60
                        ? 'text-yellow-600 dark:text-yellow-500'
                        : 'text-gray-500 dark:text-gray-400'"
                >
                    <span class="flex items-center gap-1.5">
                        <span
                            class="h-1 w-1 rounded-full bg-current transition-colors duration-300"
                            :class="idleTime > 60
                                ? 'bg-yellow-500'
                                : 'bg-gray-400 dark:bg-gray-600'"
                        ></span>
                        <span class="tracking-wider uppercase">Ocioso</span>
                    </span>
                    <span
                        class="shrink-0 font-bold"
                        x-text="formatTime(idleTime)"
                        >00:00:00</span
                    >
                </div>
            </div>

            <!-- Inactivity Warning Fullscreen Alert (Teleported to Body) -->
            <template x-teleport="body">
                <div
                    x-show="showWarning"
                    style="display: none"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 z-[100] flex cursor-default flex-col items-center justify-center bg-gray-50/95 p-6 backdrop-blur-md dark:bg-gray-950/95"
                >
                    <div
                        class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-2xl dark:border-white/10 dark:bg-gray-900"
                    >
                        <!-- Icon & Title -->
                        <div class="mb-6">
                            <div
                                class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-500"
                            >
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                            </div>
                            <h1 class="mb-2 text-2xl font-bold text-gray-900 dark:text-white">
                                Sessão Expirando
                            </h1>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Sua sessão está inativa por muito tempo. Por segurança, você será desconectado em breve.</p>
                        </div>

                        <!-- Session Stats List -->
                        <div
                            class="mb-8 space-y-3 border-y border-gray-100 py-4 font-mono text-sm dark:border-white/5"
                        >
                            <div class="flex items-center justify-between px-2">
                                <span class="text-[10px] tracking-wider text-gray-400 uppercase"
                                    >Duração total</span
                                >
                                <span
                                    class="font-bold text-gray-700 dark:text-gray-200"
                                    x-text="formatTime(sessionTime)"
                                    >00:00:00</span
                                >
                            </div>
                            <div class="flex items-center justify-between px-2">
                                <span class="text-[10px] tracking-wider text-gray-400 uppercase"
                                    >Hora atual</span
                                >
                                <span
                                    class="font-bold text-gray-700 dark:text-gray-200"
                                    x-text="currentTime"
                                    >--:--:--</span
                                >
                            </div>
                            <div class="flex items-center justify-between px-2">
                                <span
                                    class="text-[10px] font-bold tracking-wider text-gray-400 text-red-500 uppercase"
                                    >Desconecta em</span
                                >
                                <span
                                    class="text-lg font-black text-red-600 dark:text-red-500"
                                    x-text="countdown"
                                    >0</span
                                >
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex flex-col gap-3">
                            <button
                                @click="stayConnected"
                                type="button"
                                class="bg-primary-600 hover:bg-primary-500 inline-flex w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-bold text-white shadow-sm transition-colors"
                            >
                                Permanecer Conectado
                            </button>
                            <button
                                @click="logout"
                                type="button"
                                class="inline-flex w-full items-center justify-center rounded-xl border border-gray-200 bg-transparent px-4 py-3 text-sm font-semibold text-gray-600 transition-colors hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800"
                            >
                                Sair Agora
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <script>
            function sessionTimer(serverSessionStartTime) {
                return {
                    sessionTime: 0,
                    idleTime: 0,
                    currentTime: '--:--:--',
                    showWarning: false,
                    warningBefore: {{ config('filament-saas.session_timer.warning_before', config('session-timer.warning_before', 60)) }}, // seconds before limit
                    idleLimit: {{ config('filament-saas.session_timer.idle_limit', config('session-timer.idle_limit', 120)) * 60 }}, // seconds
                    timeRemaining: {{ config('filament-saas.session_timer.idle_limit', config('session-timer.idle_limit', 120)) * 60 }}, // seconds
                    checkInterval: null,
                    loginTimeDisplay: '--:--',
                    show: true,
                    isExpanded: false,
                    lastActivityKey: 'session_last_activity',
                    logoutKey: 'session_logout_event',

                    init() {
                        const startTime = serverSessionStartTime || Date.now();

                        this.updateTimeStates(startTime);

                        const loginDate = new Date(startTime);
                        this.loginTimeDisplay = loginDate.toLocaleTimeString([], {
                            hour: '2-digit',
                            minute: '2-digit',
                        });

                        // Initialize last activity in localStorage if not exists
                        if (!localStorage.getItem(this.lastActivityKey)) {
                            this.recordActivity();
                        }

                        this.startTimer(startTime);
                        this.setupActivityListeners();

                        // Listen for visibility changes (tab switching/browser wake from sleep)
                        window.addEventListener('visibilitychange', () => {
                            if (document.visibilityState === 'visible') {
                                this.updateTimeStates(startTime);
                                this.checkIdleStatus();
                            }
                        });

                        // Listen for storage changes to sync state across tabs
                        window.addEventListener('storage', (event) => {
                            if (event.key === this.lastActivityKey) {
                                this.handleRemoteActivity();
                            }
                            if (event.key === this.logoutKey) {
                                // Another tab logged out, so we should also redirect/reload
                                window.location.reload();
                            }
                        });
                    },

                    updateTimeStates(startTime) {
                        const now = new Date();
                        const nowValue = now.getTime();

                        this.sessionTime = Math.max(0, Math.floor((nowValue - startTime) / 1000));
                        this.currentTime = now.toLocaleTimeString([], {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                        });
                    },

                    startTimer(startTime) {
                        setInterval(() => {
                            this.updateTimeStates(startTime);
                            this.checkIdleStatus();
                        }, 1000);
                    },

                    checkIdleStatus() {
                        const lastActivity = parseInt(localStorage.getItem(this.lastActivityKey) || Date.now());
                        const now = Date.now();
                        const idleSeconds = Math.floor((now - lastActivity) / 1000);

                        this.idleTime = idleSeconds;
                        this.timeRemaining = Math.max(0, this.idleLimit - this.idleTime);

                        if (this.timeRemaining <= this.warningBefore) {
                            if (!this.showWarning && this.timeRemaining > 0) {
                                this.showWarning = true;
                            }

                            this.countdown = this.timeRemaining;

                            if (this.timeRemaining <= 0) {
                                this.logout();
                            }
                        } else {
                            if (this.showWarning) {
                                this.showWarning = false;
                            }
                        }
                    },

                    stayConnected() {
                        this.recordActivity();
                        this.showWarning = false;

                        // Sync state immediately
                        this.idleTime = 0;
                        this.timeRemaining = this.idleLimit;

                        // Ping server
                        fetch('/', { method: 'GET', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(
                            (err) => {},
                        );
                    },

                    recordActivity() {
                        const now = Date.now().toString();
                        localStorage.setItem(this.lastActivityKey, now);
                        this.idleTime = 0;
                        this.showWarning = false;
                    },

                    handleRemoteActivity() {
                        // Another tab update
                        this.idleTime = 0;
                        this.showWarning = false;
                        this.timeRemaining = this.idleLimit;
                    },

                    logout() {
                        localStorage.setItem(this.logoutKey, Date.now().toString());
                        localStorage.removeItem(this.lastActivityKey); // Clean up

                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '{{ filament()->getLogoutUrl() }}';

                        const csrfToken = document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content');
                        const csrfInput = document.createElement('input');
                        csrfInput.type = 'hidden';
                        csrfInput.name = '_token';
                        csrfInput.value = csrfToken;
                        form.appendChild(csrfInput);

                        document.body.appendChild(form);
                        form.submit();
                    },

                    setupActivityListeners() {
                        const events = ['mousemove', 'mousedown', 'keypress', 'touchmove', 'scroll'];

                        let lastRecord = 0;
                        const throttleLimit = 1000;

                        const handler = () => {
                            // If warning is shown, do not record activity automatically.
                            // User must explicitly click "Stay Connected".
                            if (this.showWarning) return;

                            const now = Date.now();
                            if (now - lastRecord > throttleLimit) {
                                this.recordActivity();
                                lastRecord = now;
                            }
                        };

                        events.forEach((event) => {
                            window.addEventListener(event, handler, { passive: true });
                        });
                    },

                    formatTime(seconds) {
                        const h = Math.floor(seconds / 3600);
                        const m = Math.floor((seconds % 3600) / 60);
                        const s = seconds % 60;
                        return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                    },
                };
            }
        </script>
    @endif
@endauth

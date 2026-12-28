<div
    x-data="{
        scheduleEnabled: @js($scheduleEnabled),
        horizonRunning: @js($horizonRunning),
        busy: null,
        minimized: localStorage.getItem('local-runtime-controls-minimized') === 'true',
        setMinimized(value) {
            this.minimized = value
            localStorage.setItem('local-runtime-controls-minimized', value ? 'true' : 'false')
        },
        applyStatuses(data) {
            this.scheduleEnabled = data.schedule_enabled
            this.horizonRunning = data.horizon_running
        },
        async toggle(service) {
            if (this.busy) return
            this.busy = service

            try {
                const response = await fetch(`{{ url('/_local/runtime-controls') }}/${service}/toggle`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })

                if (! response.ok) throw new Error(`HTTP ${response.status}`)

                this.applyStatuses(await response.json())
            } catch (error) {
                console.error('Falha ao alternar controle local:', error)
                alert('Não foi possível alterar o controle local. Recarregue a página e tente novamente.')
            } finally {
                this.busy = null
            }
        },
    }"
    style="position: fixed; bottom: 1.25rem; left: 1.25rem; z-index: 2147483647"
>
    <button
        type="button"
        x-show="minimized"
        x-cloak
        x-on:click="setMinimized(false)"
        title="Expandir controles locais"
        style="
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.6rem 0.75rem;
            border: 1px solid rgba(14, 165, 233, 0.45);
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.97);
            color: #334155;
            font-size: 0.75rem;
            font-weight: 800;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.22);
            cursor: pointer;
        "
    >
        <span>DEV</span>
        <span
            x-bind:style="
                `width:.55rem;height:.55rem;border-radius:9999px;background:${scheduleEnabled ? '#22c55e' : '#ef4444'}`
            "
        ></span>
        <span
            x-bind:style="
                `width:.55rem;height:.55rem;border-radius:9999px;background:${horizonRunning ? '#22c55e' : '#ef4444'}`
            "
        ></span>
        <x-heroicon-o-chevron-up style="width: 1rem; height: 1rem" />
    </button>

    <div
        x-show="!minimized"
        style="
            width: 18rem;
            overflow: hidden;
            border: 1px solid rgba(148, 163, 184, 0.45);
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.97);
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.24);
            backdrop-filter: blur(12px);
        "
    >
        <div
            style="
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 0.65rem 0.85rem;
                border-bottom: 1px solid rgba(148, 163, 184, 0.25);
                color: #334155;
                font-size: 0.75rem;
                font-weight: 800;
                letter-spacing: 0.06em;
                text-transform: uppercase;
            "
        >
            <span>Controles locais</span>
            <div style="display: flex; align-items: center; gap: 0.4rem">
                <span
                    style="
                        padding: 0.15rem 0.4rem;
                        border-radius: 9999px;
                        background: #e0f2fe;
                        color: #0369a1;
                    "
                    >DEV</span
                >
                <button
                    type="button"
                    x-on:click="setMinimized(true)"
                    title="Minimizar controles locais"
                    style="
                        display: grid;
                        width: 1.75rem;
                        height: 1.75rem;
                        place-items: center;
                        border: 0;
                        border-radius: 0.5rem;
                        background: #f1f5f9;
                        color: #475569;
                        cursor: pointer;
                    "
                >
                    <x-heroicon-o-chevron-down style="width: 1rem; height: 1rem" />
                </button>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem; padding: 0.75rem">
            <button
                type="button"
                x-on:click="toggle('schedule')"
                x-bind:disabled="busy !== null"
                x-bind:style="
                    `display:flex;align-items:center;gap:.65rem;width:100%;padding:.65rem .75rem;border:1px solid ${scheduleEnabled ? '#86efac' : '#fca5a5'};border-radius:.75rem;background:${scheduleEnabled ? '#f0fdf4' : '#fef2f2'};color:${scheduleEnabled ? '#166534' : '#991b1b'};font-size:.875rem;font-weight:700;cursor:${busy ? 'wait' : 'pointer'};opacity:${busy && busy !== 'schedule' ? '.65' : '1'}`
                "
            >
                <span
                    x-bind:style="
                        `width:.625rem;height:.625rem;flex:none;border-radius:9999px;background:${scheduleEnabled ? '#22c55e' : '#ef4444'}`
                    "
                ></span>
                <x-heroicon-o-clock style="width: 1.25rem; height: 1.25rem" />
                <span style="flex: 1; text-align: left">Schedule</span>
                <span
                    x-text="
                        busy === 'schedule' ? 'Alterando…' : scheduleEnabled ? 'Ativo' : 'Pausado'
                    "
                ></span>
            </button>

            <button
                type="button"
                x-on:click="toggle('horizon')"
                x-bind:disabled="busy !== null"
                x-bind:style="
                    `display:flex;align-items:center;gap:.65rem;width:100%;padding:.65rem .75rem;border:1px solid ${horizonRunning ? '#86efac' : '#fca5a5'};border-radius:.75rem;background:${horizonRunning ? '#f0fdf4' : '#fef2f2'};color:${horizonRunning ? '#166534' : '#991b1b'};font-size:.875rem;font-weight:700;cursor:${busy ? 'wait' : 'pointer'};opacity:${busy && busy !== 'horizon' ? '.65' : '1'}`
                "
            >
                <span
                    x-bind:style="
                        `width:.625rem;height:.625rem;flex:none;border-radius:9999px;background:${horizonRunning ? '#22c55e' : '#ef4444'}`
                    "
                ></span>
                <x-heroicon-o-queue-list style="width: 1.25rem; height: 1.25rem" />
                <span style="flex: 1; text-align: left">Horizon</span>
                <span
                    x-text="
                        busy === 'horizon'
                            ? 'Alterando…'
                            : horizonRunning
                              ? 'Consumindo'
                              : 'Pausado'
                    "
                ></span>
            </button>
        </div>
    </div>
</div>

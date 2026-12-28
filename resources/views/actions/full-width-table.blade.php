<button
    x-data="{
        mode: 'locked',
        isExpanded: false,

        init() {
            this.mode =
                localStorage.getItem('fi-ta-width-mode-' + window.location.pathname) || 'locked';

            this.scrollHandler = () => {
                if (this.mode === 'auto') {
                    const scrollY = window.scrollY;
                    if (scrollY > 120 && !this.isExpanded) {
                        this.isExpanded = true;
                        this.applyEffect(true);
                    } else if (scrollY < 60 && this.isExpanded) {
                        this.isExpanded = false;
                        this.applyEffect(true);
                    }
                }
            };

            window.addEventListener('scroll', this.scrollHandler);
            this.updateState(false);
        },

        destroy() {
            window.removeEventListener('scroll', this.scrollHandler);
            document.body.classList.remove('fi-ta-full-width', 'fi-ta-fs-transition');
        },

        cycle() {
            if (this.mode === 'locked') this.mode = 'auto';
            else if (this.mode === 'auto') this.mode = 'full';
            else this.mode = 'locked';

            localStorage.setItem('fi-ta-width-mode-' + window.location.pathname, this.mode);
            this.updateState(true);
        },

        updateState(withTransition) {
            if (this.mode === 'full') {
                this.isExpanded = true;
            } else if (this.mode === 'locked') {
                this.isExpanded = false;
            } else {
                this.isExpanded = window.scrollY > 120;
            }
            this.applyEffect(withTransition);
        },

        applyEffect(withTransition) {
            const body = document.body;
            if (this.isExpanded) {
                body.classList.add('fi-ta-full-width');
                if (withTransition) {
                    body.classList.add('fi-ta-fs-transition');
                    setTimeout(() => body.classList.remove('fi-ta-fs-transition'), 600);
                }
            } else {
                body.classList.remove('fi-ta-full-width');
                if (withTransition) {
                    body.classList.add('fi-ta-fs-transition');
                    setTimeout(() => body.classList.remove('fi-ta-fs-transition'), 800);
                }
            }
        },

        restoreLayout() {
            this.mode = 'locked';
            localStorage.setItem('fi-ta-width-mode-' + window.location.pathname, this.mode);
            this.updateState(true);
        },
    }"
    x-on:click="cycle()"
    type="button"
    {{ $attributes->class([
    'fi-icon-btn mr-2 fi-size-md fi-color-gray fi-ac-icon-btn-action relative flex items-center justify-center rounded-lg p-2 text-gray-500 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors shadow-none'
]) }}
    :class="{
        'text-primary-600 dark:text-primary-400 bg-gray-100 dark:bg-gray-800': mode === 'full',
        'text-success-600 dark:text-success-400 bg-success-50 dark:bg-success-500/10 hover:bg-success-100 dark:hover:bg-success-500/20':
            mode === 'auto',
    }"
    x-tooltip="
        mode === 'full' ? 'Modo: Expandir (Sempre Largo)' : 
        mode === 'auto' ? 'Modo: Automático (Smart)' : 
        'Modo: Padrão (Travado)'
    "
>
    <!-- Icons -->
    <x-heroicon-o-bolt
        x-show="mode === 'auto'"
        class="h-5 w-5"
    />
    <x-heroicon-o-chevron-double-left
        x-show="mode === 'full'"
        class="h-5 w-5"
        x-cloak
    />
    <x-heroicon-o-chevron-double-right
        x-show="mode === 'locked'"
        class="h-5 w-5"
        x-cloak
    />

    <!-- Botão Flutuante -->
    <template x-teleport="body">
        <div
            x-show="isExpanded"
            x-transition
            class="fixed top-1/2 left-0 z-[60] -translate-y-1/2"
            x-cloak
        >
            <button
                x-on:click="restoreLayout()"
                type="button"
                class="bg-primary-600 hover:bg-primary-500 border-primary-400 group flex items-center justify-center rounded-r-xl border-t border-r border-b p-2 text-white shadow-xl transition-transform active:scale-95"
                x-tooltip.placement.right="'Restaurar Layout de Página'"
            >
                <x-heroicon-o-chevron-double-right
                    class="h-6 w-6 animate-pulse group-hover:animate-none"
                />
            </button>
        </div>
    </template>

    <template x-teleport="body">
        <style>
            /* Transição de Layout - Mais rápida e focada */
            .fi-ta-fs-transition .fi-sidebar,
            .fi-ta-fs-transition .fi-page-sub-navigation-sidebar-ctn,
            .fi-ta-fs-transition .fi-main,
            .fi-ta-fs-transition aside,
            .fi-ta-fs-transition main {
                transition:
                    transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1),
                    width 0.4s cubic-bezier(0.2, 0.8, 0.2, 1),
                    margin 0.4s cubic-bezier(0.2, 0.8, 0.2, 1),
                    opacity 0.3s linear !important;
            }

            /* Efeito Nuclear na Sidebar */
            .fi-ta-full-width .fi-sidebar,
            .fi-ta-full-width .fi-page-sub-navigation-sidebar-ctn,
            .fi-ta-full-width aside {
                width: 0 !important;
                min-width: 0 !important;
                max-width: 0 !important;
                opacity: 0 !important;
                overflow: hidden !important;
                pointer-events: none !important;
                transform: translateX(-100%) !important;
            }

            /* Remove a coluna lateral dos itens do cluster e entrega toda a
               largura restante ao conteúdo da página. */
            .fi-ta-full-width .fi-page.fi-page-has-sub-navigation .fi-page-main {
                gap: 0 !important;
            }

            .fi-ta-full-width .fi-page.fi-page-has-sub-navigation .fi-page-content {
                flex: 1 1 100% !important;
                min-width: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            /* Expansão do Main e Containers de Página */
            .fi-ta-full-width .fi-main,
            .fi-ta-full-width main,
            .fi-ta-full-width .fi-main-ctn,
            .fi-ta-full-width .fi-page,
            .fi-ta-full-width .fi-fo-form-ctn,
            .fi-ta-full-width .fi-section,
            .fi-ta-full-width .fi-tabs,
            .fi-ta-full-width .fi-tabs-content,
            .fi-ta-full-width .fi-tabs-content-tab {
                margin-inline-start: 0 !important;
                padding-inline-start: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            /* Quebra de containers com transição suave */
            .fi-ta-full-width .mx-auto,
            .fi-ta-full-width [class*='max-w-'],
            .fi-ta-full-width .fi-page > div,
            .fi-ta-full-width .fi-form > div {
                max-width: 100% !important;
                width: 100% !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }

            /* Garantir que o formulário interno também expanda */
            .fi-ta-full-width .fi-form {
                display: block !important;
                width: 100% !important;
            }

            /* Ajuste de Cabeçalho */
            .fi-ta-full-width .fi-header {
                padding-left: 2rem !important;
                max-width: 100% !important;
                width: 100% !important;
            }
        </style>
    </template>
</button>

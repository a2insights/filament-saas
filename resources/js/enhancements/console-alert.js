(function () {
    'use strict';

    const ALERT_FLAG = '__filamentSaasConsoleAlertShown';
    const ALERT_SCHEDULE_FLAG = '__filamentSaasConsoleAlertScheduled';

    function getConfig() {
        const data = window.filamentData && window.filamentData.consoleAlert
            ? window.filamentData.consoleAlert
            : {};

        return {
            appName: typeof data.appName === 'string' && data.appName.trim() !== ''
                ? data.appName.trim().toUpperCase()
                : 'APP',
            title: typeof data.title === 'string' && data.title.trim() !== ''
                ? data.title
                : 'Pausa tecnica, explorador do console.',
            body: typeof data.body === 'string' && data.body.trim() !== ''
                ? data.body
                : 'Se alguem pediu para voce colar algo aqui, respire fundo e desconfie. Comandos no console podem roubar sua sessao, alterar dados ou executar acoes em seu nome. O console e uma bancada de ferramentas, nao uma caixa de entrada para receitas misteriosas.',
            tip: typeof data.tip === 'string' && data.tip.trim() !== ''
                ? data.tip
                : 'Dica pratica: feche o console e chame alguem do suporte antes de colar qualquer codigo.',
            delays: Array.isArray(data.delays) && data.delays.length > 0
                ? data.delays
                : [250, 1200, 3500],
        };
    }

    function padBoxLine(text, innerWidth) {
        const padded = '   ' + text;
        if (padded.length >= innerWidth) {
            return padded + ' ';
        }

        return padded + ' '.repeat(innerWidth - padded.length);
    }

    function buildBanner(appName) {
        const header = `${appName} SECURITY CHECKPOINT`;
        const line1 = '[ ] colar codigo aleatorio';
        const line2 = '[x] chamar suporte';
        const innerWidth = Math.max(30, header.length + 6, line1.length + 6, line2.length + 6);
        const topBar = '_'.repeat(innerWidth);
        const blank = ' '.repeat(innerWidth);
        const poleOffset = ' '.repeat(Math.max(1, Math.floor(innerWidth / 2) - 1));
        const signOffset = ' '.repeat(Math.max(0, Math.floor(innerWidth / 2) - 5));

        return [
            '',
            `   ${topBar}`,
            `  /${blank}\\`,
            ` |${padBoxLine(header, innerWidth)}|`,
            ` |${padBoxLine(line1, innerWidth)}|`,
            ` |${padBoxLine(line2, innerWidth)}|`,
            `  \\${topBar}/`,
            `   ${poleOffset}||`,
            `   ${signOffset}____||____`,
            `   ${signOffset}/          \\`,
            `  ${signOffset}|   STOP!    |`,
            `   ${signOffset}\\__________/`,
            '',
        ].join('\n');
    }

    function writeConsoleAlert() {
        const cfg = getConfig();

        console.log(
            `%c${buildBanner(cfg.appName)}`,
            'font-family: monospace; font-size: 12px; font-weight: 800; color: #be123c; line-height: 1.2;',
        );
        console.log(
            `%c${cfg.title}`,
            'font-size: 18px; font-weight: 800; color: #be123c;',
        );
        console.log(
            `%c${cfg.body}`,
            'font-size: 13px; line-height: 1.6; color: #334155;',
        );
        console.log(
            `%c${cfg.tip}`,
            'font-size: 13px; font-weight: 700; color: #0f766e;',
        );
    }

    function showConsoleAlert(options) {
        const opts = options || {};
        const force = Boolean(opts.force);
        const delays = Array.isArray(opts.delays) ? opts.delays : getConfig().delays;

        if (typeof window === 'undefined') {
            return;
        }

        if (!force && window[ALERT_SCHEDULE_FLAG]) {
            return;
        }

        window[ALERT_SCHEDULE_FLAG] = true;
        window.showFilamentSaasConsoleAlert = function () {
            showConsoleAlert({ force: true, delays: [0] });
        };

        const schedule = function () {
            delays.forEach(function (delay) {
                window.setTimeout(function () {
                    if (!force && window[ALERT_FLAG] && delay === 0) {
                        return;
                    }

                    window[ALERT_FLAG] = true;
                    writeConsoleAlert();
                }, delay);
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', schedule, { once: true });

            return;
        }

        schedule();
    }

    showConsoleAlert();
})();

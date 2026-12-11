{{-- Notificações do sino da sidebar (layouts/navigation-cradt.blade.php). public/js/notifications.js busca a lista (ao abrir a página e a cada 5 s) e,
     quando existe window.sreRenderNotificacoes, entrega a lista a esta função em vez de desenhar o próprio HTML. Aqui: contador, lista, estados e "marcar como lida". --}}
<script>
    (function () {
        const ICONES = {
            request_created: ['fa-file-medical', 'bg-menta text-esmeralda'],
            status_changed: ['fa-sync-alt', 'bg-sky-100 text-sky-800'],
            event_created: ['fa-calendar-plus', 'bg-lima/40 text-floresta'],
            event_expiring: ['fa-hourglass-half', 'bg-amber-100 text-amber-900'],
            user_registered: ['fa-user-check', 'bg-menta text-esmeralda'],
        };
        const relativo = new Intl.RelativeTimeFormat('pt-BR', { numeric: 'auto' });
        const absoluto = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
        let atual = [];
        let assinatura = null;

        const el = (id) => document.getElementById(id);
        const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function quando(iso) {
            const data = new Date(iso);
            if (isNaN(data)) return '';
            const seg = Math.round((data - Date.now()) / 1000);
            for (const [limite, unidade, divisor] of [[60, 'second', 1], [3600, 'minute', 60], [86400, 'hour', 3600], [2592000, 'day', 86400]]) {
                if (Math.abs(seg) < limite) return Math.abs(seg) < 45 && unidade === 'second' ? 'agora' : relativo.format(Math.round(seg / divisor), unidade);
            }
            return absoluto.format(data);
        }

        function itemHtml(n) {
            const [icone, tom] = ICONES[n.event_type] || ['fa-bell', 'bg-menta text-esmeralda'];
            const lida = !!n.is_read;
            const corpo = `
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl ${lida ? 'bg-slate-100 text-musgo' : tom}" aria-hidden="true"><i class="fas ${icone}"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-baseline justify-between !gap-3">
                        <span class="text-sm ${lida ? 'font-semibold text-musgo' : 'font-bold text-tinta'}">${esc(n.title)}</span>
                        <time class="shrink-0 text-xs tabular-nums text-musgo" datetime="${esc(n.created_at)}" title="${esc(absoluto.format(new Date(n.created_at)))}">${esc(quando(n.created_at))}</time>
                    </span>
                    <span class="mt-0.5 block text-sm leading-snug text-musgo [overflow-wrap:anywhere] line-clamp-3">${esc(n.message)}</span>
                </span>
                ${lida ? '' : '<span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-campus" aria-hidden="true"></span><span class="sr-only">Não lida. Ativar para marcar como lida.</span>'}`;
            const base = 'flex w-full items-start !gap-3 !px-4 !py-3.5 text-left';
            return lida
                ? `<li class="${base}" data-notification-id="${n.id}">${corpo}</li>`
                : `<li class="!p-0"><button type="button" data-notification-id="${n.id}" class="${base} bg-menta/40 transition-colors hover:bg-menta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-esmeralda">${corpo}</button></li>`;
        }

        function desenhar(lista) {
            const naoLidas = lista.filter((n) => !n.is_read).length;
            const emblema = el('notification-count');
            const icone = el('notification-icon-bell');
            if (emblema) {
                emblema.textContent = naoLidas > 9 ? '9+' : naoLidas;
                emblema.style.display = naoLidas > 0 ? 'block' : 'none';
            }
            if (icone) {
                icone.innerHTML = `<i class="${naoLidas > 0 ? 'fas' : 'far'} fa-bell"></i>`;
            }
            const ponto = el('notification-dot-menu');
            if (ponto) ponto.style.display = naoLidas > 0 ? 'block' : 'none';
            el('notification-label').textContent = naoLidas > 0 ? `Notificações, ${naoLidas} não ${naoLidas === 1 ? 'lida' : 'lidas'}` : 'Notificações, nenhuma não lida';
            el('notification-resumo').textContent = naoLidas > 0 ? `${naoLidas} ${naoLidas === 1 ? 'nova' : 'novas'}` : 'Tudo em dia';

            const ul = el('notifications');
            ul.removeAttribute('aria-busy');
            ul.innerHTML = lista.length
                ? lista.map(itemHtml).join('')
                : `<li class="grid place-items-center !gap-1 !px-6 !py-10 text-center">
                       <span class="mb-2 grid h-12 w-12 place-items-center rounded-full bg-menta text-lg text-esmeralda" aria-hidden="true"><i class="far fa-bell-slash"></i></span>
                       <span class="text-sm font-bold text-tinta">Nenhuma notificação por aqui</span>
                       <span class="text-sm text-musgo">Avisos sobre seus requerimentos e sobre novos eventos aparecem neste painel.</span>
                   </li>`;
        }

        // Chamada por notifications.js a cada busca. Só redesenha quando algo mudou, para não perder foco e rolagem a cada 5 s.
        window.sreRenderNotificacoes = function (lista) {
            atual = lista;
            const nova = lista.map((n) => n.id + ':' + (n.is_read ? 1 : 0)).join('|');
            if (nova === assinatura) return;
            assinatura = nova;
            desenhar(lista);
        };

        function marcarComoLida(id) {
            const n = atual.find((x) => String(x.id) === String(id));
            if (!n || n.is_read) return;
            n.is_read = true;
            assinatura = null;
            window.sreRenderNotificacoes(atual);
            fetch(`/notifications/${id}/read`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/json' },
            }).then((r) => { if (!r.ok) throw new Error(r.status); }).catch(() => {
                n.is_read = false; // não gravou: volta ao estado anterior
                assinatura = null;
                window.sreRenderNotificacoes(atual);
                if (typeof showTypedPopupNotification === 'function') showTypedPopupNotification('Não foi possível marcar a notificação como lida. Tente novamente.', 'error');
            });
        }

        window.sreAlternarNotificacoes = function () {
            const painel = el('notification-list');
            const abrir = painel.style.display === 'none';
            painel.style.display = abrir ? 'flex' : 'none';
            el('notification-button').setAttribute('aria-expanded', abrir);
        };

        window.sreFecharNotificacoes = function (devolverFoco) {
            const painel = el('notification-list');
            if (!painel || painel.style.display === 'none') return;
            painel.style.display = 'none';
            el('notification-button').setAttribute('aria-expanded', 'false');
            if (devolverFoco) el('notification-button').focus();
        };

        document.addEventListener('click', (e) => {
            const item = e.target.closest('#notifications button[data-notification-id]');
            if (item) return marcarComoLida(item.dataset.notificationId);
            if (!e.target.closest('#notification-button, #notification-list')) window.sreFecharNotificacoes(false);
        });
    })();
</script>

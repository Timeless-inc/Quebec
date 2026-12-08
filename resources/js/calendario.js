// Calendário com o visual do sistema para os campos de data (o do navegador não aceita CSS).
// O <input type="date"> continua: digitar, validar e enviar é com ele. Aqui só trocamos a janelinha.
const MESES = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' });
const DIA_COMPLETO = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'full' });
const SEMANA = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];

// Sempre no fuso local (toISOString mudaria o dia).
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const deIso = (texto) => (/^\d{4}-\d{2}-\d{2}$/.test(texto) ? new Date(`${texto}T00:00`) : null);
const somarDias = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
const somarMeses = (d, n) => {
    const ultimo = new Date(d.getFullYear(), d.getMonth() + n + 1, 0).getDate();
    return new Date(d.getFullYear(), d.getMonth() + n, Math.min(d.getDate(), ultimo));
};

function comCalendario(input, n) {
    const id = `calendario-${n}`;
    const caixa = document.createElement('div');
    caixa.className = 'sre-data';
    input.before(caixa);
    caixa.append(input);
    caixa.insertAdjacentHTML('beforeend', `
        <button type="button" class="sre-data-botao" popovertarget="${id}" aria-haspopup="dialog" aria-label="Abrir calendário">
            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
        </button>
        <div id="${id}" class="sre-calendario" popover="auto" role="dialog" aria-label="Escolher data">
            <div class="sre-calendario-topo">
                <button type="button" data-meses="-12" aria-label="Ano anterior">&laquo;</button>
                <button type="button" data-meses="-1" aria-label="Mês anterior">&lsaquo;</button>
                <strong aria-live="polite"></strong>
                <button type="button" data-meses="1" aria-label="Próximo mês">&rsaquo;</button>
                <button type="button" data-meses="12" aria-label="Próximo ano">&raquo;</button>
            </div>
            <table role="grid">
                <thead><tr>${SEMANA.map((dia) => `<th scope="col" abbr="${dia}">${dia[0]}</th>`).join('')}</tr></thead>
                <tbody></tbody>
            </table>
            <div class="sre-calendario-rodape">
                <button type="button" data-limpar>Limpar</button>
                <button type="button" data-hoje>Hoje</button>
            </div>
        </div>`);

    const botao = caixa.querySelector('.sre-data-botao');
    const janela = caixa.querySelector('.sre-calendario');
    const corpo = janela.querySelector('tbody');
    let foco = new Date();

    const permitido = (d) => (!input.min || iso(d) >= input.min) && (!input.max || iso(d) <= input.max);

    function desenhar() {
        const hoje = iso(new Date());
        const inicio = new Date(foco.getFullYear(), foco.getMonth(), 1);
        janela.querySelector('strong').textContent = MESES.format(foco);
        corpo.innerHTML = Array.from({ length: 6 }, (_, semana) => `<tr>${Array.from({ length: 7 }, (_, i) => {
            const d = somarDias(inicio, semana * 7 + i - inicio.getDay());
            const valor = iso(d);
            return `<td aria-selected="${valor === input.value}"><button type="button" data-dia="${valor}"
                tabindex="${valor === iso(foco) ? 0 : -1}" aria-label="${DIA_COMPLETO.format(d)}"
                ${valor === hoje ? 'aria-current="date"' : ''} ${d.getMonth() === foco.getMonth() ? '' : 'data-fora'}
                ${permitido(d) ? '' : 'aria-disabled="true"'}>${d.getDate()}</button></td>`;
        }).join('')}</tr>`).join('');
    }

    const focarDia = () => corpo.querySelector('[tabindex="0"]').focus();

    function escolher(valor) {
        input.value = valor;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        janela.hidePopover();
        botao.focus();
    }

    function posicionar() {
        const r = input.getBoundingClientRect();
        const { offsetWidth: largura, offsetHeight: altura } = janela;
        const cabeAbaixo = r.bottom + 6 + altura <= window.innerHeight;
        janela.style.left = `${Math.max(8, Math.min(r.left, window.innerWidth - largura - 8))}px`;
        janela.style.top = `${cabeAbaixo ? r.bottom + 6 : Math.max(8, r.top - altura - 6)}px`;
    }

    janela.addEventListener('beforetoggle', (e) => {
        if (e.newState !== 'open') return;
        foco = deIso(input.value) ?? new Date();
        desenhar();
    });
    janela.addEventListener('toggle', (e) => {
        if (e.newState === 'open') {
            posicionar();
            focarDia();
            window.addEventListener('scroll', posicionar, true);
        } else {
            window.removeEventListener('scroll', posicionar, true);
        }
    });

    janela.addEventListener('click', (e) => {
        const alvo = e.target.closest('button');
        if (!alvo) return;
        if (alvo.dataset.meses) {
            foco = somarMeses(foco, Number(alvo.dataset.meses));
            desenhar();
        } else if (alvo.dataset.dia) {
            if (permitido(deIso(alvo.dataset.dia))) escolher(alvo.dataset.dia);
        } else if (alvo.hasAttribute('data-hoje')) {
            if (permitido(new Date())) escolher(iso(new Date()));
        } else {
            escolher('');
        }
    });

    janela.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            // Fecha só o calendário, não o modal em volta.
            e.preventDefault();
            e.stopPropagation();
            janela.hidePopover();
            botao.focus();
            return;
        }
        if (!e.target.dataset.dia) return;
        const destino = {
            ArrowLeft: () => somarDias(foco, -1),
            ArrowRight: () => somarDias(foco, 1),
            ArrowUp: () => somarDias(foco, -7),
            ArrowDown: () => somarDias(foco, 7),
            Home: () => somarDias(foco, -foco.getDay()),
            End: () => somarDias(foco, 6 - foco.getDay()),
            PageUp: () => somarMeses(foco, e.shiftKey ? -12 : -1),
            PageDown: () => somarMeses(foco, e.shiftKey ? 12 : 1),
        }[e.key];
        if (!destino) return;
        e.preventDefault();
        foco = destino();
        desenhar();
        focarDia();
    });
    janela.addEventListener('focusout', (e) => {
        if (e.relatedTarget && !janela.contains(e.relatedTarget) && e.relatedTarget !== botao) janela.hidePopover();
    });

    // Os atalhos que abririam o calendário do navegador abrem este.
    input.addEventListener('keydown', (e) => {
        if (e.key !== 'F4' && !(e.altKey && e.key === 'ArrowDown')) return;
        e.preventDefault();
        janela.showPopover();
    });
}

// No toque, o seletor de data do próprio aparelho é maior e melhor que uma grade pequena.
if (!window.matchMedia('(pointer: coarse)').matches) {
    document.querySelectorAll('input[type="date"].auth-input:not([readonly]):not([disabled])').forEach(comCalendario);
}

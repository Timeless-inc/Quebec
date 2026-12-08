// Busca para dropdowns longos (padrão combobox). O <select> fica escondido no formulário e continua
// dono do nome, do valor e do evento "change"; o campo de texto no lugar dele só filtra e escolhe.
const MUITAS_OPCOES = 15;
const simples = (texto) => texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const criar = (tag, props, atributos = {}) => {
    const el = Object.assign(document.createElement(tag), props);
    Object.entries(atributos).forEach(([nome, valor]) => el.setAttribute(nome, valor));
    return el;
};

function comBusca(select, n) {
    const id = `busca-${n}`;
    const obrigatorio = select.required;
    const rotulo = select.labels[0] ?? select.parentElement.querySelector('label');

    const caixa = criar('div', { className: 'sre-busca' });
    const campo = criar('input', { id, type: 'text', className: 'auth-input', autocomplete: 'off', spellcheck: false,
        required: obrigatorio, disabled: select.disabled, placeholder: 'Selecione ou digite para buscar' },
        { role: 'combobox', 'aria-expanded': 'false', 'aria-autocomplete': 'list', 'aria-controls': `${id}-lista` });
    const lista = criar('div', { id: `${id}-lista`, className: 'sre-busca-lista' },
        { role: 'listbox', popover: 'manual', 'aria-label': rotulo?.textContent.trim() ?? 'Opções' });
    const aviso = criar('p', { className: 'sr-only' }, { role: 'status' });
    if (select.hasAttribute('aria-invalid')) campo.setAttribute('aria-invalid', select.getAttribute('aria-invalid'));
    if (rotulo) rotulo.htmlFor = id;

    select.before(caixa);
    caixa.append(campo, lista, aviso, select);
    select.required = false;
    select.style.display = 'none';

    let escolhiveis = [];
    let ativo = -1;
    const aberta = () => lista.matches(':popover-open');
    const sincronizar = () => { campo.value = select.value === '' && obrigatorio ? '' : (select.selectedOptions[0]?.text ?? ''); };

    function desenhar(busca) {
        const palavras = simples(busca).split(/\s+/);
        let grupo = null;
        escolhiveis = [];
        lista.replaceChildren();
        [...select.options].forEach((opcao, i) => {
            // A opção vazia de um campo obrigatório é só o "Selecione".
            if ((obrigatorio && opcao.value === '') || !palavras.every((p) => simples(opcao.text).includes(p))) return;
            const doGrupo = opcao.parentElement.tagName === 'OPTGROUP' ? opcao.parentElement.label : null;
            if (doGrupo && doGrupo !== grupo) lista.append(criar('div', { className: 'sre-busca-grupo', textContent: doGrupo }, { role: 'presentation' }));
            grupo = doGrupo;
            const item = criar('div', { id: `${id}-${i}`, textContent: opcao.text },
                { role: 'option', 'aria-selected': String(opcao.selected && opcao.value !== ''), 'aria-disabled': String(opcao.disabled) });
            item.addEventListener('click', () => escolher(opcao));
            lista.append(item);
            if (!opcao.disabled) escolhiveis.push({ item, opcao });
        });
        const total = lista.querySelectorAll('[role="option"]').length;
        if (!total) lista.append(criar('div', { className: 'sre-busca-grupo', textContent: 'Nenhum resultado. Tente outra palavra.' }, { role: 'presentation' }));
        aviso.textContent = total === 1 ? '1 opção' : `${total} opções`;
    }

    function marcar(i) {
        escolhiveis[ativo]?.item.removeAttribute('data-ativo');
        ativo = Math.max(0, Math.min(i, escolhiveis.length - 1));
        const atual = escolhiveis[ativo]?.item;
        if (!atual) return campo.removeAttribute('aria-activedescendant');
        atual.setAttribute('data-ativo', '');
        atual.scrollIntoView({ block: 'nearest' });
        campo.setAttribute('aria-activedescendant', atual.id);
    }

    // A lista fica na camada do topo (popover), para não ser cortada por modal ou cartão.
    function posicionar() {
        const r = campo.getBoundingClientRect();
        const abaixo = window.innerHeight - r.bottom - 14;
        const paraCima = abaixo < 240 && r.top > abaixo;
        Object.assign(lista.style, {
            left: `${r.left}px`,
            width: `${r.width}px`,
            top: paraCima ? 'auto' : `${r.bottom + 6}px`,
            bottom: paraCima ? `${window.innerHeight - r.top + 6}px` : 'auto',
            maxHeight: `${Math.min(320, paraCima ? r.top - 14 : abaixo)}px`,
        });
    }

    function abrir(busca = '') {
        if (campo.disabled) return;
        desenhar(busca);
        if (!aberta()) {
            lista.showPopover();
            window.addEventListener('scroll', posicionar, true);
            window.addEventListener('resize', posicionar);
        }
        campo.setAttribute('aria-expanded', 'true');
        posicionar();
        ativo = -1;
        marcar(busca ? 0 : escolhiveis.findIndex((e) => e.opcao.selected));
    }

    function fechar() {
        if (aberta()) lista.hidePopover();
        window.removeEventListener('scroll', posicionar, true);
        window.removeEventListener('resize', posicionar);
        campo.setAttribute('aria-expanded', 'false');
        campo.removeAttribute('aria-activedescendant');
        sincronizar();
    }

    function escolher(opcao) {
        if (opcao.disabled) return;
        opcao.selected = true;
        campo.removeAttribute('aria-invalid');
        fechar();
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    campo.addEventListener('click', () => { campo.select(); abrir(); });
    campo.addEventListener('focus', () => campo.select());
    campo.addEventListener('blur', fechar);
    campo.addEventListener('input', () => abrir(campo.value.trim()));
    campo.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!aberta()) return abrir();
            marcar(ativo + (e.key === 'ArrowDown' ? 1 : -1));
        } else if (e.key === 'Enter' && aberta()) {
            e.preventDefault();
            if (escolhiveis[ativo]) escolher(escolhiveis[ativo].opcao);
        } else if (e.key === 'Escape' && aberta()) {
            // Fecha só a lista, não o modal em volta.
            e.preventDefault();
            e.stopPropagation();
            fechar();
        }
    });
    lista.addEventListener('mousedown', (e) => e.preventDefault());
    select.addEventListener('change', sincronizar);
    select.form?.addEventListener('reset', () => setTimeout(sincronizar));
    sincronizar();
}

document.querySelectorAll('select.auth-input').forEach((select, n) => {
    if (select.options.length > MUITAS_OPCOES) comBusca(select, n);
});

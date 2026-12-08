// Abas de acesso rápido do painel da equipe: cada página visitada vira uma aba.
// As abas ficam no navegador (por usuário) e guardam só chave e URL; rótulo e ícone vêm do servidor.
const ehCaminhoInterno = (url) => typeof url === 'string' && url.startsWith('/') && !url.startsWith('//');

export default ({ userId, sections, current, closing }) => ({
    sections,
    current,
    tabs: [],

    get storageKey() {
        return `sre.cradt.tabs.${userId}`;
    },

    init() {
        let salvas = [];
        try {
            salvas = JSON.parse(localStorage.getItem(this.storageKey)) ?? [];
        } catch {
            // armazenamento indisponível ou corrompido: recomeça só com a página atual
        }

        this.tabs = Array.isArray(salvas)
            ? salvas.filter((tab) => this.sections[tab?.key] && ehCaminhoInterno(tab.url))
            : [];

        // O servidor pede para fechar a guia de uma tela que deixou de fazer sentido.
        if (closing) this.tabs = this.tabs.filter((tab) => !tab.url.split('?')[0].endsWith(closing));

        if (this.current) {
            const url = location.pathname + location.search;
            const aba = this.tabs.find((tab) => tab.key === this.current);
            if (aba) {
                aba.url = url;
            } else {
                this.tabs.push({ key: this.current, url });
            }
        }

        this.save();
    },

    save() {
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(this.tabs));
        } catch {
            // sem armazenamento: as abas valem só nesta página
        }
    },

    close(key) {
        const index = this.tabs.findIndex((tab) => tab.key === key);
        if (index === -1 || this.tabs.length < 2) return;

        this.tabs.splice(index, 1);
        this.save();

        if (key === this.current) {
            location.href = (this.tabs[index] ?? this.tabs[index - 1]).url;
        }
    },
});

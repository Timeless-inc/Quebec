# Refatoração do painel CRADT

Escopo desta fase: dashboard de requerimentos da equipe (`/cradt`), navegação, detalhes e modais de decisão. Próxima etapa: painel do aluno.

## Proposta mantida

Fila de requerimentos com filtro por status, busca por nome/CPF/matrícula, filtro por data, eventos acadêmicos, solicitações de alteração de perfil e as quatro decisões (finalizar, indeferir, pendência, encaminhar), mais detalhes e PDF. Paleta e tipografia do Manual de Marca SRE (Floresta, Esmeralda, Papel, Figtree).

## Referências e o que se aplicou

| Referência | Achado | Aplicação |
|---|---|---|
| [GOV.UK Tag](https://design-system.service.gov.uk/components/tag/) e [MoJ case list](https://design-patterns.service.justice.gov.uk/pages/case-list/) | Tag serve só para status, de baixa proeminência; filtragem pelo componente de filtro | Um componente único `x-status-tag`; filtros fora da lista |
| [Carbon status indicators](https://www.carbondesignsystem.com/patterns/status-indicator-pattern) | Cor não carrega significado sozinha: ícone, forma e rótulo juntos | Toda tag tem ícone + texto + cor |
| [NN/g data tables](https://nngroup.com/articles/data-tables) e [Visa dynamic table](https://design.visa.com/patterns/dynamic-table/usage/) | Filtros descobríveis com estado ativo claro; no máximo 2 botões só de ícone por linha; ações não podem depender de hover | Ações com rótulo; "Mais" (menu) agrupa o secundário; filtros como abas com contagem |
| [Alberta DS: tabs com contagem](https://design.alberta.ca/examples/show-different-views-of-data-in-a-table) | Contagem no cabeçalho da aba | Contagem por status (respeita busca e data) |
| [WCAG 2.2 alvo mínimo](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) | 24px mínimo (AA), 44px recomendado | Botões 40px no celular, 36px no desktop |

## O que mudou

- **Cabeçalho**: sai a faixa "Prioridades" com 7 botões coloridos e 3 de gestão. Entra título + resumo ("485 aguardando atendimento").
- **Filtros**: links reais (`?status=`) com contagem, cada aba na cor do seu status (tinta quando inativa, cor cheia quando ativa). Removida a dupla filtragem cliente + recarga de `filterJustificativas.js` nesta tela (o arquivo continua, pois o painel do aluno ainda o usa).
- **Filtro de data** passou a funcionar: o campo existia, mas o controller ignorava `date_filter`.
- **Linha do requerimento**: uma linha com status, tipo, aluno, matrícula, data relativa e responsável, no lugar de 3 a 4 caixas com ícone. Selos Novo/Antigo/Muito antigo viraram tags na linha (antes saíam cortados no canto).
- **Decisão**: os quatro botões visíveis, rotulados e na cor do status que produzem (verde, vermelho, âmbar, violeta); Detalhes e PDF ao lado. Sem menu "Mais".
- **Detalhes**: modal de 520 linhas com gradientes e cartões aninhados virou `x-requerimento-detalhes` (listas de definição, uma lógica de resposta/motivo por status).
- **Modais de decisão**: quatro cópias com cabeçalhos coloridos viraram `x-decisao-modal`. Ids, nomes de campos e classes que os scripts usam foram preservados.
- **Eventos**: de volta ao topo (posição original), em grade de cards sem caixa externa, borda vermelha/âmbar quando encerra hoje/em até 3 dias, ações no cabeçalho, estado vazio de uma linha, confirmação antes de excluir.
- **Nav**: assinatura SRE + IFPE (igual às telas de acesso), sem URL externa.
- **Código**: removida a classe `Justificativa` (fazia um `find()` extra por linha); `forwarding.receiver` agora vem por eager load.

## Revisão 1 (feedback)

Foram devolvidos o esquema de cores nos botões e os eventos no topo. As cores agora vivem em um só lugar: classes `.tone-*` e `.btn-sre-*` em `resources/css/app.css`, usadas por `x-status-tag`, pelas abas de filtro e pelos botões de decisão.

## Armadilha conhecida: Bootstrap + Tailwind

O layout CRADT ainda carrega o CSS completo do Bootstrap. As utilitárias dele (`.p-4`, `.py-5`, `.gap-3`, `.border`...) usam `!important` e escala diferente da do Tailwind, então `py-5` virava 48px em vez de 20px. Nos arquivos refatorados as classes que colidem usam o modificador `!` do Tailwind (`!p-4`, `sm:!p-5`, `!gap-3`, `!border`). Ao criar markup novo nesta área, usar `!` nesses casos. A correção definitiva é remover o Bootstrap CSS, o que depende de portar os modais de evento e o relatório.

## Pendente

- Modais de evento (`event-add`, `event-edit`, `event-config`, `event-add-exception`): ainda em Bootstrap azul.
- Relatórios e Usuários: herdam nav e cabeçalho novos, mas os botões internos seguem azuis.
- Remover Bootstrap CSS e os overrides `!important` em `layouts/appcradt.blade.php`.
- Painel do aluno (usa `justificativa-aluno` e `filterJustificativas.js`): reaproveitar `x-status-tag` e as classes `btn-sre-*`.
- Ordenação por mais antigo primeiro (a referência do DfE usa isso na fila de casos).
- Não verificado visualmente: solicitações de alteração de perfil e lista de eventos com dados (o banco local não tem nenhum).

## Revisão 2 (UI e usabilidade da fila)

Verificado no navegador em 1440, 1024 e 390 px, sem rolagem horizontal da página em nenhum deles.

- **Chips de status**: quebram linha em qualquer largura (antes rolavam e cortavam "Pendente" no celular; em 1024 px "Indeferido" caía sozinho). Padding menor para caberem em uma linha a partir de 1024 px. Foco com contorno sólido.
- **Busca e data**: rótulos visíveis mantidos, `role="search"`, "Buscar" e "Limpar" em largura total no celular, campos de 44 px no toque. Nova linha de resultado (`role="status"`): "5 requerimentos · busca por "Cynthia"".
- **Cartão**: metadados em lista de definição com rótulos visíveis (Matrícula, Criado em, Responsável) que quebram por item, sem truncar com reticências e sem ícone órfão no fim da linha. Matrícula em fonte monoespaçada (I, 1, O e 0 distinguíveis).
- **Ações**: dois grupos com `role="group"` (consultar e decidir). No celular, grade 2x2 com alvo de 44 px; no desktop, uma linha com divisor. Nenhuma ação escondida. Rótulos de leitor de tela incluem o número do requerimento.
- **Idade x status**: "Novo", "Antigo" e "Muito antigo" agora são retângulos com ícone (ampulheta, estrela); status continua em pílula com ícone e texto. Antes "Muito antigo" e "Indeferido" eram duas pílulas vermelhas.
- **Foco de teclado**: o anel `campus/30` tinha contraste muito baixo. `.btn-sre` usa `ring-2 ring-esmeralda ring-offset-2`; chips e paginação usam `outline` sólido.
- **Hierarquia**: título da fila em `text-xl`, "Eventos acadêmicos" em `text-base`. Eventos com botões em grade no celular.
- **Paginação**: `vendor/pagination/sre.blade.php`, só para esta tela (a `tailwind` segue nos demais painéis). Português, paleta SRE, "Página X de Y" no celular.

Limitações conhecidas: o resumo do cabeçalho ("N aguardando atendimento") usa as contagens que respeitam busca e data, então muda ao buscar. Não verificado visualmente: eventos cadastrados e solicitações de perfil (banco local sem dados).

## Revisão 3 (hierarquia e leitura dos cartões)

Ordem de leitura do cartão: status e alertas, número e tipo (`#1003 · Outros`, o maior texto), solicitante (linha própria), grade de dados complementares com rótulo acima do valor (Matrícula, Criado em, Responsável). Em 1440 e 1024 px as colunas dessa grade têm largura fixa e alinham de um cartão para o outro.

- **Ações em dois grupos fixos**: consulta (Detalhes, PDF) sempre no canto superior direito; decisão numa faixa própria no rodapé, com título visível "Decisão" e `aria-labelledby`, só nos estados que permitem decidir (`em_andamento`, `devolvido`). Nenhuma ação foi escondida ou removida. Só "Finalizar" é sólido; Indeferir, Pendência e Encaminhar mantêm os tons de status pedidos na Revisão 1.
- **Eventos acadêmicos** virou faixa secundária: título pequeno em musgo, estado vazio ao lado do título, botões todos em contorno (ícone colorido), divisor abaixo. A fila passa a ser o único bloco com título grande.
- **Mobile**: ações de consulta em 2 colunas, decisão em grade 2x2 dentro da faixa; data e tempo relativo quebram por bloco, sem partir "(há / 1 semana)".
- A tag de status subiu de 12 para 13 px, junto com as tags de idade, para ficarem legíveis ao lado do título de 18 px.

Verificado no navegador em 1440, 1024 e 390 px (sem rolagem horizontal), com textos longos injetados no DOM de um cartão. Pendente: eventos cadastrados (banco local sem dados) não foram vistos na nova faixa. No celular, a primeira linha da fila ainda começa após ~900 px (eventos, chips e busca empilhados).

## Revisão 4 (shell com sidebar e abas; Dashboard e Requerimentos)

Direção definida com a equipe e o professor orientador: quatro telas (Dashboard, Requerimentos, Relatórios, Usuários) com sidebar. Esta revisão cobre o shell, o Dashboard e Requerimentos.

- **Shell**: sidebar fixa em Floresta (logotipo horizontal negativo, assinatura IFPE em plaquinha branca, símbolo ampliado a 7%), gaveta abaixo de 1024 px. Barra superior com menu do usuário. Arquivos: `layouts/appcradt`, `navigation-cradt` (sidebar), `topbar-cradt`.
- **Abas de acesso rápido**: cada uma das quatro seções visitada vira uma aba na barra superior; a barra só aparece a partir da segunda aba. Guardadas em `localStorage` por usuário (chave `sre.cradt.tabs.{id}`, só chave e URL), com botão de fechar; fechar a aba atual abre a vizinha. Lógica em `resources/js/cradt-tabs.js`. Telas fora das quatro (perfil) não criam aba.
- **Dashboard** (`/cradt/dashboard`, rota `cradt`, `CradtController@dashboard`): indicadores que levam à fila filtrada, gráfico de rosca em CSS com tabela como alternativa textual, cinco requerimentos recentes, alertas, eventos e ações rápidas.
- **Requerimentos** (`/cradt`): título com ações de evento, evento em destaque (o vigente que encerra primeiro), quatro indicadores, filtros, busca, nova ordenação (`sort=recentes|antigos`) e faixa lateral na cor do status em cada cartão.
- **Componentes novos**: `x-page-title`, `x-kpi-card`, `x-evento-card`, `x-eventos-acoes`, `x-eventos-modais`. Classes `sre-*` em `app.css` (evitam a colisão com o Bootstrap).
- Removido o modal "Pré-cadastro CRADT" da antiga navegação (o botão que o abria estava comentado). A rota `cradt.register` continua.

Suposições: "Aguardando atendimento" = em andamento + pendente (regra já usada nos filtros). "Muito antigo" = em aberto há mais de 5 dias (regra do cartão). O sino de notificações das referências não foi incluído: o painel não tem esse recurso. Nas referências, o nome por extenso é "Requisitos de Extensão"; foi mantido "Requerimento Estudantil" (Manual de Marca).

Verificado no Chrome headless (1024, 1280, 1440 e 375 px, sem rolagem horizontal): dashboard, requerimentos, relatórios e usuários dentro do shell, criação e fechamento de abas, abertura do modal de detalhes, link "Abrir na fila" com âncora. Pendente: navegação por teclado completa e leitor de tela, Relatórios e Usuários ainda com visual antigo (botões azuis), modais de evento ainda em Bootstrap, solicitações de perfil (banco local sem dados).

## Revisão 5 (gráficos com Chart.js, Relatórios e Usuários)

- **Gráficos**: antes, a rosca do Dashboard era CSS (`conic-gradient` calculado no PHP) e o Relatórios carregava o Chart.js por CDN dentro da página. Agora tudo usa o `chart.js` do npm (já era dependência), empacotado pelo Vite em `resources/js/cradt-charts.js` (só os módulos usados), carregado com `@push('scripts')` nas páginas que têm gráfico. Canvas com `data-chart` (JSON) são inicializados automaticamente; o gerador de Relatórios usa `window.Chart` e `window.SREChart.palette`.
- **Cores de status**: variáveis CSS `--status-*` em `app.css` (legendas e gráficos leem a mesma fonte). Toda tabela de legenda continua na página como alternativa textual do gráfico.
- **Relatórios**: título, quatro indicadores, distribuição (barra segmentada), evolução (recebidos por mês nos últimos 6 meses, dado real: `created_at`), detalhamento por status e o gerador existente (simples e cruzado, CSV, Meu relatório em PDF) com campos e botões no padrão SRE, mensagens de erro na página (antes `alert`), botão com estado "Gerando..." e validação de período no próprio modal. O gráfico de evolução mostra só "Recebidos": não há coluna de data de finalização para uma série de finalizados.
- **Usuários** (lista e edição): mesmo padrão; no layout do Diretor Geral (que ainda usa o slot de cabeçalho) o título continua no cabeçalho. Lista com botões "Editar" e "Excluir" com rótulo e confirmação, tabela com rolagem limitada à região no celular, paginação `sre`.

Não implementado das referências: barra de filtros do Relatórios (período, datas e status) com "Aplicar filtros". Exigiria reescrever os endpoints do gerador; o recorte atual é por mês e ano.

## Revisão 6 (sidebar recolhível)

- Botão no início da barra superior (só a partir de 1024 px) recolhe a sidebar para uma coluna de 80 px só com ícones (símbolo SRE no lugar do logotipo; nome da seção em `title` e em texto para leitor de tela). `aria-expanded` e rótulo "Recolher menu" / "Expandir menu" acompanham o estado.
- O estado fica em `localStorage` (`sre.cradt.sidebar`, global do navegador, não por usuário) e é aplicado por um script no `<head>`, antes da pintura, para não piscar entre páginas. O CSS depende de `html[data-sidebar="collapsed"]` (`app.css`). Abaixo de 1024 px o menu em gaveta continua sempre completo. Transição de largura de 200 ms, desligada com movimento reduzido.

## Revisão 7 (vários eventos, bloco de filtros e modal de detalhes)

- **Eventos no Dashboard**: o cartão mostra o total em um contador e exibe os 3 eventos que encerram primeiro; o restante fica em "Mostrar mais N eventos" (`<details>`, nativo, com teclado). Cada evento tem título que quebra linha, datas e etiquetas em uma linha que também quebra, e botões que descem para a linha seguinte em vez de cortar. Ajuste de espaçamento: o Bootstrap ainda aplica `py-3 !important`, então o cartão usa `!py-3 first:!pt-0 last:!pb-0`.
- **Eventos em Requerimentos**: o evento em destaque deixou de dividir a linha com os indicadores (com vários eventos o cartão crescia e esticava os indicadores). Agora é uma faixa em largura total acima, com "Ver mais N eventos" quando há outros, e os quatro indicadores ficam em uma linha própria.
- **Bloco "Todos os processos"**: título, filtros de status e busca ficam em um único cartão, com separador e espaçamento padronizados; a contagem de resultados fica abaixo, fora do cartão.
- **Modal de detalhes**: a coluna da direita só existe quando há conteúdo para ela (informações adicionais, anexos, anexos da finalização ou encaminhamento). Sem isso, o modal usa uma coluna só e não sobra área vazia. A mensagem "O aluno não enviou anexos." virou uma linha compacta com ícone, em vez de um bloco alto.

Verificado no Chrome headless (1440, 1024 e 375 px, sem rolagem horizontal), com 5 eventos temporários no banco de desenvolvimento (removidos depois): faixa de destaque, cartão de eventos do Dashboard, bloco de filtros e modal com e sem conteúdo lateral (requerimento em andamento sem anexos e requerimento finalizado). Não verificado: modal com anexos reais e com encaminhamento (não há dados assim no banco de desenvolvimento) e uso por leitor de tela.

## Revisão 8 (indicadores e filtros, cartão de requerimento, modal em colunas, seeder de demonstração)

- **Indicadores e filtros (decisão final)**: a tentativa de manter só os indicadores do topo como filtro não funciona quando há conteúdo entre eles e a fila (solicitações de perfil, por exemplo): ao rolar até a lista, o filtro fica longe e o estado ativo se perde. Por isso o filtro de status voltou a ser os chips (com contagem e estado ativo), no mesmo cartão da busca, junto da lista. Os seis indicadores do topo (Em aberto, Pendente, Encaminhado, Devolvido, Finalizado, Indeferido) ficam como resumo e atalho, sem estado ativo; seis colunas a partir de 1440 px, três de 768 a 1439 px e duas abaixo disso. `x-kpi-card` ganhou a prop `compact`; os nomes das classes `tone-*` ficam literais no componente, porque o Tailwind não gera classes montadas por concatenação.
- **Gráficos e fatias pequenas**: Encaminhado e Devolvido (2 de 1.022, 0,2% cada) existiam nos dados e nas legendas, mas a fatia tinha menos de 1 pixel e sumia no desenho. Em `cradt-charts.js`, toda fatia com valor real abaixo de 2% do total ganha largura mínima de 2% (rosca do Dashboard e barra de Relatórios); tooltip e tabelas continuam com o valor e o percentual reais, e uma nota nos dois cartões explica a regra quando ela é aplicada. Suposição adotada: 2% como mínimo visual.
- **Cartão de requerimento**: a grade de duas colunas a partir de 1400 px deixava um vão entre Detalhes/PDF e os botões de decisão. Agora a decisão fica sempre numa faixa própria no rodapé do cartão (como já ocorria abaixo de 1400 px), em qualquer largura.
- **Modal de detalhes**: as seções (Solicitante, Observações, respostas, informações adicionais, anexos, encaminhamento) passam a fluir em duas colunas balanceadas (CSS columns, a partir de xl) quando há conteúdo para a segunda coluna; as colunas terminam quase na mesma altura. Sem esse conteúdo, uma coluna só. No modo de duas colunas a Chave ocupa a linha inteira do bloco do solicitante.
- **Seeder de demonstração** (`database/seeders/CradtDemoSeeder.php`, não faz parte do `DatabaseSeeder`): 19 requerimentos cobrindo os seis status, idades (novo, antigo, muito antigo), textos curtos e longos, nomes e tipos longos, anexos (0 a 3, nomes longos), anexos de finalização, respostas e motivos, encaminhamentos e devoluções; 6 eventos (um que encerra hoje, um em 2 dias, dois de exceção, um futuro); 3 solicitações de alteração de perfil; 4 usuários de demonstração (senha 12345678, e-mail `@demo.ifpe.test`). Roda com `php artisan db:seed --class=CradtDemoSeeder`, é refeito a cada execução e removido com `CRADT_DEMO_REMOVER=1`. Bloqueado em produção. Os anexos só abrem com `php artisan storage:link`.

Verificado no Chrome headless (1450, 1440, 1300, 1100 e 375 px) com os dados do seeder: indicadores de resumo (quebra de colunas), chips de filtro com estado ativo junto da fila, fila, cartões, quatro variações do modal (pendente sem lateral, em andamento com três anexos, devolvido, encaminhado), eventos do Dashboard, solicitações de perfil e gráficos com as fatias mínimas. Pendente: modal com anexo de finalização e indeferido (conferidos só no código), abertura real dos anexos (sem `storage:link` no ambiente) e leitor de tela.

## Revisão 9 (tela do aluno no novo layout, mais encaminhados e devolvidos no seeder)

- **Layout do aluno** (`layouts/app.blade.php`, usado por Dashboard, Novo requerimento e Perfil): passou a usar o mesmo shell da CRADT (sidebar, barra superior com abas de acesso rápido, recolher menu, link "Pular para o conteúdo"), reaproveitando os parciais `navigation-cradt` e `topbar-cradt`, que recebem `$secoes` e `$secaoAtual` do layout. Seções (suposição adotada): Dashboard, Novo requerimento e Perfil. O slot `$header` continua aceito, porque as páginas de requerimento e perfil ainda o usam.
- **Notificações**: o sino saiu do menu antigo (`navigation.blade.php`, removido) e virou um bloco opcional da barra superior (`$notificacoes`), com o script em `layouts/notificacoes-script.blade.php`. Mantém os ids que `public/js/notifications.js` espera.
- **Dashboard do aluno** (`dashboard/index.blade.php`): título com ação "Novo requerimento", eventos em modo somente leitura (`x-evento-card` com a prop `leitura`: sem nome de aluno, sem Editar e Excluir), quatro indicadores (Em aberto, Pendente, Finalizado, Indeferido) como atalhos, chips de filtro com contagem e estado ativo, lista de cartões, estado vazio com e sem filtro e paginação `sre`. As contagens vêm de uma única consulta agrupada em `DashboardController` (`$statusCounts`). "Em aberto" soma em andamento, pendente, encaminhado e devolvido; encaminhado e devolvido aparecem ao aluno como "Em andamento".
- **Cartão do aluno** (`x-justificativa-aluno`): agora componente anônimo (a classe consultava todos os requerimentos a cada cartão). Mostra status, "Novo" (criado há menos de 7 dias, suposição adotada), servidor responsável e resposta da equipe quando há, Detalhes, PDF e, nos pendentes, "Corrigir requerimento". O modal de detalhes é o mesmo da equipe com a prop `aluno`, que esconde a Chave, mapeia o status e não mostra mensagens internas de encaminhamento.
- **Removidos**: `layouts/navigation.blade.php`, `app/View/Components/JustificativaAluno.php`, `public/js/filterJustificativas.js` (só o dashboard antigo usava) e o Alpine por CDN em `application/index` e `application/edit` (o Alpine já vem do `app.js`; duas cópias quebram as abas).
- **Seeder**: mais 8 casos de encaminhado e devolvido para os alunos de demonstração e 15 requerimentos para a conta de teste `aluno@aluno.com` (todos os status, com encaminhados e devolvidos, anexos, pendências com resposta, finalizados com anexos). Os requerimentos de demonstração passam a ter chave `dede0000-...` (continua um uuid válido) e a limpeza apaga por esse prefixo também, para não depender do e-mail. Sem a conta de teste, os casos dela são ignorados.

Verificado no Chrome headless com a conta `aluno@aluno.com` (1440, 1100 e 375 px; sem rolagem horizontal em 375 e 1100): dashboard completo, chips, cartões com pendente e "Corrigir requerimento", modal de um encaminhado (aparece "Em andamento", sem Chave e sem mensagem interna), sino de notificações aberto, abas de acesso rápido, Novo requerimento e Perfil dentro do shell. PDF gerado para os 39 requerimentos de demonstração (via `PDFController`, sem erro). Não verificado: recolher a sidebar e a navegação por teclado nas telas do aluno, página 2 da paginação, "Corrigir requerimento" até o envio, leitor de tela. Pendente fora do escopo: o Perfil mostra o título duas vezes e botão vermelho (conteúdo antigo, só ganhou o shell), e `pdf/requerimento.blade.php` ainda emite aviso `explode(null)` (preexistente).

## Revisão 10 (notificações do aluno)

- **Painel do sino** (`layouts/topbar-cradt.blade.php`, só quando o layout define `$notificacoes`): cabeçalho com título e resumo ("N novas" ou "Tudo em dia"), um ícone por tipo de evento (requerimento criado, status alterado, novo evento, evento expirando, boas-vindas), título, tempo relativo ("há 4 horas", com data completa no `title` e data absoluta após 30 dias), mensagem limitada a 3 linhas e um ponto verde nas não lidas (junto de texto para leitor de tela, não só cor). Não lidas são botões: ativar marca como lida na hora e desfaz se o servidor falhar. Estados: carregando (esqueleto), vazio (ícone e orientação) e falha ao marcar (aviso). Contador limitado a "9+", sino preenchido quando há não lidas, `aria-expanded`, Escape devolve o foco ao botão, rótulo do botão informa a quantidade de não lidas. No celular o painel ocupa a largura da tela, abaixo da barra.
- **Fonte dos dados única** (`layouts/notificacoes-script.blade.php` e `public/js/notifications.js`): antes havia dois scripts buscando e desenhando a lista (o antigo reescrevia a lista a cada 5 s no estilo cinza). Agora `notifications.js` continua buscando (ao abrir e a cada 5 s) e, se existir `window.sreRenderNotificacoes`, entrega a lista a ela e não desenha nada; os demais layouts não mudam. A lista só é redesenhada quando algo muda, para não perder foco e rolagem. Título e mensagem são escapados (antes entravam como HTML cru).
- **Marcar como lida** passou a só marcar; o script antigo excluía a notificação do banco depois de lida, comportamento que o novo painel não usa (suposição: manter o histórico).
- **Aviso rápido** (`#popup-notification` em `layouts/app.blade.php`): estilos inline e regras soltas do `<style>` do layout viraram `.sre-toast` em `app.css`, no canto superior direito (largura total no celular), com `role="status"`. A cor da barra de tempo por tipo continua vindo de `notifications.js`.
- Animação de entrada de 180 ms (painel e aviso), desligada com movimento reduzido.

Verificado no Chrome headless com `aluno@aluno.com` (1440 e 375 px): painel aberto, `aria-expanded`, contador e rótulo, marcar uma como lida (7 para 6, "6 novas") e aviso rápido sobre o painel no celular. Não verificado: estado vazio (a conta tem 7 notificações), esqueleto de carregamento, Escape e navegação por teclado dentro do painel, leitor de tela. Os layouts do Diretor Geral e outros ainda usam o sino antigo.

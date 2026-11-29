# Quebec

O Quebec é o projeto que dá vida ao Sistema de Requerimento Estudantil (SRE), uma plataforma web criada para organizar, digitalizar e dar mais transparência aos pedidos acadêmicos do IFPE Campus Igarassu.

Na prática, o sistema foi pensado para reduzir a dependência de formulários dispersos, planilhas e trocas manuais de e-mail, reunindo em um só lugar o envio de solicitações, o acompanhamento de status, os encaminhamentos internos e o histórico de movimentações.

## Sobre o projeto

O SRE nasce como uma resposta a um problema cotidiano da comunidade acadêmica: o caminho para abrir, acompanhar e concluir um requerimento ainda era fragmentado e pouco intuitivo. A proposta do sistema é deixar esse processo mais simples para o estudante e mais organizado para os setores responsáveis.

O projeto é desenvolvido com base em levantamento com discentes, reuniões com a CRADT e validação em ambiente controlado com estudantes do campus. O resultado é uma plataforma que busca aproximar a experiência digital da rotina real da instituição, com foco em clareza, agilidade e autonomia.

## Prévia do sistema

[(Clique Aqui) - Sistema de Requerimento Estudantil](https://freeimage.host/a/sistema-de-requerimento-estudantil.H3CdwQ)


## O que o sistema oferece

- Para o Estudante: criação de requerimentos, acompanhamento do andamento, acesso ao histórico e recebimento de notificações.
- Para a CRADT: análise das solicitações, complementações, encaminhamentos e gestão do fluxo dos pedidos.
- Para a Coordenadores e Responsáveis: processamento de encaminhamentos, consultas e avaliação de aprovação.
- Para a Instituição: centralização das informações, rastreabilidade dos processos e redução de retrabalho.

## Estrutura do projeto

A estrutura segue o padrão do Laravel e organiza o sistema da seguinte forma:

- `app/`: regras de negócio, modelos, controladores, serviços, eventos, notificações e mailables.
- `bootstrap/`: inicialização da aplicação.
- `config/`: configurações gerais do projeto.
- `database/`: migrações, factories e seeds.
- `public/`: ponto de entrada da aplicação e arquivos públicos.
- `resources/`: views, estilos e scripts da interface.
- `routes/`: definição das rotas do sistema.
- `storage/`: arquivos gerados pela aplicação, logs e uploads.
- `tests/`: testes automatizados.

## Tecnologias e recursos

- Laravel 11
- PHP 8.2+
- Vite e Tailwind CSS para a interface
- Laravel Breeze para autenticação
- Geração de relatórios e documentos em PDF
- Notificações e atualização de status
- Recursos de gráficos e painéis administrativos

## Requisitos

Antes de rodar o projeto, verifique se você tem instalado:

- PHP 8.2 ou superior
- Composer
- Node.js com npm

## Como executar localmente

1. Clone o repositório:

    ```bash
    git clone https://github.com/Timeless-inc/Quebec.git
    cd Quebec
    ```

2. Instale as dependências do PHP:

    ```bash
    composer install
    ```

3. Instale as dependências do frontend:

    ```bash
    npm install
    ```

4. Configure o ambiente:

    Copie o arquivo `.env.example` para `.env` e ajuste as configurações do seu ambiente, principalmente banco de dados, e-mail e demais serviços usados pela aplicação.

5. Gere a chave da aplicação:

    ```bash
    php artisan key:generate
    ```

6. Execute as migrações e os seeds:

    ```bash
    php artisan migrate --seed
    ```

7. Inicie o projeto em modo desenvolvimento:

    ```bash
    composer run dev
    ```

    Esse comando sobe a aplicação, o Vite, os logs e o listener de filas em um único passo.

Se preferir iniciar manualmente, você também pode usar `php artisan serve` e `npm run dev` em terminais separados.

8. Instale e inicie o Reverb:

    ```bash
    php artisan reverb:install 
    ```
    e depois rode o comando para iniciar o Reverb:

    ```bash
    php artisan reverb:start
    ```

9. Execute o a fila de jobs do Laravel:

    ```bash
    php artisan queue:work
    ```

Aqui é apenas caso queira testar o envio de emails e notificações, caso contrário, não é necessário. (Faltando setar apenas um Sandbox de email para testes, como Mailtrap ou Mailhog no .env).

## Backup do banco com rclone (TSK60)

O comando `php artisan db:backup` gera um dump MySQL/MariaDB com `mysqldump`, compacta em `.sql.gz` e envia pelo rclone para a subpasta `backups` da [pasta do Drive da TSK60](https://drive.google.com/drive/folders/1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14). O SQL inclui dados, estrutura, rotinas, eventos e triggers. A cópia local fica em `storage/app/private/backups`, fora do diretório público.

### Preparar o servidor

1. Instale o cliente MySQL/MariaDB compatível com o servidor, o [rclone](https://rclone.org/install/) e a extensão `zlib` do PHP. A conta do banco deve poder ler todas as tabelas, views, rotinas e eventos. `--single-transaction` garante consistência para tabelas InnoDB; evite alterações de estrutura durante o backup.
2. Com o usuário que executa o Laravel/scheduler, rode `rclone config`. Crie um remoto chamado `gdrive`, tipo `drive`, com escopo `drive`, e autorize uma conta com permissão de edição na pasta informada. Use seu próprio OAuth client ID/secret conforme a [documentação do Google Drive no rclone](https://rclone.org/drive/#making-your-own-client-id). Uma pasta compartilhada comum não exige configurar um Shared Drive. Para servidores sem navegador, siga a [autorização remota](https://rclone.org/remote_setup/).
3. Configure o `.env`:

    ```env
    BACKUP_ENABLED=false
    BACKUP_TIMEZONE=America/Fortaleza
    BACKUP_MYSQLDUMP_PATH=mysqldump
    BACKUP_RCLONE_PATH=rclone
    BACKUP_RCLONE_CONFIG=
    BACKUP_RCLONE_REMOTE=gdrive:backups
    BACKUP_DRIVE_FOLDER_ID=1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14
    BACKUP_TIMEOUT=3600
    BACKUP_KEEP_DAYS=28
    BACKUP_RCLONE_KEEP_DAYS=0
    ```

    O comando usa a conexão padrão do Laravel (`DB_*` ou `DB_URL`), incluindo `DB_SOCKET`. A senha é fornecida ao processo por variável de ambiente. Os binários podem ser caminhos absolutos; no Windows, por exemplo, `BACKUP_MYSQLDUMP_PATH="C:/xampp/mysql/bin/mysqldump.exe"` e `BACKUP_RCLONE_PATH="C:/tools/rclone/rclone.exe"`. Para MariaDB, utilize `mariadb-dump` quando esse for o nome do cliente instalado.

    `BACKUP_RCLONE_CONFIG` é opcional: vazio usa a configuração padrão do rclone; para uma configuração própria, informe um caminho absoluto, como `/srv/quebec/secret/rclone.conf`. O arquivo contém tokens e deve permanecer fora do Git. `BACKUP_DRIVE_FOLDER_ID` define a raiz de todas as operações do rclone; `gdrive:backups` é relativo a essa pasta. Use `gdrive:` para gravar diretamente nela. `BACKUP_PATH` permite alterar o diretório local e `BACKUP_TIMEOUT` limita cada processo em segundos.

4. Recarregue a configuração e teste:

    ```bash
    php artisan config:clear
    php artisan db:backup --no-upload
    php artisan db:backup
    rclone lsf gdrive:backups --drive-root-folder-id=1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14
    ```

    Se usar `BACKUP_RCLONE_CONFIG`, acrescente `--config=/caminho/rclone.conf` aos comandos manuais do rclone. Falhas retornam código de saída 1. Dumps incompletos são descartados; se o envio falhar, o dump completo e as cópias antigas locais são preservados. Para reenviar uma cópia preservada, use `rclone copy /caminho/sre-AAAAMMDD-HHMMSS-identificador.sql.gz gdrive:backups --drive-root-folder-id=1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14`.

### Agendamento e retenção

Após validar o envio, defina `BACKUP_ENABLED=true` e execute `php artisan config:cache` no servidor. O scheduler executa **uma vez por semana, aos domingos às 02:00**, no fuso `BACKUP_TIMEZONE` (padrão `America/Fortaleza`, UTC−3), sem sobrepor execuções agendadas. O horário independe do fuso geral da aplicação. Configure o cron do Laravel:

```cron
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

No Windows, configure o Agendador de Tarefas para executar `php artisan schedule:run` a cada minuto, com o diretório do projeto e o mesmo usuário que autorizou o rclone. `BACKUP_ENABLED=false` desativa apenas o agendamento; o comando manual continua disponível.

A retenção local padrão é de 28 dias para manter cópias das últimas semanas, aplicada depois de concluir o backup. `BACKUP_KEEP_DAYS=0` mantém todas as cópias locais. A exclusão remota vem desativada (`BACKUP_RCLONE_KEEP_DAYS=0`); um valor positivo habilita a remoção de `sre-*.sql.gz` mais antigos que esse número de dias, somente no diretório de destino, após um envio bem-sucedido. Reserve essa subpasta para backups desta instalação. O upload usa `rclone copy`, que não sincroniza exclusões.

### Restaurar uma cópia

Baixe o arquivo da pasta do Drive e importe em um banco de restauração vazio, utilizando um cliente compatível com a origem:

```bash
gunzip -c sre-AAAAMMDD-HHMMSS-identificador.sql.gz | mysql -h HOST -u USUARIO -p BANCO_RESTAURACAO
```

O dump contém dados do banco; mantenha as permissões da pasta do Drive restritas à equipe responsável. Valide periodicamente a restauração em ambiente separado.

## Contribuição

Contribuições são bem-vindas. Se você quiser colaborar, siga este fluxo:

1. Faça um fork do repositório.
2. Crie uma branch para sua alteração.
3. Implemente as mudanças e registre o commit.
4. Envie a branch para o repositório remoto.
5. Abra um pull request.

## Licença

Este projeto está licenciado sob a AGPL-3.0. Consulte o arquivo [LICENSE](LICENSE) para os detalhes completos.

## Equipe

Projeto desenvolvido por:

- Anderson Gabriel
- Aristoteles Lins
- Brenno Victor
- João Pedro
- Joyce Kelle
- Kauê Luí
- Luís Eduardo

Se desejar, você também pode acompanhar o repositório da equipe em [Timeless-inc](https://github.com/Timeless-inc).

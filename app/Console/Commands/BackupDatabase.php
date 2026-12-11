<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class BackupDatabase extends Command
{
    private const FILE_PATTERN = 'sre-*.sql.gz';

    protected $signature = 'db:backup {--no-upload : Gera apenas o dump local, sem enviar ao Drive}';

    protected $description = 'Gera um dump MySQL/MariaDB compactado e envia ao Google Drive via rclone';

    public function handle(): int
    {
        try {
            $conexao = DB::connection()->getConfig();

            if (! in_array($conexao['driver'], ['mysql', 'mariadb'], true)) {
                $this->error('O backup suporta apenas MySQL/MariaDB.');

                return self::FAILURE;
            }

            $remoto = config('backup.rclone.remote');

            if (! $this->option('no-upload') && blank($remoto)) {
                $this->error('Configure BACKUP_RCLONE_REMOTE ou utilize --no-upload para gerar apenas o dump local.');

                return self::FAILURE;
            }

            $diretorio = config('backup.path');
            File::ensureDirectoryExists($diretorio, 0700);
            $arquivo = $diretorio.DIRECTORY_SEPARATOR.'sre-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql.gz';

            $this->gerarDump($conexao, $arquivo);
            $this->info('Dump gerado: '.$arquivo);

            if (! $this->option('no-upload')) {
                $this->enviarParaRemoto($arquivo, $remoto);
            }

            $this->removerDumpsAntigos($diretorio, $arquivo);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Falha no backup: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    private function gerarDump(array $conexao, string $arquivo): void
    {
        $sql = $arquivo.'.sql.part';
        $compactado = $arquivo.'.part';
        $origem = null;
        $destino = null;

        try {
            if (! touch($sql) || ! chmod($sql, 0600)) {
                throw new RuntimeException('Não foi possível criar o arquivo temporário do dump.');
            }

            $comando = [
                config('backup.mysqldump'),
                '--user='.$conexao['username'],
                '--single-transaction',
                '--quick',
                '--routines',
                '--events',
                '--triggers',
                '--no-tablespaces',
                '--hex-blob',
                '--default-character-set='.($conexao['charset'] ?? 'utf8mb4'),
                '--result-file='.$sql,
            ];

            if (! empty($conexao['unix_socket'])) {
                $comando[] = '--socket='.$conexao['unix_socket'];
            } else {
                $comando[] = '--host='.$conexao['host'];
                $comando[] = '--port='.$conexao['port'];
            }

            $comando[] = '--';
            $comando[] = $conexao['database'];

            $resultado = Process::timeout(config('backup.timeout'))
                ->env(['MYSQL_PWD' => (string) $conexao['password']])
                ->run($comando);

            if ($resultado->failed()) {
                throw new RuntimeException('mysqldump: '.trim($resultado->errorOutput()));
            }

            clearstatcache(true, $sql);

            if (filesize($sql) === 0) {
                throw new RuntimeException('O mysqldump gerou um arquivo vazio.');
            }

            $origem = fopen($sql, 'rb');
            $destino = gzopen($compactado, 'wb9');

            if ($origem === false || $destino === false || ! chmod($compactado, 0600)) {
                throw new RuntimeException('Não foi possível abrir os arquivos para compactação.');
            }

            while (! feof($origem)) {
                $bloco = fread($origem, 1024 * 1024);

                if ($bloco === false || gzwrite($destino, $bloco) !== strlen($bloco)) {
                    throw new RuntimeException('Não foi possível compactar o dump completo.');
                }
            }

            fclose($origem);
            $origem = null;
            $fechado = gzclose($destino);
            $destino = null;

            if (! $fechado || ! rename($compactado, $arquivo)) {
                throw new RuntimeException('Não foi possível finalizar o dump compactado.');
            }
        } finally {
            if (is_resource($origem)) {
                fclose($origem);
            }

            if (is_resource($destino)) {
                gzclose($destino);
            }

            File::delete([$sql, $compactado]);
        }
    }

    private function enviarParaRemoto(string $arquivo, string $remoto): void
    {
        $opcoes = [];

        if ($configuracao = config('backup.rclone.config')) {
            $opcoes[] = '--config='.$configuracao;
        }

        if ($pasta = config('backup.rclone.drive_folder_id')) {
            $opcoes[] = '--drive-root-folder-id='.$pasta;
        }

        $rclone = config('backup.rclone.binary');
        $envio = Process::timeout(config('backup.timeout'))->run([
            $rclone, 'copy', $arquivo, $remoto, ...$opcoes,
        ]);

        if ($envio->failed()) {
            throw new RuntimeException('rclone: '.trim($envio->errorOutput()).'. O dump foi preservado em '.$arquivo);
        }

        $this->info('Dump enviado para '.$remoto);
        $dias = config('backup.rclone.keep_days');

        if ($dias > 0) {
            $limpeza = Process::timeout(config('backup.timeout'))->run([
                $rclone, 'delete', $remoto, '--min-age='.$dias.'d',
                '--include=/'.self::FILE_PATTERN, '--max-depth=1', ...$opcoes,
            ]);

            if ($limpeza->failed()) {
                throw new RuntimeException('O envio foi concluído, mas a limpeza do remoto falhou: '.trim($limpeza->errorOutput()));
            }
        }
    }

    private function removerDumpsAntigos(string $diretorio, string $arquivoAtual): void
    {
        $dias = config('backup.keep_days');

        if ($dias <= 0) {
            return;
        }

        $limite = now()->subDays($dias)->getTimestamp();

        foreach (File::glob($diretorio.DIRECTORY_SEPARATOR.self::FILE_PATTERN) as $dump) {
            if ($dump !== $arquivoAtual && filemtime($dump) < $limite) {
                File::delete($dump);
            }
        }
    }
}

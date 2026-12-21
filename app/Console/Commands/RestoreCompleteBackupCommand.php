<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use ZipArchive;

class RestoreCompleteBackupCommand extends Command
{
    protected $signature = 'dizany:restore-complete {uploadId} {userId?}';
    protected $description = 'Restaura en segundo plano una copia completa (.zip) con base de datos y archivos multimedia';

    public function handle(): int
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $uploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->argument('uploadId'));
        $zipPath = storage_path("app/backups/uploads/{$uploadId}.zip");
        $extractDir = storage_path("app/backups/tmp_restore_{$uploadId}");
        $emergencyDir = storage_path('app/backups/database');
        $emergencyName = 'dizany_emergencia_' . now()->format('Y-m-d_H-i-s') . '_' . Str::lower(Str::random(4)) . '.sql';
        $emergencyPath = $emergencyDir . DIRECTORY_SEPARATOR . $emergencyName;
        $emergencyCreated = false;

        try {
            if (! File::isFile($zipPath)) {
                throw new \RuntimeException('No se encontró el archivo ZIP subido.');
            }

            $this->writeStatus('running', 'Validando paquete ZIP y ubicando base de datos...', 12);

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new \RuntimeException('El archivo ZIP está dañado o no se pudo abrir.');
            }

            File::ensureDirectoryExists($extractDir);

            if ($zip->numFiles === 1 && str_ends_with(strtolower((string) $zip->getNameIndex(0)), '.zip')) {
                $this->writeStatus('running', 'Desempaquetando archivo ZIP interno de MEGA...', 16);
                $innerName = (string) $zip->getNameIndex(0);
                $innerPath = $extractDir . DIRECTORY_SEPARATOR . 'inner.zip';
                $inStream = $zip->getStream($innerName);
                if ($inStream) {
                    $outStream = fopen($innerPath, 'wb');
                    stream_copy_to_stream($inStream, $outStream);
                    fclose($outStream);
                    fclose($inStream);
                    $zip->close();
                    File::delete($zipPath);
                    if ($zip->open($innerPath) !== true) {
                        throw new \RuntimeException('No se pudo abrir el ZIP interno.');
                    }
                }
            }

            $sqlEntry = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($entryName === '' || str_contains($entryName, '..') || str_starts_with($entryName, '/')) {
                    continue;
                }
                if ($sqlEntry === null && preg_match('/^(?:database\/)?[^\/]+\.sql$/i', $entryName)) {
                    $sqlEntry = $entryName;
                }
            }

            if ($sqlEntry === null) {
                $zip->close();
                throw new \RuntimeException('El ZIP no contiene un respaldo .sql válido.');
            }

            $this->writeStatus('running', 'Creando copia de emergencia de la base actual...', 25);
            File::ensureDirectoryExists($emergencyDir);
            $this->createPortableDump($emergencyPath, (string) config('database.connections.mysql.database'));
            $emergencyCreated = true;

            $this->writeStatus('running', 'Activando modo mantenimiento y extrayendo archivos...', 42);
            Artisan::call('down', ['--retry' => 60]);

            $extractedSqlPath = $extractDir . DIRECTORY_SEPARATOR . 'database.sql';
            $sqlStream = $zip->getStream($sqlEntry);
            if (! $sqlStream) {
                $zip->close();
                throw new \RuntimeException('No se pudo leer el archivo SQL dentro del ZIP.');
            }
            $outSql = fopen($extractedSqlPath, 'wb');
            stream_copy_to_stream($sqlStream, $outSql);
            fclose($outSql);
            fclose($sqlStream);

            $this->writeStatus('running', 'Restaurando imágenes, comprobantes y archivos SUNAT...', 58);

            $targetMappings = [
                'files/public/uploads/' => public_path('uploads'),
                'public/uploads/' => public_path('uploads'),
                'files/public/comprobantes/' => public_path('comprobantes'),
                'public/comprobantes/' => public_path('comprobantes'),
                'files/storage/app/sunat/' => storage_path('app/sunat'),
                'storage/app/sunat/' => storage_path('app/sunat'),
            ];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($entryName === '' || str_ends_with($entryName, '/') || str_contains($entryName, '..') || str_starts_with($entryName, '/')) {
                    continue;
                }

                foreach ($targetMappings as $prefix => $destBase) {
                    if (str_starts_with($entryName, $prefix)) {
                        $relative = ltrim(substr($entryName, strlen($prefix)), '/');
                        if ($relative === '') {
                            break;
                        }
                        $destFile = $destBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                        File::ensureDirectoryExists(dirname($destFile));
                        $in = $zip->getStream($entryName);
                        if ($in) {
                            $out = fopen($destFile, 'wb');
                            stream_copy_to_stream($in, $out);
                            fclose($out);
                            fclose($in);
                        }
                        break;
                    }
                }
            }
            $zip->close();

            $this->writeStatus('running', 'Restaurando base de datos...', 78);
            try {
                $this->restoreSqlFile($extractedSqlPath);
            } catch (\Throwable $restoreError) {
                if ($emergencyCreated && File::isFile($emergencyPath)) {
                    $this->restoreSqlFile($emergencyPath);
                }
                throw $restoreError;
            }

            $this->writeStatus('running', 'Cerrando sesiones y limpiando temporales...', 94);
            $this->closeAllSessions();
            Artisan::call('cache:clear');

            $this->writeStatus('done', '¡Copia completa restaurada correctamente!', 100, [
                'redirect_to' => route('login', ['restored' => 1], false),
            ]);

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            report($exception);
            $this->writeStatus('error', $exception->getMessage() ?: 'No se pudo completar la restauración.', 0);

            return self::FAILURE;
        } finally {
            Artisan::call('up');
            File::delete($zipPath);
            File::deleteDirectory($extractDir);
        }
    }

    private function writeStatus(string $status, string $stage, int $progress, array $extra = []): void
    {
        $path = storage_path('app/backups/restore_status.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(array_merge([
            'status' => $status,
            'stage' => $stage,
            'progress' => $progress,
            'updated_at' => now()->toIso8601String(),
        ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function restoreSqlFile(string $sqlPath): void
    {
        $connection = config('database.connections.mysql');
        $database = (string) ($connection['database'] ?? '');
        $mysqlCli = $this->findMysqlClient();

        if ($mysqlCli !== null && PHP_OS_FAMILY !== 'Windows') {
            $credentialsPath = storage_path('app/backups/.mysql-restore-' . Str::random(10) . '.cnf');
            $password = str_replace(
                ['\\', '"', "\n", "\r"],
                ['\\\\', '\\"', '\\n', '\\r'],
                (string) ($connection['password'] ?? '')
            );
            File::put($credentialsPath, "[client]\npassword=\"{$password}\"\n");

            try {
                $this->dropAllTablesAndViews();
                $command = sprintf(
                    '%s --defaults-extra-file=%s --host=%s --port=%s --user=%s --default-character-set=utf8mb4 %s < %s',
                    escapeshellarg($mysqlCli),
                    escapeshellarg($credentialsPath),
                    escapeshellarg((string) ($connection['host'] ?? '127.0.0.1')),
                    escapeshellarg((string) ($connection['port'] ?? '3306')),
                    escapeshellarg((string) ($connection['username'] ?? 'root')),
                    escapeshellarg($database),
                    escapeshellarg($sqlPath)
                );
                $process = Process::fromShellCommandline($command, base_path());
                $process->setTimeout(null);
                $process->run();
                if ($process->isSuccessful()) {
                    DB::purge('mysql');
                    return;
                }
            } finally {
                File::delete($credentialsPath);
            }
        }

        $pdo = DB::connection('mysql')->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            $this->dropAllTablesAndViews();
            $handle = fopen($sqlPath, 'rb');
            if (! $handle) {
                throw new \RuntimeException('No se pudo abrir el archivo SQL.');
            }
            $buffer = '';
            $quote = null;
            $escaped = false;
            while (! feof($handle)) {
                $line = fgets($handle);
                if ($line === false) {
                    break;
                }
                $trimmed = ltrim($line);
                if ($quote === null && ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '/*'))) {
                    continue;
                }
                $len = strlen($line);
                for ($i = 0; $i < $len; $i++) {
                    $ch = $line[$i];
                    $buffer .= $ch;
                    if ($quote !== null) {
                        if ($escaped) {
                            $escaped = false;
                        } elseif ($ch === '\\') {
                            $escaped = true;
                        } elseif ($ch === $quote) {
                            $quote = null;
                        }
                    } elseif ($ch === "'" || $ch === '"' || $ch === '`') {
                        $quote = $ch;
                    } elseif ($ch === ';') {
                        $stmt = trim($buffer);
                        $buffer = '';
                        if ($stmt !== '' && $stmt !== ';') {
                            $pdo->exec($stmt);
                        }
                    }
                }
            }
            fclose($handle);
            $tail = trim($buffer);
            if ($tail !== '') {
                $pdo->exec($tail);
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            DB::purge('mysql');
        }
    }

    private function dropAllTablesAndViews(): void
    {
        $pdo = DB::connection('mysql')->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $objects = $pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM);
        foreach ($objects as $object) {
            if (($object[1] ?? '') === 'VIEW') {
                $pdo->exec('DROP VIEW IF EXISTS `' . str_replace('`', '``', (string) $object[0]) . '`');
            }
        }
        foreach ($objects as $object) {
            if (($object[1] ?? '') === 'BASE TABLE') {
                $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '``', (string) $object[0]) . '`');
            }
        }
    }

    private function findMysqlClient(): ?string
    {
        foreach (['mariadb', 'mysql'] as $bin) {
            $check = Process::fromShellCommandline("command -v {$bin}");
            $check->run();
            if ($check->isSuccessful() && trim($check->getOutput()) !== '') {
                return trim($check->getOutput());
            }
        }

        return null;
    }

    private function createPortableDump(string $path, string $database): void
    {
        $pdo = DB::connection('mysql')->getPdo();
        $handle = fopen($path, 'wb');
        if (! $handle) {
            throw new \RuntimeException('No se pudo crear el archivo de respaldo de emergencia.');
        }

        try {
            fwrite($handle, "-- Copia de seguridad DIZANY\n-- Base de datos: {$database}\n-- Fecha: " . now()->toIso8601String() . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = $pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM);
            foreach ($tables as $row) {
                $table = (string) $row[0];
                $type = (string) ($row[1] ?? 'BASE TABLE');
                if ($type === 'VIEW') {
                    continue;
                }
                $qTable = '`' . str_replace('`', '``', $table) . '`';
                $create = $pdo->query("SHOW CREATE TABLE {$qTable}")->fetch(\PDO::FETCH_ASSOC);
                $createSql = $create['Create Table'] ?? '';
                if ($createSql !== '') {
                    fwrite($handle, "DROP TABLE IF EXISTS {$qTable};\n{$createSql};\n\n");
                }
                $stmt = $pdo->query("SELECT * FROM {$qTable}");
                $batch = [];
                $columns = [];
                while ($record = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    if ($columns === []) {
                        $columns = array_keys($record);
                    }
                    $vals = array_map(static function ($v) use ($pdo) {
                        if ($v === null) {
                            return 'NULL';
                        }
                        return $pdo->quote((string) $v);
                    }, array_values($record));
                    $batch[] = '(' . implode(', ', $vals) . ')';
                    if (count($batch) >= 200) {
                        $cols = implode(', ', array_map(static fn ($c) => '`' . str_replace('`', '``', $c) . '`', $columns));
                        fwrite($handle, "INSERT INTO {$qTable} ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch !== []) {
                    $cols = implode(', ', array_map(static fn ($c) => '`' . str_replace('`', '``', $c) . '`', $columns));
                    fwrite($handle, "INSERT INTO {$qTable} ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                fwrite($handle, "\n");
            }
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    private function closeAllSessions(): void
    {
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }
        $sessionPath = storage_path('framework/sessions');
        if (File::isDirectory($sessionPath)) {
            foreach (File::files($sessionPath) as $file) {
                if ($file->getFilename() !== '.gitignore') {
                    File::delete($file->getPathname());
                }
            }
        }
    }
}

<?php declare(strict_types=1);

namespace Acme\ErpExport\Service\Exporter;

/**
 * Safe placeholder SFTP exporter:
 * - writes JSON export files to var/acme-erp-export/
 *
 * Production options:
 * 1) Add composer dependency: phpseclib/phpseclib and implement SFTP upload
 * 2) Use ext-ssh2 (system dependency) and implement ssh2_sftp
 * 3) Delegate to an integration service / iPaaS
 */
class SftpExporter implements ExporterInterface
{
    public function export(array $payload): void
    {
        $dir = dirname(__DIR__, 3) . '/var/acme-erp-export';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $dir . '/order-export-' . date('Ymd-His') . '-' . substr(md5((string)($payload['orderNumber'] ?? '')), 0, 8) . '.json';

        $body = $payload;
        unset($body['_config']); // do not write secrets

        file_put_contents($file, json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}

<?php declare(strict_types=1);

namespace Acme\ErpExport\Service\Exporter;

interface ExporterInterface
{
    /**
     * @param array<string,mixed> $payload
     */
    public function export(array $payload): void;
}

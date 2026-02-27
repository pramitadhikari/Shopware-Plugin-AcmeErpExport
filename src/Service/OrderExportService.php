<?php declare(strict_types=1);

namespace Acme\ErpExport\Service;

use Acme\ErpExport\Service\Exporter\ApiExporter;
use Acme\ErpExport\Service\Exporter\ExporterInterface;
use Acme\ErpExport\Service\Exporter\SftpExporter;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class OrderExportService
{
    public function __construct(
        private readonly EntityRepository $orderRepository,
        private readonly SystemConfigService $systemConfigService,
        private readonly OrderMapper $orderMapper,
        private readonly ApiExporter $apiExporter,
        private readonly SftpExporter $sftpExporter
    ) {}

    public function exportPendingOrders(): void
    {
        $context = Context::createDefaultContext();

        $mode = (string) ($this->systemConfigService->get('AcmeErpExport.config.mode') ?? 'api');
        $batchSize = (int) ($this->systemConfigService->get('AcmeErpExport.config.batchSize') ?? 25);
        $lookbackDays = (int) ($this->systemConfigService->get('AcmeErpExport.config.lookbackDays') ?? 14);

        $from = (new \DateTimeImmutable('now'))->sub(new \DateInterval('P' . max(1, $lookbackDays) . 'D'));

        $criteria = new Criteria();
        $criteria->setLimit(max(1, min(200, $batchSize)));

        $criteria->addFilter(new RangeFilter('orderDateTime', [
            RangeFilter::GTE => $from->format('Y-m-d H:i:s'),
        ]));

        // Fetch only non-exported orders (stored in order.customFields)
        $criteria->addFilter(new EqualsFilter('customFields.acmeErpExported', null));

        // Associations required by mapper
        $criteria->addAssociation('currency');
        $criteria->addAssociation('billingAddress.country');
        $criteria->addAssociation('orderCustomer');
        $criteria->addAssociation('lineItems');

        $orders = $this->orderRepository->search($criteria, $context)->getEntities();

        $exporter = $this->resolveExporter($mode);

        foreach ($orders as $order) {
            try {
                $payload = $this->orderMapper->map($order);

                // Attach config (exporters will strip secrets before sending/writing)
                $payload['_config'] = $this->getExporterConfig();

                $exporter->export($payload);

                $this->markExported($order->getId(), 'success', $context);
            } catch (\Throwable $e) {
                $this->markExported($order->getId(), 'failed: ' . substr($e->getMessage(), 0, 190), $context);
                continue;
            }
        }
    }

    private function resolveExporter(string $mode): ExporterInterface
    {
        return $mode === 'sftp' ? $this->sftpExporter : $this->apiExporter;
    }

    /**
     * @return array<string,mixed>
     */
    private function getExporterConfig(): array
    {
        return [
            'apiUrl' => (string) ($this->systemConfigService->get('AcmeErpExport.config.apiUrl') ?? ''),
            'apiToken' => (string) ($this->systemConfigService->get('AcmeErpExport.config.apiToken') ?? ''),
            'sftpHost' => (string) ($this->systemConfigService->get('AcmeErpExport.config.sftpHost') ?? ''),
            'sftpUser' => (string) ($this->systemConfigService->get('AcmeErpExport.config.sftpUser') ?? ''),
            'sftpPassword' => (string) ($this->systemConfigService->get('AcmeErpExport.config.sftpPassword') ?? ''),
            'sftpRemotePath' => (string) ($this->systemConfigService->get('AcmeErpExport.config.sftpRemotePath') ?? ''),
        ];
    }

    private function markExported(string $orderId, string $status, Context $context): void
    {
        $now = (new \DateTimeImmutable('now'))->format(DATE_ATOM);

        $this->orderRepository->update([[
            'id' => $orderId,
            'customFields' => [
                // Mark true only on success; keep false on failures for visibility
                'acmeErpExported' => ($status === 'success') ? true : false,
                'acmeErpExportedAt' => $now,
                'acmeErpExportStatus' => $status,
            ],
        ]], $context);
    }
}

<?php declare(strict_types=1);

namespace Acme\ErpExport\ScheduledTask;

use Acme\ErpExport\Service\OrderExportService;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;

class ExportOrdersTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private readonly OrderExportService $orderExportService
    ) {
        parent::__construct();
    }

    public static function getHandledMessages(): iterable
    {
        return [ExportOrdersTask::class];
    }

    public function run(): void
    {
        $this->orderExportService->exportPendingOrders();
    }
}

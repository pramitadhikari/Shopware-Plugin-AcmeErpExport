<?php declare(strict_types=1);

namespace Acme\ErpExport\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class ExportOrdersTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'acme.erp_export.export_orders';
    }

    public static function getDefaultInterval(): int
    {
        return 60 * 60; // hourly
    }
}

<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\console\controllers;

use craft\console\Controller;
use thekitchenagency\cookiemonster\CookieMonster;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * CLI Commands for TKA Cookie Monster.
 */
class ConsentController extends Controller
{
    public ?int $days = null;

    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if ($actionID === 'prune') {
            $options[] = 'days';
        }
        return $options;
    }

    /**
     * Prunes expired consent audit logs older than retention period.
     * Usage: php craft tka-cookie-monster/consent/prune --days=365
     */
    public function actionPrune(): int
    {
        $deleted = CookieMonster::getInstance()->consent->pruneExpiredLogs($this->days);
        $this->stdout("Pruned {$deleted} expired consent audit log record(s).\n", Console::FG_GREEN);
        return ExitCode::OK;
    }

    /**
     * Scans project templates for cookies, third-party scripts, and embeds.
     * Usage: php craft tka-cookie-monster/consent/scan
     */
    public function actionScan(): int
    {
        $scan = CookieMonster::getInstance()->scanner->runFullScan();
        $this->stdout("TKA Cookie Monster Scan completed at {$scan['scannedAt']}:\n", Console::FG_CYAN);
        $this->stdout('- Detected Known Services: ' . count($scan['detectedServices']) . "\n");
        foreach ($scan['detectedServices'] as $svc) {
            $status = $svc['isRegistered'] ? '[REGISTERED]' : '[UNREGISTERED]';
            $this->stdout("  * {$svc['handle']} ({$svc['category']}) {$status} in: " . implode(', ', $svc['foundIn']) . "\n");
        }
        $this->stdout('- External Scripts/Iframes in Templates: ' . count($scan['detectedTemplateScripts']) . "\n");
        return ExitCode::OK;
    }
}


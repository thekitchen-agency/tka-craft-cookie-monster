<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\records;

use craft\db\ActiveRecord;
use thekitchenagency\cookiemonster\migrations\Install;

/**
 * Consent Audit Log Record.
 *
 * @property int $id
 * @property string $consentId
 * @property int $siteId
 * @property int $policyVersion
 * @property string $complianceMode
 * @property string $action
 * @property array|string $categories
 * @property array|string|null $services
 * @property bool $gpcSignal
 * @property bool $dntSignal
 * @property string|null $ipHash
 * @property string|null $userAgentHash
 * @property string|null $countryCode
 */
class ConsentRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return Install::TABLE_CONSENTS;
    }
}


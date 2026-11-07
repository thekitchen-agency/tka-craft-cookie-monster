<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\migrations;

use Craft;
use craft\db\Migration;

/**
 * Install migration for TKA Cookie Monster.
 */
class Install extends Migration
{
    public const TABLE_CONSENTS = '{{%tkacookiemonster_consents}}';

    public function safeUp(): bool
    {
        if (!$this->db->tableExists(self::TABLE_CONSENTS)) {
            $this->createTable(self::TABLE_CONSENTS, [
                'id' => $this->primaryKey(),
                'consentId' => $this->string(64)->notNull(),
                'siteId' => $this->integer()->notNull(),
                'policyVersion' => $this->integer()->notNull()->defaultValue(1),
                'complianceMode' => $this->string(32)->notNull()->defaultValue('gdpr'),
                'action' => $this->string(32)->notNull()->defaultValue('custom'),
                'categories' => $this->json()->notNull(),
                'services' => $this->json(),
                'gpcSignal' => $this->boolean()->notNull()->defaultValue(false),
                'dntSignal' => $this->boolean()->notNull()->defaultValue(false),
                'ipHash' => $this->string(64),
                'userAgentHash' => $this->string(64),
                'countryCode' => $this->string(8),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
                'uid' => $this->uid(),
            ]);

            $this->createIndex(null, self::TABLE_CONSENTS, ['consentId'], false);
            $this->createIndex(null, self::TABLE_CONSENTS, ['siteId', 'dateCreated'], false);
            $this->createIndex(null, self::TABLE_CONSENTS, ['policyVersion'], false);
            $this->createIndex(null, self::TABLE_CONSENTS, ['action'], false);

            $this->addForeignKey(
                null,
                self::TABLE_CONSENTS,
                ['siteId'],
                '{{%sites}}',
                ['id'],
                'CASCADE',
                'CASCADE'
            );
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(self::TABLE_CONSENTS);
        return true;
    }
}


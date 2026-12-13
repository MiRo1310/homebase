<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213075904 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'ressource -> device_resource umbenennen (Daten bleiben erhalten), cpu_usage_percent nullable';
    }

    public function up(Schema $schema): void
    {
        // Von Hand geschrieben: make:migration würde DROP + CREATE erzeugen und alle Messwerte löschen
        $this->addSql('RENAME TABLE ressource TO device_resource');
        $this->addSql('ALTER TABLE device_resource RENAME INDEX uniq_939f454494a4c7d4 TO UNIQ_32A5AD3694A4C7D4');
        $this->addSql('ALTER TABLE device_resource CHANGE cpu_usage_percent cpu_usage_percent DOUBLE PRECISION DEFAULT NULL');

    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE device_resource CHANGE cpu_usage_percent cpu_usage_percent DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE device_resource RENAME INDEX UNIQ_32A5AD3694A4C7D4 TO UNIQ_939F454494A4C7D4');
        $this->addSql('RENAME TABLE device_resource TO ressource');

    }
}

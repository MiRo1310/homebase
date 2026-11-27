<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127182859 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ressource ADD os_name VARCHAR(50) NOT NULL, ADD os_version VARCHAR(50) DEFAULT NULL, ADD os_version_coden_name VARCHAR(50) DEFAULT NULL, DROP name, DROP version, DROP version_coden_name, CHANGE cpu_usage_percent cpu_usage_percent DOUBLE PRECISION NOT NULL, CHANGE cores cores DOUBLE PRECISION NOT NULL, CHANGE mem_total mem_total INT DEFAULT NULL, CHANGE mem_available mem_available INT DEFAULT NULL, CHANGE swap_total swap_total INT DEFAULT NULL, CHANGE swap_free swap_free INT DEFAULT NULL, CHANGE pretty_name os_pretty_name VARCHAR(100) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ressource ADD version VARCHAR(50) NOT NULL, ADD version_coden_name VARCHAR(50) NOT NULL, DROP os_version, DROP os_version_coden_name, CHANGE cpu_usage_percent cpu_usage_percent INT NOT NULL, CHANGE cores cores INT NOT NULL, CHANGE mem_total mem_total INT NOT NULL, CHANGE mem_available mem_available INT NOT NULL, CHANGE swap_total swap_total INT NOT NULL, CHANGE swap_free swap_free INT NOT NULL, CHANGE os_pretty_name pretty_name VARCHAR(100) NOT NULL, CHANGE os_name name VARCHAR(50) NOT NULL');
    }
}

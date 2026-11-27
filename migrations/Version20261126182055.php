<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261126182055 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE ressource (id INT AUTO_INCREMENT NOT NULL, pretty_name VARCHAR(100) NOT NULL, name VARCHAR(50) NOT NULL, version VARCHAR(50) NOT NULL, version_coden_name VARCHAR(50) NOT NULL, cpu_usage_percent INT NOT NULL, cores INT NOT NULL, mem_total INT NOT NULL, mem_available INT NOT NULL, swap_total INT NOT NULL, swap_free INT NOT NULL, one_blocks INT NOT NULL, disk_used INT NOT NULL, disk_available INT NOT NULL, disk_capacity VARCHAR(10) NOT NULL, mounted_on VARCHAR(100) NOT NULL, filesystem VARCHAR(255) NOT NULL, uptime_seconds INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, device_id INT NOT NULL, UNIQUE INDEX UNIQ_939F454494A4C7D4 (device_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE ressource ADD CONSTRAINT FK_939F454494A4C7D4 FOREIGN KEY (device_id) REFERENCES device (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ressource DROP FOREIGN KEY FK_939F454494A4C7D4');
        $this->addSql('DROP TABLE ressource');
    }
}

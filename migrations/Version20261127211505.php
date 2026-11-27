<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127211505 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ressource CHANGE mem_total mem_total BIGINT DEFAULT NULL, CHANGE mem_available mem_available BIGINT DEFAULT NULL, CHANGE swap_total swap_total BIGINT DEFAULT NULL, CHANGE swap_free swap_free BIGINT DEFAULT NULL, CHANGE one_blocks one_blocks BIGINT NOT NULL, CHANGE disk_used disk_used BIGINT NOT NULL, CHANGE disk_available disk_available BIGINT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ressource CHANGE mem_total mem_total INT DEFAULT NULL, CHANGE mem_available mem_available INT DEFAULT NULL, CHANGE swap_total swap_total INT DEFAULT NULL, CHANGE swap_free swap_free INT DEFAULT NULL, CHANGE one_blocks one_blocks INT NOT NULL, CHANGE disk_used disk_used INT NOT NULL, CHANGE disk_available disk_available INT NOT NULL');
    }
}

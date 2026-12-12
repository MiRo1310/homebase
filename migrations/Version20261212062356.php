<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212062356 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE release_info (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, latest_version VARCHAR(20) DEFAULT NULL, published_at DATETIME DEFAULT NULL, checked_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_867E81405E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE scheduled_jobs (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, success TINYINT NOT NULL, last_run_at DATETIME NOT NULL, message LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_67522AEC5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE release_info');
        $this->addSql('DROP TABLE scheduled_jobs');
    }
}

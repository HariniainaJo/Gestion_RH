<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212144500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE notification (id_notification INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, message LONGTEXT NOT NULL, lu TINYINT DEFAULT 0 NOT NULL, date_creation DATETIME NOT NULL, id_user INT NOT NULL, INDEX IDX_BF5476CA6B3CA4B (id_user), PRIMARY KEY (id_notification)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE parametre_rh (id_parametre INT AUTO_INCREMENT NOT NULL, conge_par_mois NUMERIC(3, 1) DEFAULT \'2.5\' NOT NULL, PRIMARY KEY (id_parametre)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA6B3CA4B FOREIGN KEY (id_user) REFERENCES utilisateur (id_user)');
        $this->addSql('ALTER TABLE kpi CHANGE valeur_min valeur_min NUMERIC(5, 2) DEFAULT 0 NOT NULL, CHANGE valeur_max valeur_max NUMERIC(5, 2) DEFAULT 100 NOT NULL');
        $this->addSql('ALTER TABLE paye CHANGE total_prime total_prime NUMERIC(10, 2) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CA6B3CA4B');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE parametre_rh');
        $this->addSql('ALTER TABLE kpi CHANGE valeur_min valeur_min NUMERIC(5, 2) DEFAULT \'0.00\' NOT NULL, CHANGE valeur_max valeur_max NUMERIC(5, 2) DEFAULT \'100.00\' NOT NULL');
        $this->addSql('ALTER TABLE paye CHANGE total_prime total_prime NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL');
    }
}

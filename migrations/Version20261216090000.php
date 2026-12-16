<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le role RH (memes droits que ADMIN, sauf la gestion du role RH lui-meme)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO role (nom_role) SELECT 'RH' WHERE NOT EXISTS (SELECT 1 FROM role WHERE nom_role = 'RH')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM role WHERE nom_role = 'RH'");
    }
}

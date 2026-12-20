<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220015623 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appel_table ADD prioritaire BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE cagnotte ADD iban VARCHAR(60) DEFAULT NULL');
        $this->addSql('ALTER TABLE cagnotte ADD afficher_cerfa BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE cagnotte ADD message_bandeau VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE cagnotte ADD seuil_notification_gros_don DOUBLE PRECISION DEFAULT 1000 NOT NULL');
        $this->addSql('ALTER TABLE don ADD message TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE don ADD message_valide BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appel_table DROP prioritaire');
        $this->addSql('ALTER TABLE cagnotte DROP iban');
        $this->addSql('ALTER TABLE cagnotte DROP afficher_cerfa');
        $this->addSql('ALTER TABLE cagnotte DROP message_bandeau');
        $this->addSql('ALTER TABLE cagnotte DROP seuil_notification_gros_don');
        $this->addSql('ALTER TABLE don DROP message');
        $this->addSql('ALTER TABLE don DROP message_valide');
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SettingsRepository
{
    public const EDITABLE = ['site_title', 'owner_name', 'eyebrow', 'headline', 'intro', 'about', 'email', 'github', 'linkedin', 'website', 'location'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, string> $values */
    public function save(array $values): void
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $statement = $this->pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            foreach (self::EDITABLE as $key) {
                if (array_key_exists($key, $values)) {
                    $statement->execute(['key' => $key, 'value' => $values[$key]]);
                }
            }
            if (array_key_exists('profile_image', $values)) {
                $statement->execute(['key' => 'profile_image', 'value' => $values['profile_image']]);
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}

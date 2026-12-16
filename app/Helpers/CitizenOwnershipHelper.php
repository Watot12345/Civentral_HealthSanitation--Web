<?php
// app/Helpers/CitizenOwnershipHelper.php

class CitizenOwnershipHelper
{
    public static function extractCitizenUserId(?array $record): ?int
    {
        if (!is_array($record) || !isset($record['citizen_user_id'])) {
            return null;
        }
        $raw = $record['citizen_user_id'];
        if ($raw === '' || $raw === null || !is_numeric($raw)) {
            return null;
        }
        $id = (int)$raw;
        return $id > 0 ? $id : null;
    }

    public static function isVerifiedCitizenRecord(?array $record): bool
    {
        return self::extractCitizenUserId($record) !== null;
    }

    public static function propagateCitizenUserId(
        array $dbData,
        ?array $parentRecord = null,
        bool $isUpdate = false
    ): array {
        if ($isUpdate) {
            unset($dbData['citizen_user_id']);
            return $dbData;
        }

        $existing = self::extractCitizenUserId($dbData);
        if ($existing !== null) {
            $dbData['citizen_user_id'] = $existing;
            return $dbData;
        }

        unset($dbData['citizen_user_id']);
        $inherited = self::extractCitizenUserId($parentRecord);
        if ($inherited !== null) {
            $dbData['citizen_user_id'] = $inherited;
        }

        return $dbData;
    }

    public static function attachVerifiedCitizenFlags(
        array $payload,
        array $sourceRecord,
        ?array $fallbackRecord = null
    ): array {
        $citizenUserId = self::extractCitizenUserId($sourceRecord)
            ?? self::extractCitizenUserId($fallbackRecord);
        $payload['citizen_user_id'] = $citizenUserId;
        $payload['is_verified_citizen'] = $citizenUserId !== null;
        return $payload;
    }
}

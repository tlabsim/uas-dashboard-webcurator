<?php

namespace UasDashboard\WebCurator\Services;

final class AssociationTemplate
{
    public static function unit(array $entity): ?string
    {
        $cached = $entity['cachedData'] ?? $entity['cached_data'] ?? [];
        $type = strtolower(trim((string) ($cached['entity_type'] ?? $entity['entity_type'] ?? '')));
        $category = strtolower(trim((string) ($cached['entity_category'] ?? $entity['entity_category'] ?? '')));
        $studio = collect(config('web_curator.website_templates'))->firstWhere('key', 'club-studio');

        // Older profiles may only have the type name.
        $matches = $category !== ''
            ? $category === $studio['entity_category']
            : in_array($type, $studio['entity_types'], true);

        if (!$matches) {
            return null;
        }

        return in_array($type, ['student club', 'club'], true) ? 'club' : 'association';
    }
}

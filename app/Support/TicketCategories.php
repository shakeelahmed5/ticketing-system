<?php

namespace App\Support;

class TicketCategories
{
    /**
     * Get all available categories
     */
    public static function all(): array
    {
        return [
            'billing' => 'Billing',
            'technical' => 'Technical',
            'account' => 'Account',
            'sales' => 'Sales',
            'other' => 'Other',
        ];
    }

    /**
     * Get category label
     */
    public static function getLabel(string $category): string
    {
        return self::all()[$category] ?? 'Unknown';
    }

    /**
     * Check if category is valid
     */
    public static function isValid(string $category): bool
    {
        return array_key_exists($category, self::all());
    }

    /**
     * Get categories as array for forms
     */
    public static function forSelect(): array
    {
        return array_merge(['' => 'Select Category'], self::all());
    }
}

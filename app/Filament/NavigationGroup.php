<?php

namespace App\Filament;

use Filament\Support\Contracts\HasLabel;

/**
 * Sidebar sections, in display order. Grouping resources here (rather than in Filament's
 * per-panel config) keeps a resource's group next to the rest of its definition.
 *
 * Deliberately does not implement HasIcon: every resource already sets its own
 * $navigationIcon, and Filament refuses to render a group icon alongside item icons.
 */
enum NavigationGroup implements HasLabel
{
    case Catalog;
    case Sales;
    case Customers;
    case Content;
    case Team;
    case Settings;

    public function getLabel(): string
    {
        return match ($this) {
            self::Catalog => 'Catalog',
            self::Sales => 'Sales',
            self::Customers => 'Customers',
            self::Content => 'Content',
            self::Team => 'Team',
            self::Settings => 'Settings',
        };
    }
}

<?php

namespace App\Filament;

use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Section;

/**
 * The "Kiswahili" part of a content form. Fields are named `translations.sw.<column>` and
 * saved into the record's translations JSON; a blank field falls back to the English text.
 */
class KiswahiliSection
{
    /**
     * @param  array<int, Field>  $fields
     */
    public static function make(array $fields): Section
    {
        return Section::make('Kiswahili')
            ->description('Shown to shoppers browsing in Kiswahili. Leave a field blank to show the English text instead.')
            ->collapsible()
            ->components($fields);
    }
}

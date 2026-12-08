<?php

namespace App\Support;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;

/**
 * One place that decides how every Filament form is laid out.
 *
 * - The whole admin is capped at {@see self::MAX_WIDTH}, so forms never stretch across very wide monitors.
 * - Any section that does not choose its own number of columns gets
 *   1 column on phones and small laptops, 2 columns from the "lg" breakpoint (1024 px).
 * - Naturally wide components (rich text, markdown, repeaters, builders, key/value lists)
 *   always span the full width of the section.
 * A form can still override any of this by setting ->columns() or ->columnSpan() itself.
 */
class FormLayout
{
    /** Widest the page content may be. Use Width::Full to remove the cap. */
    public const Width MAX_WIDTH = Width::SixExtraLarge;

    public const array SECTION_COLUMNS = ['default' => 1, 'lg' => 2];

    public static function register(): void
    {
        Section::configureUsing(fn (Section $section) => $section->columns(self::SECTION_COLUMNS));

        foreach ([RichEditor::class, MarkdownEditor::class, Repeater::class, Builder::class, KeyValue::class] as $component) {
            $component::configureUsing(fn ($field) => $field->columnSpanFull());
        }
    }
}

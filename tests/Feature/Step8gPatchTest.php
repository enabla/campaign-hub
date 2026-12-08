<?php

use App\Support\FormLayout;
use Filament\Facades\Filament;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Section;

it('8g: the admin is capped to one maximum width', function () {
    expect(Filament::getDefaultPanel()->getMaxContentWidth())->toBe(FormLayout::MAX_WIDTH);
});

it('8g: wide components span the full width and sections default to responsive columns', function () {
    expect(RichEditor::make('body')->getColumnSpan('default'))->toBe('full')
        ->and(Repeater::make('rows')->getColumnSpan('default'))->toBe('full');

    expect(Section::make('Plain')->getColumns())->toMatchArray(['lg' => 2])
        ->and(Section::make('Own choice')->columns(3)->getColumns())->not->toMatchArray(['lg' => 2]);
});

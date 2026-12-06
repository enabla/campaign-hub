<?php

namespace App\Filament\Resources\SpeechBriefResource\Pages;

use App\Filament\Resources\SpeechBriefResource;
use App\Models\SpeechBrief;
use App\Services\AI\SwahiliTranslatorService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewSpeechBrief extends ViewRecord
{
    protected static string $resource = SpeechBriefResource::class;

    public string $activeSpeechLocale = 'en';

    public bool $speechExpanded = true;

    public function toggleSpeechSection(): void
    {
        $this->speechExpanded = ! $this->speechExpanded;
    }

    // ... keep your mount() and getHeaderActions() methods here ...
    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var SpeechBrief $brief */
        $brief = $this->getRecord();

        if ($brief->language === 'sw' && filled($brief->generated_speech_sw)) {
            $this->activeSpeechLocale = 'sw';
        }
    }

    protected function getHeaderActions(): array
    {
        /** @var SpeechBrief $record */
        $record = $this->getRecord();
        $isSwahili = $this->activeSpeechLocale === 'sw';
        $activeText = $record->getSpeechForLocale($this->activeSpeechLocale);

        return [
            Action::make('toggleLanguageView')
                ->label($isSwahili ? 'Show English Version' : 'Show Kiswahili Version')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color($isSwahili ? 'info' : 'gray')
                ->visible(fn (): bool => filled($record->generated_speech_sw) || filled($record->generated_speech))
                ->action(function () use ($record, $isSwahili): void {
                    $targetLocale = $isSwahili ? 'en' : 'sw';

                    if ($targetLocale === 'sw' && blank($record->generated_speech_sw)) {
                        Notification::make()
                            ->title('No Kiswahili version saved yet')
                            ->body('Click "Translate to Kiswahili" first to generate and save the Kiswahili version.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->activeSpeechLocale = $targetLocale;
                }),

            Action::make('translateToSwahili')
                ->label(filled($record->generated_speech_sw) ? 'Re-translate to Kiswahili' : 'Translate to Kiswahili')
                ->icon(Heroicon::OutlinedLanguage)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Generate Kiswahili Version')
                ->modalDescription('This saves a Kiswahili Sanifu version in the Kiswahili tab while keeping your original English speech intact.')
                ->action(function (SwahiliTranslatorService $translator): void {
                    /** @var SpeechBrief $brief */
                    $brief = $this->getRecord();

                    $sourceText = trim((string) $brief->generated_speech);
                    if ($sourceText === '') {
                        Notification::make()
                            ->title('No English speech text to translate')
                            ->warning()
                            ->send();

                        return;
                    }

                    $location = collect([
                        $brief->village?->name,
                        $brief->ward?->name,
                    ])->filter()->implode(', ');

                    $context = $location !== ''
                        ? "Kenyan campaign rally speech for {$location}"
                        : 'Kenyan campaign rally speech';

                    try {
                        $translated = $translator->translate($sourceText, $context);
                    } catch (\Throwable $e) {
                        report($e);
                        Notification::make()
                            ->title('The translation service is not available right now')
                            ->body('Please try again in a moment.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $brief->update([
                        'generated_speech_sw' => $translated,
                    ]);

                    $this->activeSpeechLocale = 'sw';

                    $this->refreshFormData([
                        'generated_speech',
                        'generated_speech_sw',
                    ]);

                    Notification::make()
                        ->title('Kiswahili version saved')
                        ->success()
                        ->send();
                }),

            Action::make('copySpeech')
                ->label($isSwahili ? 'Copy Kiswahili Speech' : 'Copy English Speech')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->color('success')
                ->alpineClickHandler(
                    'window.navigator.clipboard?.writeText(' . json_encode($activeText) . ');'
                    . ' $tooltip("Speech copied to clipboard", { timeout: 2000 });'
                ),

            EditAction::make()
                ->label('Edit Both Versions'),
        ];
    }
}
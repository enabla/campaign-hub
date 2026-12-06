<?php

use App\Services\AI\LlmClient;

it('K2: sanitizeText removes phone formats, ID numbers and emails', function (string $input) {
    $clean = LlmClient::sanitizeText("Contact {$input} today");

    expect($clean)->not->toContain($input)
        ->and($clean)->toContain('[REDACTED_');
})->with([
    '+254-712-345-678',
    '0712.345.678',
    '712345678',
    '12345678',
    'jane.doe@example.com',
]);

it('K2: sanitizeText keeps ordinary numbers', function () {
    expect(LlmClient::sanitizeText('We need 30 boreholes by 2027 costing KES 5,000'))
        ->toBe('We need 30 boreholes by 2027 costing KES 5,000');
});

it('Q1: tally form downloads require sign-in', function () {
    $this->get('/tally-forms/1')->assertRedirect();
});

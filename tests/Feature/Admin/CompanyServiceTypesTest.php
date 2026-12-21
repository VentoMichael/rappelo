<?php

use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\RelationManagers\AvailabilityRulesRelationManager;
use App\Filament\Resources\Companies\RelationManagers\ServiceTypesRelationManager;
use App\Models\Company;
use App\Models\ServiceType;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

test('an admin adds an intervention type that clients may flag as urgent', function () {
    Livewire::test(ServiceTypesRelationManager::class, ['ownerRecord' => $this->company, 'pageClass' => EditCompany::class])
        ->callAction(TestAction::make('create')->table(), data: [
            'label' => 'Porte claquée',
            'duration_minutes' => 30,
            'is_urgent_allowed' => true,
            'active' => true,
            'triage_questions' => ['Êtes-vous à l\'extérieur ?'],
        ])
        ->assertHasNoFormErrors();

    $serviceType = ServiceType::query()->where('company_id', $this->company->id)->sole();
    expect($serviceType->label)->toBe('Porte claquée')
        ->and($serviceType->is_urgent_allowed)->toBeTrue()
        ->and($serviceType->triage_questions)->toBe(['Êtes-vous à l\'extérieur ?']);
});

test('an admin stops clients from flagging an intervention type as urgent', function () {
    $serviceType = ServiceType::factory()->for($this->company)->create(['is_urgent_allowed' => true]);

    Livewire::test(ServiceTypesRelationManager::class, ['ownerRecord' => $this->company, 'pageClass' => EditCompany::class])
        ->callAction(TestAction::make('edit')->table($serviceType), data: ['is_urgent_allowed' => false])
        ->assertHasNoFormErrors();

    expect($serviceType->refresh()->is_urgent_allowed)->toBeFalse();
});

test('opening hours must end after they start', function () {
    Livewire::test(AvailabilityRulesRelationManager::class, ['ownerRecord' => $this->company, 'pageClass' => EditCompany::class])
        ->callAction(TestAction::make('create')->table(), data: ['weekday' => 1, 'start_time' => '17:00', 'end_time' => '08:00'])
        ->assertHasFormErrors(['end_time']);

    expect($this->company->availabilityRules()->count())->toBe(0);
});

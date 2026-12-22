<?php

namespace App\Support;

/**
 * Ready-made service types and triage questions per trade, so a new artisan
 * starts with a useful form instead of an empty one.
 */
class TradeTemplates
{
    /**
     * Artisans whose trade is not in the list: they have nothing in common.
     */
    public const OTHER = 'autre';

    /**
     * @var array<string, array{label: string, service_types: list<array{label: string, duration_minutes: int, is_urgent_allowed: bool, triage_questions: list<string>|null}>}>
     */
    public const TRADES = [
        'plombier' => [
            'label' => 'Plombier, chauffagiste',
            'service_types' => [
                ['label' => 'Fuite d\'eau', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'triage_questions' => ['L\'eau coule-t-elle encore ?', 'Avez-vous pu fermer le robinet principal ?']],
                ['label' => 'Débouchage', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'triage_questions' => ['L\'eau remonte-t-elle ailleurs (douche, WC) ?']],
                ['label' => 'Chaudière, chauffe-eau', 'duration_minutes' => 90, 'is_urgent_allowed' => true, 'triage_questions' => ['Avez-vous encore du chauffage ?', 'Avez-vous encore de l\'eau chaude ?', 'L\'appareil affiche-t-il un code d\'erreur ?']],
                ['label' => 'Installation, rénovation', 'duration_minutes' => 60, 'is_urgent_allowed' => false, 'triage_questions' => null],
            ],
        ],
        'electricien' => [
            'label' => 'Électricien',
            'service_types' => [
                ['label' => 'Panne de courant', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'triage_questions' => ['Tout le logement est-il sans courant ?', 'Le disjoncteur différentiel saute-t-il dès que vous le remettez ?', 'Sentez-vous une odeur de brûlé ?']],
                ['label' => 'Prise, interrupteur, éclairage', 'duration_minutes' => 60, 'is_urgent_allowed' => false, 'triage_questions' => null],
                ['label' => 'Mise en conformité, contrôle', 'duration_minutes' => 120, 'is_urgent_allowed' => false, 'triage_questions' => ['Vendez-vous ou louez-vous le logement ?']],
                ['label' => 'Borne de recharge', 'duration_minutes' => 60, 'is_urgent_allowed' => false, 'triage_questions' => null],
            ],
        ],
        'serrurier' => [
            'label' => 'Serrurier',
            'service_types' => [
                ['label' => 'Porte claquée, clé perdue', 'duration_minutes' => 45, 'is_urgent_allowed' => true, 'triage_questions' => ['Êtes-vous bloqué dehors en ce moment ?', 'La porte est-elle fermée à clé ou seulement claquée ?']],
                ['label' => 'Après cambriolage', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'triage_questions' => ['La police est-elle déjà passée ?', 'La porte peut-elle encore être fermée ?']],
                ['label' => 'Changement de serrure, cylindre', 'duration_minutes' => 60, 'is_urgent_allowed' => false, 'triage_questions' => null],
            ],
        ],
        'couvreur' => [
            'label' => 'Couvreur',
            'service_types' => [
                ['label' => 'Fuite de toiture', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'triage_questions' => ['L\'eau entre-t-elle dans une pièce habitée ?', 'Est-ce arrivé après une tempête ?']],
                ['label' => 'Tuiles, ardoises déplacées', 'duration_minutes' => 60, 'is_urgent_allowed' => true, 'triage_questions' => ['Y a-t-il un risque de chute sur la voie publique ?']],
                ['label' => 'Gouttières', 'duration_minutes' => 60, 'is_urgent_allowed' => false, 'triage_questions' => null],
                ['label' => 'Devis rénovation de toiture', 'duration_minutes' => 60, 'is_urgent_allowed' => false, 'triage_questions' => null],
            ],
        ],
        self::OTHER => [
            'label' => 'Autre métier',
            'service_types' => [],
        ],
    ];

    /**
     * Trade names in the current language, keyed by trade.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_map(fn (array $trade): string => Locales::text($trade['label']), self::TRADES);
    }

    /**
     * The trade's ready-made service types, written in the current language.
     *
     * @return list<array{label: string, duration_minutes: int, is_urgent_allowed: bool, triage_questions: list<string>|null}>
     */
    public static function serviceTypes(string $trade): array
    {
        return array_values(array_map(fn (array $serviceType): array => [
            ...$serviceType,
            'label' => Locales::text($serviceType['label']),
            'triage_questions' => $serviceType['triage_questions'] === null
                ? null
                : array_map(fn (string $question): string => Locales::text($question), $serviceType['triage_questions']),
        ], self::TRADES[$trade]['service_types'] ?? []));
    }
}

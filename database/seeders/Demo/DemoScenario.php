<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\SideLabels;
use App\Features\Judging\Enums\JudgeMethod;
use App\Shared\Authorization\Role;

final class DemoScenario
{
    public const string EDITION_NAME = 'Vivo Marista 2026 (Demo)';

    public const int TODAY_DAY = 3;

    public const int LAST_DAY = 5;

    public const int RELEASE_DELAY_MINUTES = 120;

    public const string PRIVACY_NOTICE = 'Demo placeholder, not the SSG privacy notice. This local SEMS demo holds fictional accounts and results only. SSG and the data protection officer must replace this text with the approved notice before any real use.';

    public const string CATEGORY_DEDUCTION_EVENT = 'Departmental Parade';

    public const int CATEGORY_DEDUCTION_TENTHS = 500;

    public const string WOW_TITLE = 'WOW: 16 to 20 hearts';

    public const int WOW_TENTHS = 5000;

    /**
     * Awards SSG sets up for the demo, with no winner: event (null for the whole edition), title, first-place points in tenths, the points of the next places, and the Best in segments with their weights in hundredths.
     */
    public const array AWARDS = [
        ['Debate', 'Best Debater', 750, [], []],
        ['Debate', 'Best Speaker', 0, [], []],
        [null, 'Best Float', 10000, [8750, 7500, 6250, 5000], []],
        ['Hiyas ng NDDU: Binibini', 'Best Advocacy (Binibini)', 2500, [2250, 2000, 1750], ['Advocacy Campaign Video' => 2000, 'Closed-Door Interview' => 2000, 'Advocacy Campaign Speech' => 6000]],
        ['Hiyas ng NDDU: Ginoo', 'Best Advocacy (Ginoo)', 2500, [2250, 2000, 1750], ['Advocacy Campaign Video' => 2000, 'Closed-Door Interview' => 2000, 'Advocacy Campaign Speech' => 6000]],
    ];

    public const array TIERS = [
        'academic_major' => [10000, 8750, 7500, 6250, 5000],
        'academic_minor' => [5000, 4250, 3500, 2750, 2000],
        'socio_cultural' => [10000, 8750, 7500, 6250, 5000],
        'sports_major' => [10000, 9000, 8000, 7500, 7000],
        'sports_minor' => [5000, 4000, 3000, 2500, 2000],
        'hiyas' => [25000, 23500, 21750, 19750, 17750],
    ];

    public const array CRITERIA = [
        'talent' => [
            ['name' => 'Stage Presence', 'weightHundredths' => 3000],
            ['name' => 'Timing and Execution', 'weightHundredths' => 3000],
            ['name' => 'Uniqueness and Creativity', 'weightHundredths' => 3000],
            ['name' => 'Audience Impact', 'weightHundredths' => 1000],
        ],
        'production' => [
            ['name' => 'Poise, Bearing and Stage Presence', 'weightHundredths' => 4000],
            ['name' => 'Mastery and Gracefulness', 'weightHundredths' => 3000],
            ['name' => 'Resourcefulness', 'weightHundredths' => 2000],
            ['name' => 'Overall Impact', 'weightHundredths' => 1000],
        ],
        'speech' => [
            ['name' => 'Content, Substance and Relevance', 'weightHundredths' => 4000],
            ['name' => 'Mastery of Language', 'weightHundredths' => 3000],
            ['name' => 'Confidence and Assertiveness', 'weightHundredths' => 2000],
            ['name' => 'Personality and Emotional Control', 'weightHundredths' => 1000],
        ],
        'hiyas' => [
            ['name' => 'Content, Substance and Relevance', 'weightHundredths' => 3000],
            ['name' => 'Poise, Bearing and Stage Presence', 'weightHundredths' => 3000],
            ['name' => 'Mastery of Language', 'weightHundredths' => 2000],
            ['name' => 'Overall Impact', 'weightHundredths' => 2000],
        ],
    ];

    /**
     * The ten segments of a pageant with the flattened 2026 COA weights in hundredths. Sessions are ASSUMED for the demo.
     */
    public const array SEGMENTS = [
        ['label' => 'Hiyas on the Go', 'weight' => 120, 'judges' => 3, 'criteria' => 'hiyas', 'open' => true, 'session' => [1, '10:00', '12:00', 'Open Field']],
        ['label' => 'Closed-Door Interview', 'weight' => 420, 'judges' => 3, 'criteria' => 'hiyas', 'open' => false, 'session' => [1, '13:00', '16:00', 'Conference Room C']],
        ['label' => 'Advocacy Campaign Video', 'weight' => 240, 'judges' => 3, 'criteria' => 'speech', 'open' => true, 'session' => [2, '09:00', '11:00', 'AVR 1']],
        ['label' => 'Talent', 'weight' => 420, 'judges' => 3, 'criteria' => 'talent', 'open' => true, 'session' => [2, '13:00', '16:00', 'Auditorium']],
        ['label' => 'Advocacy Campaign Speech', 'weight' => 600, 'judges' => 5, 'criteria' => 'speech', 'open' => true, 'session' => [4, '15:30', '16:30', 'Covered Area 1']],
        ['label' => 'Production Number', 'weight' => 400, 'judges' => 5, 'criteria' => 'production', 'open' => true, 'session' => [4, '18:00', '18:45', 'Covered Area 1']],
        ['label' => 'Sports Attire', 'weight' => 400, 'judges' => 5, 'criteria' => 'production', 'open' => true, 'session' => [4, '17:15', '18:00', 'Covered Area 1']],
        ['label' => 'Festival Attire', 'weight' => 600, 'judges' => 5, 'criteria' => 'production', 'open' => true, 'session' => [4, '16:30', '17:15', 'Covered Area 1']],
        ['label' => 'Evening Gown and Formal Wear', 'weight' => 800, 'judges' => 5, 'criteria' => 'hiyas', 'open' => true, 'session' => [4, '18:45', '19:30', 'Covered Area 1']],
        ['label' => 'Final Q and A', 'weight' => 6000, 'judges' => 5, 'criteria' => 'hiyas', 'open' => true, 'session' => [4, '19:30', '20:30', 'Covered Area 1']],
    ];

    public const array STAFF = [
        ['role' => Role::Admin, 'username' => 'demo.jpg', 'name' => 'Demo JPG Admin'],
        ['role' => Role::Organizer, 'username' => 'demo.ssg1', 'name' => 'Demo SSG Officer One'],
        ['role' => Role::Organizer, 'username' => 'demo.ssg2', 'name' => 'Demo SSG Officer Señorita Malinawon-Dalisay'],
        ['role' => Role::Tabulator, 'username' => 'demo.coa1', 'name' => 'Demo COA Member One'],
        ['role' => Role::Tabulator, 'username' => 'demo.coa2', 'name' => 'Demo COA Member Two'],
        ['role' => Role::Tabulator, 'username' => 'demo.coa3', 'name' => 'Demo COA Member Ñora Pagdanganan-Liwanag'],
        ['role' => Role::Publication, 'username' => 'demo.tvp1', 'name' => 'Demo TVP Staff One'],
        ['role' => Role::Publication, 'username' => 'demo.tvp2', 'name' => 'Demo TVP Staff Two'],
    ];

    public const array VOLUNTEERS = [
        ['username' => 'demo.vol1', 'name' => 'Demo Volunteer One'],
        ['username' => 'demo.vol2', 'name' => 'Demo Volunteer Two'],
        ['username' => 'demo.vol3', 'name' => 'Demo Volunteer Three'],
        ['username' => 'demo.vol4', 'name' => 'Demo Volunteer Four'],
        ['username' => 'demo.vol5', 'name' => 'Demo Volunteer Five'],
        ['username' => 'demo.vol6', 'name' => 'Demo Volunteer Peñafrancia Maliksi-Kalinawan de los Reyes Ibañez'],
        ['username' => 'demo.vol7', 'name' => 'Demo Volunteer Seven'],
        ['username' => 'demo.vol8', 'name' => 'Demo Volunteer Eight'],
        ['username' => 'demo.vol9', 'name' => 'Demo Volunteer Niño Sampaguita-Dagohoy'],
        ['username' => 'demo.vol10', 'name' => 'Demo Volunteer Ten'],
    ];

    public const array EVENTS = [
        ['name' => 'Tekken 8', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::TieDecided,
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'SHS' => 2, 'CHS' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Group Stage', 'session' => [0, '08:00', '12:00', 'Fitness Center'], 'cumulative' => true, 'matches' => [['BC', 3, 'CEAS', 1], ['CHS', 2, 'CEAT', 3], ['CEAS', 0, 'CHS', 3], ['SHS', 1, 'BC', 3], ['CHS', 1, 'SHS', 3], ['CEAT', 3, 'CEAS', 2], ['SHS', 3, 'CEAT', 0], ['BC', 3, 'CHS', 1], ['CEAT', 1, 'BC', 3], ['CEAS', 2, 'SHS', 3]]],
                ['name' => 'Top 4', 'session' => [0, '13:00', '15:00', 'Fitness Center'], 'matches' => [['BC', 3, 'CHS', 0], ['SHS', 1, 'CEAT', 3]]],
                ['name' => 'Grand Final', 'session' => [0, '15:30', '17:00', 'Fitness Center'], 'matches' => [['BC', 3, 'CEAT', 1]], 'note' => 'Scorer margin note kept as typed: =SUM(1,2) <b>GG</b>'],
            ]],
        ['name' => 'Stumble Guys', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::ForfeitConfirmed,
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'BC' => 3, 'CEAT' => 4],
            'forfeit' => 'CHS',
            'rounds' => [
                ['name' => 'Heat 1', 'session' => [0, '08:00', '10:00', 'Fitness Center'], 'scores' => ['SHS' => 10, 'CEAS' => 8, 'BC' => 6, 'CEAT' => 4], 'note' => 'CHS forfeited every heat.'],
                ['name' => 'Heat 2', 'session' => [0, '10:30', '12:30', 'Fitness Center'], 'scores' => ['CEAS' => 10, 'BC' => 8, 'SHS' => 6, 'CEAT' => 4]],
                ['name' => 'Final Heat', 'session' => [0, '14:00', '17:00', 'Fitness Center'], 'scores' => ['CEAS' => 10, 'SHS' => 8, 'BC' => 6, 'CEAT' => 4]],
            ]],
        ['name' => 'Alotanay', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::ReleasedLocked,
            'ranks' => ['CHS' => 1, 'CEAS' => 2, 'BC' => 3, 'SHS' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Elimination Heats', 'session' => [0, '16:00', '17:00', 'Open Field'], 'scores' => ['CHS' => 20, 'BC' => 18, 'CEAS' => 15, 'SHS' => 14, 'CEAT' => 12]],
                ['name' => 'Final', 'session' => [0, '17:15', '18:00', 'Open Field'], 'scores' => ['CHS' => 23, 'CEAS' => 21, 'BC' => 19, 'SHS' => 17, 'CEAT' => 15]],
            ]],
        ['name' => 'Eucharistic Celebration', 'category' => 'academic', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '08:00', null, 'Covered Area 1', null]]],
        ['name' => 'Evangelical Service', 'category' => 'academic', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '07:00', '09:30', 'Auditorium', null]]],
        ['name' => 'Islamic Service', 'category' => 'academic', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '07:00', '09:30', 'AVR 1', null]]],
        ['name' => 'Opening Ceremony', 'category' => 'socio-cultural', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '15:00', null, 'Open Field', null]]],
        ['name' => 'Departmental Parade', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::RejectedResubmitted,
            'sessions' => [[1, '15:00', null, 'Open Field', null]],
            'ranks' => ['BC' => 1, 'SHS' => 2, 'CEAT' => 3, 'CHS' => 4, 'CEAS' => 5]],
        ['name' => 'Larong Pinoy Competition', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Corrected,
            'sessions' => [[1, '15:00', null, 'Open Field', null]],
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'CEAS' => 3, 'BC' => 4, 'SHS' => 5]],
        ['name' => 'Barrio Fiesta', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::ReopenApproved,
            'sessions' => [[1, '15:00', null, 'Open Field', null]],
            'ranks' => ['SHS' => 1, 'CEAS' => 2, 'CHS' => 3, 'CEAT' => 4, 'BC' => 5]],
        ['name' => 'Pickleball', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::ReopenDiscarded,
            'ranks' => ['CEAS' => 1, 'BC' => 2, 'SHS' => 3, 'CEAT' => 4, 'CHS' => 5],
            'rounds' => [
                ['name' => 'Pool Play', 'session' => [1, '10:00', '12:00', 'Takraw Court'], 'cumulative' => true, 'matches' => [['CEAS', 2, 'CHS', 0], ['CEAT', 1, 'BC', 2], ['CHS', 2, 'CEAT', 1], ['SHS', 0, 'CEAS', 2], ['CEAT', 1, 'SHS', 2], ['BC', 2, 'CHS', 0], ['SHS', 1, 'BC', 2], ['CEAS', 2, 'CEAT', 1], ['BC', 0, 'CEAS', 2], ['CHS', 1, 'SHS', 2]]],
                ['name' => 'Gold Medal Match', 'session' => [2, '08:00', '09:00', 'Takraw Court'], 'matches' => [['CEAS', 2, 'BC', 0]]],
            ]],
        ['name' => 'Table Tennis (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::EditedBeforeReview,
            'ranks' => ['CHS' => 1, 'CEAT' => 2, 'BC' => 3, 'CEAS' => 4, 'SHS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [2, '08:00', '11:00', 'Fitness Center'], 'cumulative' => true, 'matches' => [['CHS', 2, 'SHS', 0], ['CEAS', 1, 'CEAT', 2], ['SHS', 1, 'CEAS', 2], ['BC', 0, 'CHS', 2], ['CEAS', 1, 'BC', 2], ['CEAT', 2, 'SHS', 0], ['BC', 2, 'CEAT', 1], ['CHS', 2, 'CEAS', 1], ['CEAT', 0, 'CHS', 2], ['SHS', 1, 'BC', 2]]],
                ['name' => 'Semifinals', 'session' => [2, '13:00', '14:00', 'Fitness Center'], 'matches' => [['CHS', 2, 'CEAS', 0], ['BC', 1, 'CEAT', 2]]],
                ['name' => 'Battle for Third', 'session' => [2, '14:30', '15:15', 'Fitness Center'], 'matches' => [['CEAS', 1, 'BC', 2]]],
                ['name' => 'Championship', 'session' => [2, '15:30', '16:30', 'Fitness Center'], 'matches' => [['CHS', 2, 'CEAT', 0]]],
            ]],
        ['name' => 'Table Tennis (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Released,
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'CHS' => 3, 'BC' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [2, '08:00', '11:00', 'Fitness Center'], 'cumulative' => true, 'matches' => [['CEAS', 2, 'CEAT', 0], ['BC', 1, 'SHS', 2], ['CEAT', 1, 'BC', 2], ['CHS', 0, 'CEAS', 2], ['BC', 1, 'CHS', 2], ['SHS', 2, 'CEAT', 0], ['CHS', 2, 'SHS', 1], ['CEAS', 2, 'BC', 1], ['SHS', 0, 'CEAS', 2], ['CEAT', 1, 'CHS', 2]]],
                ['name' => 'Semifinals', 'session' => [2, '13:00', '14:00', 'Fitness Center'], 'matches' => [['CEAS', 2, 'BC', 0], ['CHS', 1, 'SHS', 2]]],
                ['name' => 'Battle for Third', 'session' => [2, '14:30', '15:15', 'Fitness Center'], 'matches' => [['BC', 1, 'CHS', 2]]],
                ['name' => 'Championship', 'session' => [2, '15:30', '16:30', 'Fitness Center'], 'matches' => [['CEAS', 2, 'SHS', 0]]],
            ]],
        ['name' => 'Darts', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::PhotosWaived,
            'ranks' => ['BC' => 1, 'CHS' => 2, 'CEAT' => 3, 'SHS' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Qualifying Legs', 'session' => [2, '08:00', '10:00', 'RB'], 'scores' => ['BC' => 412, 'CEAT' => 398, 'CHS' => 395, 'SHS' => 371, 'CEAS' => 356]],
                ['name' => 'Final', 'session' => [2, '10:30', '11:30', 'RB'], 'scores' => ['BC' => 3, 'CHS' => 2, 'CEAT' => 1.5, 'SHS' => 1, 'CEAS' => 0.5], 'note' => 'Legs won, a drawn leg counts half.'],
            ]],
        ['name' => 'Dampa', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Noted,
            'ranks' => ['SHS' => 1, 'CEAT' => 2, 'CEAS' => 3, 'BC' => 4, 'CHS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [2, '10:00', '11:30', 'Tennis Court'], 'scores' => ['SHS' => 20, 'CEAS' => 18, 'CEAT' => 15, 'BC' => 14, 'CHS' => 12]],
                ['name' => 'Final', 'session' => [2, '11:45', '12:30', 'Tennis Court'], 'scores' => ['SHS' => 23, 'CEAT' => 21, 'CEAS' => 19, 'BC' => 17, 'CHS' => 15]],
            ]],
        ['name' => 'Takyan', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Released,
            'ranks' => ['CEAT' => 1, 'BC' => 2, 'CHS' => 3, 'SHS' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [2, '14:00', '15:00', 'Tennis Court'], 'scores' => ['CEAT' => 20, 'CHS' => 18, 'BC' => 15, 'SHS' => 14, 'CEAS' => 12]],
                ['name' => 'Final', 'session' => [2, '15:15', '16:00', 'Tennis Court'], 'scores' => ['CEAT' => 23, 'BC' => 21, 'CHS' => 19, 'SHS' => 17, 'CEAS' => 15]],
            ]],
        ['name' => 'Mobile Legends', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Released,
            'ranks' => ['CEAS' => 1, 'CEAT' => 2, 'BC' => 3, 'CHS' => 4, 'SHS' => 5],
            'rounds' => [
                ['name' => 'Group Stage', 'session' => [2, '09:00', '12:00', 'Library'], 'cumulative' => true, 'matches' => [['CEAS', 2, 'SHS', 0], ['CHS', 1, 'CEAT', 2], ['SHS', 1, 'CHS', 2], ['BC', 0, 'CEAS', 2], ['CHS', 1, 'BC', 2], ['CEAT', 2, 'SHS', 0], ['BC', 2, 'CEAT', 1], ['CEAS', 2, 'CHS', 1], ['CEAT', 0, 'CEAS', 2], ['SHS', 1, 'BC', 2]]],
                ['name' => 'Semifinals', 'session' => [2, '13:00', '14:30', 'Library'], 'matches' => [['CEAS', 2, 'CHS', 0], ['BC', 1, 'CEAT', 2]]],
                ['name' => 'Grand Final', 'session' => [2, '15:00', '16:00', 'Library'], 'matches' => [['CEAS', 2, 'CEAT', 1]], 'note' => 'Best of three, games won.'],
            ]],
        ['name' => 'Socio Night', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', '20:00', 'Covered Area 1', null]],
            'ranks' => ['CHS' => 1, 'BC' => 2, 'SHS' => 3, 'CEAS' => 4, 'CEAT' => 5]],
        ['name' => 'Vocal Solo', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::JudgedReleased,
            'ranks' => ['CHS' => 1, 'SHS' => 2, 'CEAS' => 3, 'BC' => 4, 'CEAT' => 5],
            'judging' => ['panel' => 'DMO-VSO', 'method' => JudgeMethod::RankSum, 'judges' => 3, 'criteria' => 'talent'],
            'rounds' => [
                ['name' => 'Night of Songs and Dances', 'session' => [2, '17:30', null, 'Covered Area 1'], 'judged' => true],
            ]],
        ['name' => 'Narrative Duet', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['BC' => 1, 'CEAS' => 2, 'SHS' => 3, 'CEAT' => 4, 'CHS' => 5]],
        ['name' => 'Marista Superstar', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['SHS' => 1, 'CHS' => 2, 'BC' => 3, 'CEAS' => 4, 'CEAT' => 5]],
        ['name' => 'Pas de Deux', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['CEAT' => 1, 'SHS' => 2, 'CHS' => 3, 'BC' => 4, 'CEAS' => 5]],
        ['name' => 'Dance Battle Rumble', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::JudgedLocked,
            'ranks' => ['CEAS' => 1, 'BC' => 2, 'CEAT' => 3, 'SHS' => 4, 'CHS' => 5],
            'judging' => ['panel' => 'DMO-DBR', 'method' => JudgeMethod::RankSum, 'judges' => 3, 'criteria' => 'talent'],
            'rounds' => [
                ['name' => 'Night of Songs and Dances', 'session' => [2, '17:30', null, 'Covered Area 1'], 'judged' => true],
            ]],
        ['name' => 'Debate', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::RoundsApproved,
            'ranks' => ['CEAS' => 1, 'CHS' => 2, 'BC' => 3, 'SHS' => 4, 'CEAT' => 5],
            'match' => ['hasGrandFinalReset' => false, 'sideLabels' => SideLabels::GovernmentAndOpposition],
            'rounds' => [
                ['name' => 'Rounds 1 and 2', 'session' => [1, '13:00', null, 'Auditorium'], 'cumulative' => true, 'matches' => [['CEAS', 3, 'CEAT', 0], ['SHS', 1, 'CHS', 2], ['CEAT', 1, 'SHS', 2], ['BC', 0, 'CEAS', 3]], 'note' => 'Government listed first. Scores are the ballots of three judges, each ranking the two sides 1 or 2.'],
                ['name' => 'Rounds 3 and 4', 'session' => [2, '07:00', null, 'Auditorium'], 'cumulative' => true, 'matches' => [['SHS', 0, 'BC', 3], ['CHS', 2, 'CEAT', 1], ['BC', 2, 'CHS', 1], ['CEAS', 3, 'SHS', 0]]],
                ['name' => 'Semi-Finals', 'session' => [4, '10:00', null, 'HRM Building'], 'matches' => [['CEAS', 3, 'SHS', 0], ['CHS', 2, 'BC', 1]]],
                ['name' => 'Championship', 'session' => [5, '10:00', null, 'Auditorium'], 'matches' => [['CEAS', 2, 'CHS', 1]], 'note' => 'Government listed first.'],
            ]],
        ['name' => 'Futsal (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::ReleasedToday,
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 4, 'CHS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [2, '11:00', '16:00', 'Covered Area 1'], 'cumulative' => true, 'matches' => [['BC', 3, 'CHS', 1], ['SHS', 0, 'CEAT', 2], ['CHS', 2, 'SHS', 4], ['CEAS', 0, 'BC', 1], ['SHS', 2, 'CEAS', 3], ['CEAT', 3, 'CHS', 1], ['CEAS', 2, 'CEAT', 0], ['BC', 4, 'SHS', 2], ['CEAT', 0, 'BC', 1], ['CHS', 2, 'CEAS', 3]]],
                ['name' => 'Semifinals', 'session' => [3, '11:00', '12:30', 'Covered Area 1'], 'matches' => [['BC', 3, 'SHS', 1], ['CEAS', 0, 'CEAT', 2]]],
                ['name' => 'Battle for Third', 'session' => [3, '13:00', '13:45', 'Covered Area 1'], 'matches' => [['SHS', 2, 'CEAS', 4]]],
                ['name' => 'Championship', 'session' => [3, '14:00', '15:00', 'Covered Area 1'], 'matches' => [['BC', 1, 'CEAT', 0]]],
            ]],
        ['name' => 'Futsal (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::AwaitingRelease,
            'ranks' => ['CHS' => 1, 'SHS' => 2, 'BC' => 3, 'CEAS' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [2, '11:00', '16:00', 'Covered Area 1'], 'cumulative' => true, 'matches' => [['CHS', 3, 'CEAT', 1], ['CEAS', 0, 'SHS', 2], ['CEAT', 2, 'CEAS', 4], ['BC', 0, 'CHS', 1], ['CEAS', 2, 'BC', 3], ['SHS', 3, 'CEAT', 1], ['BC', 2, 'SHS', 0], ['CHS', 4, 'CEAS', 2], ['SHS', 0, 'CHS', 1], ['CEAT', 2, 'BC', 3]]],
                ['name' => 'Semifinals', 'session' => [3, '11:00', '12:30', 'Covered Area 1'], 'matches' => [['CHS', 3, 'CEAS', 1], ['BC', 0, 'SHS', 2]]],
                ['name' => 'Battle for Third', 'session' => [3, '13:00', '13:45', 'Covered Area 1'], 'matches' => [['CEAS', 2, 'BC', 4]]],
                ['name' => 'Championship', 'session' => [3, '14:00', '15:00', 'Covered Area 1'], 'matches' => [['CHS', 1, 'SHS', 0]]],
            ]],
        ['name' => 'Labay Tunga', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::AwaitingRelease,
            'ranks' => ['SHS' => 1, 'CHS' => 2, 'CEAT' => 3, 'BC' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [3, '09:00', '10:00', 'Tennis Court'], 'scores' => ['SHS' => 20, 'CEAT' => 18, 'CHS' => 15, 'BC' => 14, 'CEAS' => 12]],
                ['name' => 'Final', 'session' => [3, '10:15', '11:00', 'Tennis Court'], 'scores' => ['SHS' => 23, 'CHS' => 21, 'CEAT' => 19, 'BC' => 17, 'CEAS' => 15]],
            ]],
        ['name' => 'Luksong Tinik', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::AwaitingRelease,
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'BC' => 3, 'CHS' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [3, '14:00', '15:00', 'Tennis Court'], 'scores' => ['CEAS' => 20, 'BC' => 18, 'SHS' => 15, 'CHS' => 14, 'CEAT' => 12]],
                ['name' => 'Final', 'session' => [3, '15:15', '16:00', 'Tennis Court'], 'scores' => ['CEAS' => 23, 'SHS' => 21, 'BC' => 19, 'CHS' => 17, 'CEAT' => 15]],
            ]],
        ['name' => 'Campus Patrol', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::UnderReview,
            'sessions' => [[3, '17:10', null, 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['CEAT' => 1, 'CEAS' => 2, 'CHS' => 3, 'SHS' => 4, 'BC' => 5]],
        ['name' => 'Tanghal Tula', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::Submitted,
            'sessions' => [[3, '18:20', null, 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['CHS' => 1, 'BC' => 2, 'CEAS' => 3, 'CEAT' => 4, 'SHS' => 5]],
        ['name' => 'Dramatic Skit', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::Submitted,
            'sessions' => [[3, '16:30', '21:30', 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['BC' => 1, 'SHS' => 2, 'CHS' => 3, 'CEAS' => 4, 'CEAT' => 5]],
        ['name' => 'Sabayang Pagbigkas', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::JudgingInProgress,
            'ranks' => ['SHS' => 1, 'CEAT' => 2, 'BC' => 3, 'CHS' => 4, 'CEAS' => 5],
            'judging' => ['panel' => 'DMO-SBP', 'method' => JudgeMethod::RankSum, 'judges' => 3, 'criteria' => 'speech'],
            'rounds' => [
                ['name' => 'Academic and Literary Night', 'session' => [3, '19:00', null, 'Covered Area 1'], 'judged' => true],
            ]],
        ['name' => 'Ballroom Dancing', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'SHS' => 3, 'CEAS' => 4, 'BC' => 5],
            'judging' => ['panel' => 'DMO-BRD', 'method' => JudgeMethod::Average, 'judges' => 4, 'criteria' => 'production'],
            'rounds' => [
                ['name' => 'Final Dance', 'session' => [3, '19:00', null, 'Covered Area 2'], 'judged' => true],
            ]],
        ['name' => 'Basketball (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'match' => ['periodCount' => 4, 'finalPeriodCount' => 4, 'periodLabel' => 'Quarter', 'extraPeriodLabel' => 'Overtime', 'periodWinnerRule' => PeriodWinnerRule::HighestTotal],
            'bracket' => [
                'format' => CompetitionFormat::DoubleElimination,
                'seeding' => ['BC', 'CEAT', 'CHS', 'CEAS', 'SHS'],
                'matches' => [
                    [[1, '10:00', '11:30', 'Covered Area 1'], [1, 72, 65]],
                    [[2, '08:00', '09:30', 'Covered Area 1'], [1, 81, 70]],
                    [[2, '10:00', '11:30', 'Covered Area 1'], [2, 68, 74]],
                    [[3, '08:00', '09:30', 'Covered Area 1'], [2, null, null]],
                    [[3, '10:00', '11:30', 'Covered Area 1'], [1, 88, 79], true],
                    [[4, '08:00', '09:30', 'Covered Area 1'], [1, 79, 70]],
                    [[4, '10:00', '11:30', 'Covered Area 1'], [2, 72, 76]],
                    [[5, '10:00', '12:00', 'Covered Area 1'], [1, 85, 77]],
                ],
            ]],
        ['name' => 'Basketball (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'match' => ['periodCount' => 4, 'finalPeriodCount' => 4, 'periodLabel' => 'Quarter', 'extraPeriodLabel' => 'Overtime', 'periodWinnerRule' => PeriodWinnerRule::HighestTotal],
            'bracket' => [
                'format' => CompetitionFormat::DoubleElimination,
                'seeding' => ['CHS', 'CEAS', 'SHS', 'BC', 'CEAT'],
                'matches' => [
                    [[1, '13:00', '14:30', 'Covered Area 1'], [1, 70, 64]],
                    [[1, '15:00', '16:30', 'Covered Area 1'], [1, 78, 69]],
                    [[2, '13:00', '14:30', 'Covered Area 1'], [2, 66, 71]],
                    [[2, '15:00', '16:30', 'Covered Area 1'], [2, 63, 74]],
                    [[3, '13:00', '14:30', 'Covered Area 1'], [1, 81, 72]],
                    [[3, '15:00', '16:30', 'Covered Area 1'], [1, 77, 68], true],
                    [[4, '13:00', '14:30', 'Covered Area 1'], [2, 70, 75]],
                    [[5, '13:00', '15:00', 'Covered Area 1'], [2, 69, 73]],
                    [[5, '15:30', '17:00', 'Covered Area 1'], [2, 74, 80]],
                ],
            ]],
        ['name' => 'Volleyball (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'match' => ['periodCount' => 3, 'finalPeriodCount' => 5, 'periodLabel' => 'Set', 'periodWinnerRule' => PeriodWinnerRule::MostPeriodsWon],
            'bracket' => [
                'format' => CompetitionFormat::DoubleElimination,
                'seeding' => ['SHS', 'BC', 'CHS', 'CEAT', 'CEAS'],
                'matches' => [
                    [[2, '09:00', '10:00', 'Covered Area 2'], [1, 2, 1]],
                    [[3, '09:00', '10:00', 'Covered Area 2'], [1, 2, 0]],
                    [[3, '10:30', '11:30', 'Covered Area 2'], [2, 1, 2]],
                    [[4, '09:00', '10:00', 'Covered Area 2'], [2, 0, 2]],
                    [[4, '10:30', '11:30', 'Covered Area 2'], [1, 2, 1]],
                    [[4, '13:00', '14:00', 'Covered Area 2'], [2, 1, 2]],
                    [[5, '09:00', '10:00', 'Covered Area 2'], [2, 1, 2]],
                    [[5, '10:30', '12:00', 'Covered Area 2'], [2, 2, 3]],
                    [[5, '13:00', '14:30', 'Covered Area 2'], [1, 3, 1]],
                ],
            ]],
        ['name' => 'Volleyball (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'match' => ['periodCount' => 3, 'finalPeriodCount' => 5, 'periodLabel' => 'Set', 'periodWinnerRule' => PeriodWinnerRule::MostPeriodsWon],
            'bracket' => [
                'format' => CompetitionFormat::DoubleElimination,
                'seeding' => ['CEAS', 'CHS', 'CEAT', 'BC', 'SHS'],
                'matches' => [
                    [[2, '13:00', '14:00', 'Covered Area 2'], [1, 2, 1]],
                    [[2, '14:15', '15:15', 'Covered Area 2'], [1, 2, 0]],
                    [[2, '15:30', '16:30', 'Covered Area 2'], [2, 1, 2]],
                    [[3, '13:00', '14:00', 'Covered Area 2'], [2, 0, 2]],
                    [[3, '14:15', '15:15', 'Covered Area 2'], [1, 2, 1]],
                    [[4, '13:00', '14:00', 'Covered Area 2'], [2, 1, 2]],
                    [[4, '14:15', '15:15', 'Covered Area 2'], [2, 0, 2]],
                    [[5, '13:00', '14:30', 'Covered Area 2'], [1, 3, 1]],
                ],
            ]],
        ['name' => 'Softball', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['BC' => 1, 'CHS' => 2, 'CEAS' => 3, 'CEAT' => 4, 'SHS' => 5],
            'rounds' => [
                ['name' => 'Elimination Day 1', 'session' => [2, '08:00', '12:00', 'Open Field'], 'cumulative' => true, 'matches' => [['BC', 7, 'SHS', 4], ['CEAT', 3, 'CHS', 5], ['SHS', 6, 'CEAT', 9], ['CEAS', 2, 'BC', 4], ['CEAT', 5, 'CEAS', 8], ['CHS', 7, 'SHS', 4]]],
                ['name' => 'Elimination Day 2', 'session' => [3, '08:00', '12:00', 'Open Field'], 'cumulative' => true, 'matches' => [['CEAS', 5, 'CHS', 3], ['BC', 9, 'CEAT', 6], ['CHS', 2, 'BC', 4], ['SHS', 5, 'CEAS', 8]]],
                ['name' => 'Semifinals', 'session' => [4, '08:00', '11:00', 'Open Field'], 'matches' => [['BC', 7, 'CEAT', 4], ['CEAS', 3, 'CHS', 5]]],
                ['name' => 'Battle for Third', 'session' => [5, '08:00', '10:00', 'Open Field'], 'matches' => [['CEAT', 6, 'CEAS', 9]]],
                ['name' => 'Championship', 'session' => [5, '10:30', '12:30', 'Open Field'], 'matches' => [['BC', 4, 'CHS', 2]]],
            ]],
        ['name' => 'Soccer', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'match' => ['periodCount' => 2, 'finalPeriodCount' => 2, 'periodLabel' => 'Half', 'periodWinnerRule' => PeriodWinnerRule::HighestTotal],
            'bracket' => [
                'format' => CompetitionFormat::DoubleElimination,
                'seeding' => ['CEAT', 'SHS', 'CEAS', 'BC', 'CHS'],
                'matches' => [
                    [[2, '15:00', '16:00', 'Open Field'], [1, 2, 1]],
                    [[2, '16:15', '17:15', 'Open Field'], [1, 3, 0]],
                    [[2, '17:30', '18:30', 'Open Field'], [2, 1, 2]],
                    [[3, '15:00', '16:00', 'Open Field'], [2, 0, 1]],
                    [[3, '16:15', '17:15', 'Open Field'], [2, 0, 1]],
                    [[4, '15:00', '16:00', 'Open Field'], [2, 1, 2]],
                    [[4, '16:15', '17:15', 'Open Field'], [2, 1, 3]],
                    [[5, '15:00', '16:30', 'Open Field'], [1, 2, 1]],
                ],
            ]],
        ['name' => 'Badminton (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CHS' => 1, 'SHS' => 2, 'CEAT' => 3, 'CEAS' => 4, 'BC' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [3, '08:00', '12:00', 'Takraw Court'], 'cumulative' => true, 'matches' => [['CHS', 2, 'BC', 0], ['CEAS', 1, 'SHS', 2], ['BC', 1, 'CEAS', 2], ['CEAT', 0, 'CHS', 2], ['CEAS', 1, 'CEAT', 2], ['SHS', 2, 'BC', 0], ['CEAT', 2, 'SHS', 1], ['CHS', 2, 'CEAS', 1], ['SHS', 0, 'CHS', 2], ['BC', 1, 'CEAT', 2]]],
                ['name' => 'Semifinals', 'session' => [4, '08:00', '09:30', 'Takraw Court'], 'matches' => [['CHS', 2, 'CEAS', 0], ['CEAT', 1, 'SHS', 2]]],
                ['name' => 'Battle for Third', 'session' => [4, '10:00', '11:00', 'Takraw Court'], 'matches' => [['CEAS', 1, 'CEAT', 2]]],
                ['name' => 'Championship', 'session' => [4, '11:00', '12:00', 'Takraw Court'], 'matches' => [['CHS', 2, 'SHS', 0]]],
            ]],
        ['name' => 'Badminton (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'CHS' => 3, 'SHS' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [3, '13:00', '17:00', 'Takraw Court'], 'cumulative' => true, 'matches' => [['BC', 2, 'CEAS', 0], ['SHS', 1, 'CEAT', 2], ['CEAS', 1, 'SHS', 2], ['CHS', 0, 'BC', 2], ['SHS', 1, 'CHS', 2], ['CEAT', 2, 'CEAS', 0], ['CHS', 2, 'CEAT', 1], ['BC', 2, 'SHS', 1], ['CEAT', 0, 'BC', 2], ['CEAS', 1, 'CHS', 2]]],
                ['name' => 'Semifinals', 'session' => [4, '13:00', '14:30', 'Takraw Court'], 'matches' => [['BC', 2, 'SHS', 0], ['CHS', 1, 'CEAT', 2]]],
                ['name' => 'Battle for Third', 'session' => [4, '14:45', '15:30', 'Takraw Court'], 'matches' => [['SHS', 1, 'CHS', 2]]],
                ['name' => 'Championship', 'session' => [4, '15:45', '16:45', 'Takraw Court'], 'matches' => [['BC', 2, 'CEAT', 0]]],
            ]],
        ['name' => 'Short Film Making', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[1, '07:00', null, 'NDDU Grounds', 'Shooting'], [2, '07:00', null, 'LS 409', 'Editing'], [4, '13:00', null, 'LS 411', 'Judging']],
            'ranks' => ['SHS' => 1, 'CEAS' => 2, 'CEAT' => 3, 'CHS' => 4, 'BC' => 5]],
        ['name' => 'Lathalain', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_minor', 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '09:00', null, 'LS 411', 'Writing'], [4, '13:00', null, 'LS 409', 'Judging']],
            'ranks' => ['CEAS' => 1, 'BC' => 2, 'CHS' => 3, 'SHS' => 4, 'CEAT' => 5]],
        ['name' => 'Trailer Making: Drama Parody', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '07:30', '13:30', 'NDDU Grounds', 'Shooting'], [2, '14:30', '19:30', 'LS 409', 'Editing'], [3, '16:30', '21:30', 'Covered Area 1', 'Premiere'], [4, '13:30', '15:30', 'LS 409', 'Judging']],
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'SHS' => 3, 'BC' => 4, 'CEAS' => 5]],
        ['name' => 'Hiyas ng NDDU: Binibini', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'hiyas', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['BC' => 1, 'CHS' => 2, 'CEAT' => 3, 'SHS' => 4, 'CEAS' => 5],
            'pageant' => ['panel' => 'DMO-HYB', 'played' => [
                'Hiyas on the Go' => ['CEAT' => 1, 'BC' => 2, 'CHS' => 3, 'CEAS' => 4, 'SHS' => 5],
                'Closed-Door Interview' => ['CHS' => 1, 'BC' => 2, 'CEAT' => 3, 'CEAS' => 4, 'SHS' => 5],
                'Advocacy Campaign Video' => ['BC' => 1, 'SHS' => 2, 'CHS' => 3, 'CEAT' => 4, 'CEAS' => 5],
                'Talent' => ['BC' => 1, 'CEAT' => 2, 'CHS' => 3, 'SHS' => 4, 'CEAS' => 5],
            ]]],
        ['name' => 'Hiyas ng NDDU: Ginoo', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'hiyas', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAT' => 1, 'SHS' => 2, 'BC' => 3, 'CEAS' => 4, 'CHS' => 5],
            'pageant' => ['panel' => 'DMO-HYG', 'played' => [
                'Hiyas on the Go' => ['SHS' => 1, 'CEAS' => 2, 'CEAT' => 3, 'BC' => 4, 'CHS' => 5],
                'Closed-Door Interview' => ['SHS' => 1, 'CEAT' => 2, 'CEAS' => 3, 'BC' => 4, 'CHS' => 5],
                'Advocacy Campaign Video' => ['CEAT' => 1, 'CHS' => 2, 'SHS' => 3, 'CEAS' => 4, 'BC' => 5],
                'Talent' => ['CEAT' => 1, 'BC' => 2, 'SHS' => 3, 'CHS' => 4, 'CEAS' => 5],
            ]]],
        ['name' => 'Likas Teatro Play', 'category' => 'partner-clubs', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[4, '08:00', '17:00', 'Auditorium', null]]],
        ['name' => 'Chess (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled, 'one_place_per_college' => true,
            'bracket' => [
                'format' => CompetitionFormat::RoundRobin,
                'seeding' => ['CEAS', 'SHS', 'CEAT', 'BC', 'CHS'],
                'matches' => [
                    [[2, '08:00', '09:00', 'Library'], [1, 1, 0]],
                    [[2, '09:15', '10:15', 'Library'], [0, 0.5, 0.5]],
                    [[2, '10:30', '11:30', 'Library'], [2, 0, 1]],
                    [[2, '13:00', '14:00', 'Library'], [1, 1, 0]],
                    [[3, '08:00', '09:00', 'Library'], [1, 1, 0]],
                    [[3, '09:15', '10:15', 'Library'], [2, 0, 1]],
                    [[3, '10:30', '11:30', 'Library'], [0, 0.5, 0.5]],
                    [[4, '08:00', '09:00', 'Library'], [2, 0, 1]],
                    [[4, '09:15', '10:15', 'Library'], [1, 1, 0]],
                    [[4, '10:30', '11:30', 'Library'], [1, 1, 0]],
                ],
            ]],
        ['name' => 'Chess (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['SHS' => 1, 'BC' => 2, 'CEAS' => 3, 'CHS' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Round 1', 'session' => [4, '08:00', '09:00', 'Library'], 'scores' => ['SHS' => 1, 'BC' => 1, 'CHS' => 0.5, 'CEAT' => 0.5, 'CEAS' => 0], 'note' => 'Cumulative points; a bye scores one point.'],
                ['name' => 'Round 2', 'session' => [4, '09:15', '10:15', 'Library'], 'scores' => ['SHS' => 2, 'BC' => 1.5, 'CEAS' => 1, 'CEAT' => 1, 'CHS' => 0.5]],
                ['name' => 'Round 3', 'session' => [4, '10:30', '11:30', 'Library'], 'scores' => ['SHS' => 2.5, 'BC' => 2.5, 'CEAS' => 2, 'CHS' => 1, 'CEAT' => 1]],
                ['name' => 'Round 4', 'session' => [4, '13:00', '14:00', 'Library'], 'scores' => ['SHS' => 3.5, 'CEAS' => 3, 'BC' => 2.5, 'CHS' => 2, 'CEAT' => 1]],
                ['name' => 'Round 5', 'session' => [4, '14:15', '15:15', 'Library'], 'scores' => ['SHS' => 4.5, 'BC' => 3.5, 'CEAS' => 3, 'CHS' => 2.5, 'CEAT' => 1.5]],
            ]],
        ['name' => 'Lato-Lato', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'CHS' => 3, 'CEAS' => 4, 'SHS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [4, '09:00', '09:30', 'Tennis Court'], 'scores' => ['BC' => 20, 'CHS' => 18, 'CEAT' => 15, 'CEAS' => 14, 'SHS' => 12]],
                ['name' => 'Final', 'session' => [4, '09:30', '10:00', 'Tennis Court'], 'scores' => ['BC' => 23, 'CEAT' => 21, 'CHS' => 19, 'CEAS' => 17, 'SHS' => 15]],
            ]],
        ['name' => 'Patintero', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CHS' => 1, 'BC' => 2, 'SHS' => 3, 'CEAT' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [4, '10:00', '11:00', 'Tennis Court'], 'scores' => ['CHS' => 20, 'SHS' => 18, 'BC' => 15, 'CEAT' => 14, 'CEAS' => 12]],
                ['name' => 'Final', 'session' => [4, '11:15', '12:00', 'Tennis Court'], 'scores' => ['CHS' => 23, 'BC' => 21, 'SHS' => 19, 'CEAT' => 17, 'CEAS' => 15]],
            ]],
        ['name' => 'Tug of War', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAT' => 1, 'CEAS' => 2, 'BC' => 3, 'SHS' => 4, 'CHS' => 5],
            'rounds' => [
                ['name' => 'Elimination Pulls', 'session' => [4, '14:00', '15:00', 'Open Field'], 'cumulative' => true, 'matches' => [['CEAT', 2, 'CHS', 0], ['SHS', 1, 'CEAS', 2], ['CHS', 1, 'SHS', 2], ['BC', 0, 'CEAT', 2], ['SHS', 1, 'BC', 2], ['CEAS', 2, 'CHS', 0], ['BC', 2, 'CEAS', 1], ['CEAT', 2, 'SHS', 1], ['CEAS', 0, 'CEAT', 2], ['CHS', 1, 'BC', 2]]],
                ['name' => 'Semifinal Pulls', 'session' => [4, '15:15', '15:45', 'Open Field'], 'matches' => [['CEAT', 2, 'SHS', 0], ['BC', 1, 'CEAS', 2]]],
                ['name' => 'Final Pull', 'session' => [4, '16:00', '16:30', 'Open Field'], 'matches' => [['CEAT', 2, 'CEAS', 1]], 'note' => 'Best of three pulls.'],
            ]],
        ['name' => 'Valorant', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['SHS' => 1, 'CEAS' => 2, 'CHS' => 3, 'BC' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Group Stage', 'session' => [4, '09:00', '12:00', 'Fitness Center'], 'cumulative' => true, 'matches' => [['SHS', 2, 'CEAT', 0], ['BC', 1, 'CEAS', 2], ['CEAT', 1, 'BC', 2], ['CHS', 0, 'SHS', 2], ['BC', 1, 'CHS', 2], ['CEAS', 2, 'CEAT', 0], ['CHS', 2, 'CEAS', 1], ['SHS', 2, 'BC', 1], ['CEAS', 0, 'SHS', 2], ['CEAT', 1, 'CHS', 2]]],
                ['name' => 'Semifinals', 'session' => [4, '13:00', '14:30', 'Fitness Center'], 'matches' => [['SHS', 2, 'BC', 0], ['CHS', 1, 'CEAS', 2]]],
                ['name' => 'Grand Final', 'session' => [4, '15:00', '16:00', 'Fitness Center'], 'matches' => [['SHS', 2, 'CEAS', 1]], 'note' => 'Best of three, maps won.'],
            ]],
        ['name' => 'Extemporaneous Speaking', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CHS' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 4, 'BC' => 5],
            'judging' => ['panel' => 'DMO-EXT', 'method' => JudgeMethod::RankSum, 'judges' => 3, 'criteria' => 'speech'],
            'rounds' => [
                ['name' => 'Performance', 'session' => [4, '07:30', '09:30', 'Auditorium'], 'judged' => true],
            ]],
        ['name' => 'Editorial Writing', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_minor', 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '09:30', '11:30', 'LS 409', 'Writing'], [4, '13:30', '15:30', 'LS 411', 'Judging']],
            'ranks' => ['BC' => 1, 'SHS' => 2, 'CEAS' => 3, 'CHS' => 4, 'CEAT' => 5]],
        ['name' => 'Editorial Cartooning', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_minor', 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '09:30', '11:30', 'LS 411', 'Drawing'], [4, '13:30', '15:30', 'LS 411', 'Judging']],
            'ranks' => ['CEAT' => 1, 'BC' => 2, 'SHS' => 3, 'CEAS' => 4, 'CHS' => 5]],
        ['name' => 'Quiz Bowl', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAS' => 1, 'CHS' => 2, 'BC' => 3, 'CEAT' => 4, 'SHS' => 5],
            'rounds' => [
                ['name' => 'Easy Round', 'session' => [4, '13:30', '14:30', 'Auditorium'], 'scores' => ['CEAS' => 8, 'CHS' => 7, 'BC' => 7, 'CEAT' => 5, 'SHS' => 4]],
                ['name' => 'Average Round', 'session' => [4, '14:30', '15:30', 'Auditorium'], 'scores' => ['CEAS' => 17, 'BC' => 15, 'CHS' => 15, 'CEAT' => 11, 'SHS' => 9]],
                ['name' => 'Difficult Round', 'session' => [4, '15:30', '16:45', 'Auditorium'], 'scores' => ['CEAS' => 26, 'CHS' => 22, 'BC' => 22, 'CEAT' => 17, 'SHS' => 13]],
                ['name' => 'Clincher', 'session' => [4, '16:45', '17:30', 'Auditorium'], 'scores' => ['CEAS' => 26, 'CHS' => 23, 'BC' => 22, 'CEAT' => 17, 'SHS' => 13], 'note' => 'Clincher between CHS and BC, tied at 22 after the Difficult Round.'],
            ]],
        ['name' => 'Sepak Takraw (Men)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['SHS' => 1, 'BC' => 2, 'CEAT' => 3, 'CHS' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [5, '08:00', '11:00', 'Takraw Court'], 'cumulative' => true, 'matches' => [['SHS', 2, 'CEAS', 0], ['CHS', 1, 'BC', 2], ['CEAS', 1, 'CHS', 2], ['CEAT', 0, 'SHS', 2], ['CHS', 1, 'CEAT', 2], ['BC', 2, 'CEAS', 0], ['CEAT', 2, 'BC', 1], ['SHS', 2, 'CHS', 1], ['BC', 0, 'SHS', 2], ['CEAS', 1, 'CEAT', 2]]],
                ['name' => 'Semifinals', 'session' => [5, '11:30', '12:30', 'Takraw Court'], 'matches' => [['SHS', 2, 'CHS', 0], ['CEAT', 1, 'BC', 2]]],
                ['name' => 'Battle for Third', 'session' => [5, '13:00', '13:45', 'Takraw Court'], 'matches' => [['CHS', 1, 'CEAT', 2]]],
                ['name' => 'Championship', 'session' => [5, '14:00', '15:00', 'Takraw Court'], 'matches' => [['SHS', 2, 'BC', 0]]],
            ]],
        ['name' => 'Sepak Takraw (Women)', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_major', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAT' => 1, 'CEAS' => 2, 'SHS' => 3, 'BC' => 4, 'CHS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [5, '15:15', '17:00', 'Takraw Court'], 'cumulative' => true, 'matches' => [['CEAT', 2, 'CHS', 0], ['BC', 1, 'CEAS', 2], ['CHS', 1, 'BC', 2], ['SHS', 0, 'CEAT', 2], ['BC', 1, 'SHS', 2], ['CEAS', 2, 'CHS', 0], ['SHS', 2, 'CEAS', 1], ['CEAT', 2, 'BC', 1], ['CEAS', 0, 'CEAT', 2], ['CHS', 1, 'SHS', 2]]],
                ['name' => 'Semifinals', 'session' => [5, '17:00', '17:45', 'Takraw Court'], 'matches' => [['CEAT', 2, 'BC', 0], ['SHS', 1, 'CEAS', 2]]],
                ['name' => 'Battle for Third', 'session' => [5, '17:45', '18:15', 'Takraw Court'], 'matches' => [['BC', 1, 'SHS', 2]]],
                ['name' => 'Championship', 'session' => [5, '18:15', '19:00', 'Takraw Court'], 'matches' => [['CEAT', 2, 'CEAS', 0]]],
            ]],
        ['name' => 'Talumpati', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CHS' => 1, 'CEAS' => 2, 'SHS' => 3, 'CEAT' => 4, 'BC' => 5],
            'judging' => ['panel' => 'DMO-TLM', 'method' => JudgeMethod::RankSum, 'judges' => 3, 'criteria' => 'speech'],
            'rounds' => [
                ['name' => 'Performance', 'session' => [5, '13:00', '15:00', 'Auditorium'], 'judged' => true],
            ]],
        ['name' => 'Chinese Garter', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'BC' => 3, 'SHS' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [5, '13:00', '13:45', 'Open Field'], 'scores' => ['CEAT' => 20, 'BC' => 18, 'CHS' => 15, 'SHS' => 14, 'CEAS' => 12]],
                ['name' => 'Final', 'session' => [5, '13:45', '14:15', 'Open Field'], 'scores' => ['CEAT' => 23, 'CHS' => 21, 'BC' => 19, 'SHS' => 17, 'CEAS' => 15]],
            ]],
        ['name' => 'Bagoongay', 'category' => 'sports', 'scored' => true, 'tier' => 'sports_minor', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['BC' => 1, 'CEAS' => 2, 'CEAT' => 3, 'CHS' => 4, 'SHS' => 5],
            'rounds' => [
                ['name' => 'Elimination', 'session' => [5, '14:30', '15:15', 'Open Field'], 'scores' => ['BC' => 20, 'CEAT' => 18, 'CEAS' => 15, 'CHS' => 14, 'SHS' => 12]],
                ['name' => 'Final', 'session' => [5, '15:15', '15:45', 'Open Field'], 'scores' => ['BC' => 23, 'CEAS' => 21, 'CEAT' => 19, 'CHS' => 17, 'SHS' => 15]],
            ]],
        ['name' => 'Tagisan ng Talino', 'category' => 'academic', 'scored' => true, 'tier' => 'academic_major', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['SHS' => 1, 'CEAT' => 2, 'CHS' => 3, 'BC' => 4, 'CEAS' => 5],
            'rounds' => [
                ['name' => 'Easy Round', 'session' => [5, '15:00', '15:45', 'Auditorium'], 'scores' => ['SHS' => 8, 'CEAT' => 7, 'CHS' => 7, 'BC' => 5, 'CEAS' => 4]],
                ['name' => 'Average Round', 'session' => [5, '15:45', '16:30', 'Auditorium'], 'scores' => ['SHS' => 17, 'CHS' => 15, 'CEAT' => 15, 'BC' => 11, 'CEAS' => 9]],
                ['name' => 'Difficult Round', 'session' => [5, '16:30', '17:15', 'Auditorium'], 'scores' => ['SHS' => 26, 'CEAT' => 22, 'CHS' => 22, 'BC' => 17, 'CEAS' => 13]],
                ['name' => 'Clincher', 'session' => [5, '17:15', '17:45', 'Auditorium'], 'scores' => ['SHS' => 26, 'CEAT' => 23, 'CHS' => 22, 'BC' => 17, 'CEAS' => 13], 'note' => 'Clincher between CEAT and CHS, tied at 22 after the Difficult Round.'],
            ]],
        ['name' => 'Battle of the Bands', 'category' => 'socio-cultural', 'scored' => true, 'tier' => 'socio_cultural', 'outcome' => DemoOutcome::Scheduled,
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'BC' => 3, 'CHS' => 4, 'CEAT' => 5],
            'judging' => ['panel' => 'DMO-BOB', 'method' => JudgeMethod::RankSum, 'judges' => 5, 'criteria' => 'talent'],
            'rounds' => [
                ['name' => 'Performance', 'session' => [5, '17:30', null, 'Covered Area 1'], 'judged' => true],
            ]],
        ['name' => 'Closing Ceremony', 'category' => 'socio-cultural', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[5, '17:30', null, 'Covered Area 1', null]]],
        ['name' => 'Awarding', 'category' => 'socio-cultural', 'scored' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[5, '17:30', null, 'Covered Area 1', null]]],
    ];

    /**
     * @return list<DemoEventSpec>
     */
    public static function events(): array
    {
        $events = [];

        $segmentIndex = count(self::EVENTS);

        foreach (self::EVENTS as $index => $row) {
            $event = DemoEventSpec::fromRow($index, $row);
            $events[] = $event;

            if (isset($row['pageant'])) {
                array_push($events, ...DemoEventSpec::segments($event, $row['pageant']['panel'], $row['pageant']['played'], $segmentIndex));
                $segmentIndex += count(self::SEGMENTS);
            }
        }

        return $events;
    }
}

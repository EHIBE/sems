<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Shared\Authorization\Role;

final class DemoScenario
{
    public const string EDITION_NAME = 'Vivo Marista 2026 (Demo)';

    public const int TODAY_DAY = 3;

    public const int LAST_DAY = 5;

    public const int RELEASE_DELAY_MINUTES = 120;

    public const string PRIVACY_NOTICE = 'Demo placeholder, not the SSG privacy notice. This local SEMS demo holds fictional accounts and results only. SSG and the data protection officer must replace this text with the approved notice before any real use.';

    public const array POINTS_TENTHS = [100, 80, 60, 40, 20];

    public const array CRITERIA = [
        ['name' => 'Technique', 'weightHundredths' => 3000],
        ['name' => 'Performance', 'weightHundredths' => 4000],
        ['name' => 'Overall impact', 'weightHundredths' => 3000],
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
        ['team' => 'BC', 'username' => 'demo.bc1', 'name' => 'Demo Volunteer BC One'],
        ['team' => 'CEAS', 'username' => 'demo.ceas1', 'name' => 'Demo Volunteer CEAS One'],
        ['team' => 'CEAT', 'username' => 'demo.ceat1', 'name' => 'Demo Volunteer CEAT One'],
        ['team' => 'CHS', 'username' => 'demo.chs1', 'name' => 'Demo Volunteer CHS One'],
        ['team' => 'SHS', 'username' => 'demo.shs1', 'name' => 'Demo Volunteer SHS One'],
        ['team' => 'BC', 'username' => 'demo.bc2', 'name' => 'Demo Volunteer Peñafrancia Maliksi-Kalinawan de los Reyes Ibañez'],
        ['team' => 'CEAS', 'username' => 'demo.ceas2', 'name' => 'Demo Volunteer CEAS Two'],
        ['team' => 'CEAT', 'username' => 'demo.ceat2', 'name' => 'Demo Volunteer CEAT Two'],
        ['team' => 'CHS', 'username' => 'demo.chs2', 'name' => 'Demo Volunteer Niño Sampaguita-Dagohoy'],
        ['team' => 'SHS', 'username' => 'demo.shs2', 'name' => 'Demo Volunteer SHS Two'],
    ];

    public const array JUDGE_PANELS = [
        'Vocal Solo' => 'DMO-VSO',
        'Dance Battle Rumble' => 'DMO-DBR',
        'Sabayang Pagbigkas' => 'DMO-SBP',
        'Ballroom Dancing' => 'DMO-BRD',
        'Hiyas ng NDDU' => 'DMO-HYS',
        'Battle of the Bands' => 'DMO-BOB',
    ];

    public const int JUDGES_PER_PANEL = 3;

    public const array EVENTS = [
        ['name' => 'Tekken 8', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::TieDecided,
            'sessions' => [[0, '08:00', '17:00', 'Fitness Center', null]],
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'SHS' => 2, 'CHS' => 4, 'CEAS' => 5]],
        ['name' => 'Stumble Guys', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::ForfeitConfirmed,
            'sessions' => [[0, '08:00', '17:00', 'Fitness Center', null]],
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'BC' => 3, 'CEAT' => 4], 'forfeit' => 'CHS'],
        ['name' => 'Alotanay', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::ReleasedLocked,
            'sessions' => [[0, '16:00', null, 'Open Field', null]],
            'ranks' => ['CHS' => 1, 'CEAS' => 2, 'BC' => 3, 'SHS' => 4, 'CEAT' => 5]],
        ['name' => 'Eucharistic Celebration', 'category' => 'academic', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '08:00', null, 'Covered Area 1', null]]],
        ['name' => 'Evangelical Service', 'category' => 'academic', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '07:00', '09:30', 'Auditorium', null]]],
        ['name' => 'Islamic Service', 'category' => 'academic', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '07:00', '09:30', 'AVR 1', null]]],
        ['name' => 'Opening Ceremony', 'category' => 'socio-cultural', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[1, '15:00', null, 'Open Field', null]]],
        ['name' => 'Departmental Parade', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::RejectedResubmitted,
            'sessions' => [[1, '15:00', null, 'Open Field', null]],
            'ranks' => ['BC' => 1, 'SHS' => 2, 'CEAT' => 3, 'CHS' => 4, 'CEAS' => 5]],
        ['name' => 'Larong Pinoy Competition', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Corrected,
            'sessions' => [[1, '15:00', null, 'Open Field', null]],
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'CEAS' => 3, 'BC' => 4, 'SHS' => 5]],
        ['name' => 'Barrio Fiesta', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::ReopenApproved,
            'sessions' => [[1, '15:00', null, 'Open Field', null]],
            'ranks' => ['SHS' => 1, 'CEAS' => 2, 'CHS' => 3, 'CEAT' => 4, 'BC' => 5]],
        ['name' => 'Pickleball', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::ReopenDiscarded,
            'sessions' => [[1, '10:00', null, 'Takraw Court', null], [2, '08:00', null, 'Takraw Court', null]],
            'ranks' => ['CEAS' => 1, 'BC' => 2, 'SHS' => 3, 'CEAT' => 4, 'CHS' => 5]],
        ['name' => 'Table Tennis', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::EditedBeforeReview,
            'sessions' => [[2, '08:00', null, 'Fitness Center', null]],
            'ranks' => ['CHS' => 1, 'CEAT' => 2, 'BC' => 3, 'CEAS' => 4, 'SHS' => 5]],
        ['name' => 'Darts', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::PhotosWaived,
            'sessions' => [[2, '08:00', null, 'RB', null]],
            'ranks' => ['BC' => 1, 'CHS' => 2, 'CEAT' => 3, 'SHS' => 4, 'CEAS' => 5]],
        ['name' => 'Dampa', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Noted,
            'sessions' => [[2, '10:00', null, 'Tennis Court', null]],
            'ranks' => ['SHS' => 1, 'CEAT' => 2, 'CEAS' => 3, 'BC' => 4, 'CHS' => 5]],
        ['name' => 'Takyan', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '14:00', null, 'Tennis Court', null]],
            'ranks' => ['CEAT' => 1, 'BC' => 2, 'CHS' => 3, 'SHS' => 4, 'CEAS' => 5]],
        ['name' => 'Mobile Legends', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '09:00', '16:00', 'Library', null]],
            'ranks' => ['CEAS' => 1, 'CEAT' => 2, 'BC' => 3, 'CHS' => 4, 'SHS' => 5]],
        ['name' => 'Socio Night', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', '20:00', 'Covered Area 1', null]],
            'ranks' => ['CHS' => 1, 'BC' => 2, 'SHS' => 3, 'CEAS' => 4, 'CEAT' => 5]],
        ['name' => 'Vocal Solo', 'category' => 'socio-cultural', 'scored' => true, 'judged' => true, 'outcome' => DemoOutcome::JudgedReleased,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['CHS' => 1, 'SHS' => 2, 'CEAS' => 3, 'BC' => 4, 'CEAT' => 5]],
        ['name' => 'Narrative Duet', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['BC' => 1, 'CEAS' => 2, 'SHS' => 3, 'CEAT' => 4, 'CHS' => 5]],
        ['name' => 'Marista Superstar', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['SHS' => 1, 'CHS' => 2, 'BC' => 3, 'CEAS' => 4, 'CEAT' => 5]],
        ['name' => 'Pas de Deux', 'category' => 'socio-cultural', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Released,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['CEAT' => 1, 'SHS' => 2, 'CHS' => 3, 'BC' => 4, 'CEAS' => 5]],
        ['name' => 'Dance Battle Rumble', 'category' => 'socio-cultural', 'scored' => true, 'judged' => true, 'outcome' => DemoOutcome::JudgedLocked,
            'sessions' => [[2, '17:30', null, 'Covered Area 1', 'Night of Songs and Dances']],
            'ranks' => ['CEAS' => 1, 'BC' => 2, 'CEAT' => 3, 'SHS' => 4, 'CHS' => 5]],
        ['name' => 'Debate', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::RoundsApproved,
            'sessions' => [
                [1, '13:00', null, 'Auditorium', 'Rounds 1 and 2'],
                [2, '07:00', null, 'Auditorium', 'Rounds 3 and 4'],
                [4, '10:00', null, 'HRM Building', 'Semi-Finals'],
                [5, '10:00', null, 'Auditorium', 'Championship'],
            ],
            'ranks' => ['CEAS' => 1, 'CHS' => 2, 'BC' => 3, 'SHS' => 4, 'CEAT' => 5],
            'rounds' => [
                ['name' => 'Rounds 1 and 2', 'day' => 1, 'ranks' => ['CHS' => 1, 'CEAS' => 2, 'BC' => 3, 'CEAT' => 4, 'SHS' => 5]],
                ['name' => 'Rounds 3 and 4', 'day' => 2, 'ranks' => ['CEAS' => 1, 'CHS' => 2, 'SHS' => 3, 'BC' => 4, 'CEAT' => 5]],
                ['name' => 'Semi-Finals', 'day' => 4, 'ranks' => null],
                ['name' => 'Championship', 'day' => 5, 'ranks' => null],
            ]],
        ['name' => 'Futsal', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::ReleasedToday,
            'sessions' => [[2, '11:00', null, 'Covered Area 1', null], [3, '11:00', null, 'Covered Area 1', null]],
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 4, 'CHS' => 5]],
        ['name' => 'Labay Tunga', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::AwaitingRelease,
            'sessions' => [[3, '09:00', null, 'Tennis Court', null]],
            'ranks' => ['SHS' => 1, 'CHS' => 2, 'CEAT' => 3, 'BC' => 4, 'CEAS' => 5]],
        ['name' => 'Luksong Tinik', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::AwaitingRelease,
            'sessions' => [[3, '14:00', null, 'Tennis Court', null]],
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'BC' => 3, 'CHS' => 4, 'CEAT' => 5]],
        ['name' => 'Campus Patrol', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::UnderReview,
            'sessions' => [[3, '17:10', null, 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['CEAT' => 1, 'CEAS' => 2, 'CHS' => 3, 'SHS' => 4, 'BC' => 5]],
        ['name' => 'Tanghal Tula', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Submitted,
            'sessions' => [[3, '18:20', null, 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['CHS' => 1, 'BC' => 2, 'CEAS' => 3, 'CEAT' => 4, 'SHS' => 5]],
        ['name' => 'Dramatic Skit', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Submitted,
            'sessions' => [[3, '16:30', '21:30', 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['BC' => 1, 'SHS' => 2, 'CHS' => 3, 'CEAS' => 4, 'CEAT' => 5]],
        ['name' => 'Sabayang Pagbigkas', 'category' => 'academic', 'scored' => true, 'judged' => true, 'outcome' => DemoOutcome::JudgingInProgress,
            'sessions' => [[3, '19:00', null, 'Covered Area 1', 'Academic and Literary Night']],
            'ranks' => ['SHS' => 1, 'CEAT' => 2, 'BC' => 3, 'CHS' => 4, 'CEAS' => 5]],
        ['name' => 'Ballroom Dancing', 'category' => 'socio-cultural', 'scored' => true, 'judged' => true, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[3, '19:00', null, 'Covered Area 2', 'All couples on the floor at once']],
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'SHS' => 3, 'CEAS' => 4, 'BC' => 5]],
        ['name' => 'Basketball (Men)', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[1, '10:00', null, 'Covered Area 1', null], [2, '08:00', null, 'Covered Area 1', null], [3, '08:00', null, 'Covered Area 1', null], [5, '08:00', null, 'Covered Area 1', null]],
            'ranks' => ['CEAT' => 1, 'BC' => 2, 'CEAS' => 3, 'CHS' => 4, 'SHS' => 5]],
        ['name' => 'Basketball (Women)', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[1, '10:00', null, 'Covered Area 1', null], [2, '08:00', null, 'Covered Area 1', null], [3, '08:00', null, 'Covered Area 1', null], [5, '08:00', null, 'Covered Area 1', null]],
            'ranks' => ['CHS' => 1, 'CEAS' => 2, 'SHS' => 3, 'BC' => 4, 'CEAT' => 5]],
        ['name' => 'Volleyball (Men)', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '09:00', null, 'Covered Area 2', null], [3, '09:00', null, 'Covered Area 2', null], [4, '09:00', null, 'Covered Area 2', null], [5, '09:00', null, 'Covered Area 2', null]],
            'ranks' => ['SHS' => 1, 'BC' => 2, 'CHS' => 3, 'CEAT' => 4, 'CEAS' => 5]],
        ['name' => 'Volleyball (Women)', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '09:00', null, 'Covered Area 2', null], [3, '09:00', null, 'Covered Area 2', null], [4, '09:00', null, 'Covered Area 2', null], [5, '09:00', null, 'Covered Area 2', null]],
            'ranks' => ['CEAS' => 1, 'CEAT' => 2, 'BC' => 3, 'SHS' => 4, 'CHS' => 5]],
        ['name' => 'Softball', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '08:00', null, 'Open Field', null], [3, '08:00', null, 'Open Field', null], [4, '08:00', null, 'Open Field', null], [5, '08:00', null, 'Open Field', null]],
            'ranks' => ['BC' => 1, 'CHS' => 2, 'CEAS' => 3, 'CEAT' => 4, 'SHS' => 5]],
        ['name' => 'Soccer', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '15:00', null, 'Open Field', null], [3, '15:00', null, 'Open Field', null], [4, '15:00', null, 'Open Field', null], [5, '15:00', null, 'Open Field', null]],
            'ranks' => ['CEAT' => 1, 'SHS' => 2, 'CEAS' => 3, 'BC' => 4, 'CHS' => 5]],
        ['name' => 'Badminton', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[3, '08:00', null, 'Takraw Court', null], [4, '08:00', null, 'Takraw Court', null]],
            'ranks' => ['CHS' => 1, 'SHS' => 2, 'CEAT' => 3, 'CEAS' => 4, 'BC' => 5]],
        ['name' => 'Short Film Making', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[1, '07:00', null, 'NDDU Grounds', 'Shooting'], [2, '07:00', null, 'LS 409', 'Editing'], [4, '13:00', null, 'LS 411', 'Judging']],
            'ranks' => ['SHS' => 1, 'CEAS' => 2, 'CEAT' => 3, 'CHS' => 4, 'BC' => 5]],
        ['name' => 'Lathalain', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '09:00', null, 'LS 411', null], [4, '13:00', null, 'LS 409', 'Judging']],
            'ranks' => ['CEAS' => 1, 'BC' => 2, 'CHS' => 3, 'SHS' => 4, 'CEAT' => 5]],
        ['name' => 'Trailer Making: Drama Parody', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[2, '07:30', '13:30', 'NDDU Grounds', 'Shooting'], [2, '14:30', '19:30', 'LS 409', 'Editing'], [3, '16:30', '21:30', 'Covered Area 1', 'Premiere'], [4, '13:30', '15:30', 'LS 409', 'Judging']],
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'SHS' => 3, 'BC' => 4, 'CEAS' => 5]],
        ['name' => 'Hiyas ng NDDU', 'category' => 'hiyas', 'scored' => true, 'judged' => true, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[1, '13:00', null, 'Conference Room C', 'Closed-Door Interview'], [2, '13:00', null, 'Auditorium', 'Talent Show'], [4, '16:30', null, 'Covered Area 1', 'Coronation Night']],
            'ranks' => ['BC' => 1, 'CHS' => 2, 'CEAT' => 3, 'SHS' => 4, 'CEAS' => 5]],
        ['name' => 'Likas Teatro Play', 'category' => 'partner-clubs', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[4, '08:00', '17:00', 'Auditorium', null]]],
        ['name' => 'Chess', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '08:00', null, 'Library', null]],
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'CEAT' => 3, 'BC' => 4, 'CHS' => 5]],
        ['name' => 'Lato-Lato', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '09:00', null, 'Tennis Court', null]],
            'ranks' => ['BC' => 1, 'CEAT' => 2, 'CHS' => 3, 'CEAS' => 4, 'SHS' => 5]],
        ['name' => 'Patintero', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '10:00', null, 'Tennis Court', null]],
            'ranks' => ['CHS' => 1, 'BC' => 2, 'SHS' => 3, 'CEAT' => 4, 'CEAS' => 5]],
        ['name' => 'Tug of War', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '14:00', null, 'Open Field', null]],
            'ranks' => ['CEAT' => 1, 'CEAS' => 2, 'BC' => 3, 'SHS' => 4, 'CHS' => 5]],
        ['name' => 'Valorant', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '09:00', '16:00', 'Fitness Center', null]],
            'ranks' => ['SHS' => 1, 'CEAS' => 2, 'CHS' => 3, 'BC' => 4, 'CEAT' => 5]],
        ['name' => 'Extemporaneous Speaking', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '07:30', '09:30', 'Auditorium', null]],
            'ranks' => ['CHS' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 4, 'BC' => 5]],
        ['name' => 'Editorial Writing', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '09:30', '11:30', 'LS 409', null], [4, '13:30', '15:30', 'LS 411', 'Judging']],
            'ranks' => ['BC' => 1, 'SHS' => 2, 'CEAS' => 3, 'CHS' => 4, 'CEAT' => 5]],
        ['name' => 'Editorial Cartooning', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '09:30', '11:30', 'LS 411', null], [4, '13:30', '15:30', 'LS 411', 'Judging']],
            'ranks' => ['CEAT' => 1, 'BC' => 2, 'SHS' => 3, 'CEAS' => 4, 'CHS' => 5]],
        ['name' => 'Quiz Bowl', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[4, '13:30', '17:30', 'Auditorium', null]],
            'ranks' => ['CEAS' => 1, 'CHS' => 2, 'BC' => 3, 'CEAT' => 4, 'SHS' => 5]],
        ['name' => 'Sepak Takraw', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[5, '08:00', null, 'Takraw Court', null]],
            'ranks' => ['SHS' => 1, 'BC' => 2, 'CEAT' => 3, 'CHS' => 4, 'CEAS' => 5]],
        ['name' => 'Talumpati', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[5, '13:00', null, 'Auditorium', null]],
            'ranks' => ['CHS' => 1, 'CEAS' => 2, 'SHS' => 3, 'CEAT' => 4, 'BC' => 5]],
        ['name' => 'Chinese Garter', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[5, '13:00', null, 'Open Field', null]],
            'ranks' => ['CEAT' => 1, 'CHS' => 2, 'BC' => 3, 'SHS' => 4, 'CEAS' => 5]],
        ['name' => 'Bagoongay', 'category' => 'sports', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[5, '13:30', null, 'Open Field', null]],
            'ranks' => ['BC' => 1, 'CEAS' => 2, 'CEAT' => 3, 'CHS' => 4, 'SHS' => 5]],
        ['name' => 'Tagisan ng Talino', 'category' => 'academic', 'scored' => true, 'judged' => false, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[5, '15:00', null, 'Auditorium', null]],
            'ranks' => ['SHS' => 1, 'CEAT' => 2, 'CHS' => 3, 'BC' => 4, 'CEAS' => 5]],
        ['name' => 'Battle of the Bands', 'category' => 'socio-cultural', 'scored' => true, 'judged' => true, 'outcome' => DemoOutcome::Scheduled,
            'sessions' => [[5, '17:30', null, 'Covered Area 1', null]],
            'ranks' => ['CEAS' => 1, 'SHS' => 2, 'BC' => 3, 'CHS' => 4, 'CEAT' => 5]],
        ['name' => 'Closing Ceremony', 'category' => 'socio-cultural', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[5, '17:30', null, 'Covered Area 1', null]]],
        ['name' => 'Awarding', 'category' => 'socio-cultural', 'scored' => false, 'judged' => false, 'outcome' => DemoOutcome::NotScored,
            'sessions' => [[5, '17:30', null, 'Covered Area 1', null]]],
    ];

    /**
     * @return list<DemoEventSpec>
     */
    public static function events(): array
    {
        $events = [];

        foreach (self::EVENTS as $index => $row) {
            $events[] = DemoEventSpec::fromRow($index, $row);
        }

        return $events;
    }
}

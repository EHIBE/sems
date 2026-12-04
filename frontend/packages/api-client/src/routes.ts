import { logout } from './generated/routes/api/auth';
import { login as judgeLogin } from './generated/routes/api/auth/judge';
import { login as volunteerLogin } from './generated/routes/api/auth/volunteer';
import { health, me } from './generated/routes/api';
import { password as changePassword } from './generated/routes/api/me';
import { show as showAttachment } from './generated/routes/api/attachments';
import { assignments as judgeAssignments } from './generated/routes/api/judge';
import { standings as publicStandings } from './generated/routes/api/public';
import { standings as boardStandings } from './generated/routes/board';
import {
    lock as judgeLockRound,
    myScores as judgeMyScores,
    show as judgeRound,
} from './generated/routes/api/judge/rounds';
import { update as judgeSaveScores } from './generated/routes/api/judge/rounds/scores';
import { assignments } from './generated/routes/api/volunteer';
import { show as showPushKey } from './generated/routes/api/volunteer/push-key';
import {
    destroy as unsubscribePush,
    store as subscribePush,
} from './generated/routes/api/volunteer/push-subscriptions';
import { show as showVolunteerEvent } from './generated/routes/api/volunteer/events';
import { store as reportForfeit } from './generated/routes/api/volunteer/forfeit-reports';
import { store as attachForfeitPhoto } from './generated/routes/api/volunteer/forfeit-reports/attachments';
import {
    index as resultHistory,
    store as submitResult,
    update as editResult,
} from './generated/routes/api/volunteer/results';
import { store as attachResultPhoto } from './generated/routes/api/volunteer/results/attachments';
import { show as showPrivacyNotice } from './generated/routes/privacy-notice';
import { show as showBranding } from './generated/routes/branding';
import { show as showMaintenanceBanner } from './generated/routes/maintenance-banner';

export const routes = {
    volunteerLogin,
    judgeLogin,
    logout,
    me,
    changePassword,
    assignments,
    showPushKey,
    subscribePush,
    unsubscribePush,
    showVolunteerEvent,
    submitResult,
    editResult,
    attachResultPhoto,
    reportForfeit,
    attachForfeitPhoto,
    resultHistory,
    showAttachment,
    showPrivacyNotice,
    showBranding,
    showMaintenanceBanner,
    judgeAssignments,
    judgeRound,
    judgeSaveScores,
    judgeLockRound,
    judgeMyScores,
    publicStandings,
    boardStandings,
    health,
} as const;

export type Routes = typeof routes;

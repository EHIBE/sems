## Accounts

Tests for staff and volunteer accounts: sign-in, the password change at first sign-in, deactivation and the end of every session and token it causes, the idle timeout, and which panel each role may open. They live in app/Features/Accounts/Tests.

Table: Test cases in the Accounts area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-ACC-001 | Rotates the remember token when it ends every session so that a stored remember cookie stops working |  | `AccountAccessRevokerTest` |
| TC-ACC-002 | Keeps the remember token when the sessions are left alone |  | `AccountAccessRevokerTest` |
| TC-ACC-003 | Places every account page in the accounts navigation group with its own sort |  | `AccountsPanelPolishTest` |
| TC-ACC-004 | Shows the staff user form as an identity section and an access section | Yes | `AccountsPanelPolishTest` |
| TC-ACC-005 | Explains on the edit form that the username is fixed |  | `AccountsPanelPolishTest` |
| TC-ACC-006 | Shows a role badge with its label and an empty-safe active column in the staff table |  | `AccountsPanelPolishTest` |
| TC-ACC-007 | Keeps the username and created columns toggleable and hidden by default |  | `AccountsPanelPolishTest` |
| TC-ACC-008 | Colours and marks each staff role in one place |  | `AccountsPanelPolishTest` |
| TC-ACC-009 | Shows the volunteer form as an identity section and an assignment section |  | `AccountsPanelPolishTest` |
| TC-ACC-010 | Shows the empty state of the volunteer list with a create action for the officer |  | `AccountsPanelPolishTest` |
| TC-ACC-011 | Hides the create action of the volunteer empty state from a read-only role |  | `AccountsPanelPolishTest` |
| TC-ACC-012 | Shows a department placeholder for a volunteer without one |  | `AccountsPanelPolishTest` |
| TC-ACC-013 | Shows the change password form as two sections on every panel | Yes | `AccountsPanelPolishTest` |
| TC-ACC-014 | Keeps the change password pages in the accounts group on every panel |  | `AccountsPanelPolishTest` |
| TC-ACC-015 | Lets any account change its own password and keeps its sessions | Yes | `ChangePasswordActionTest` |
| TC-ACC-016 | Revokes all tokens when no token is kept and all but the kept one otherwise |  | `ChangePasswordActionTest` |
| TC-ACC-017 | Refuses an actor that is not a signed-in user | Yes | `ChangePasswordActionTest` |
| TC-ACC-018 | Changes nothing when the current password is wrong |  | `ChangePasswordActionTest` |
| TC-ACC-019 | Changes the password, clears the flag and revokes every other token |  | `ChangePasswordApiTest` |
| TC-ACC-020 | Lets the volunteer sign in with the new password only |  | `ChangePasswordApiTest` |
| TC-ACC-021 | Refuses a wrong current password without changing anything |  | `ChangePasswordApiTest` |
| TC-ACC-022 | Refuses a new password that equals the current one |  | `ChangePasswordApiTest` |
| TC-ACC-023 | Applies the configured password rule to the new password |  | `ChangePasswordApiTest` |
| TC-ACC-024 | Rejects missing, non-string and oversized input | Yes | `ChangePasswordApiTest` |
| TC-ACC-025 | Requires a volunteer token |  | `ChangePasswordApiTest` |
| TC-ACC-026 | Records the change in the audit log without any password |  | `ChangePasswordApiTest` |
| TC-ACC-027 | Ends every other web session of the account and keeps the one that made the change |  | `ChangePasswordSessionsTest` |
| TC-ACC-028 | Leaves the web sessions alone when the change did not come from a web session |  | `ChangePasswordSessionsTest` |
| TC-ACC-029 | Lets a jpg administrator create a staff account for every staff role | Yes | `CreateStaffUserActionTest` |
| TC-ACC-030 | Generates a different password that meets the production password rule each time |  | `CreateStaffUserActionTest` |
| TC-ACC-031 | Lets the console bootstrap the first administrator as the system actor |  | `CreateStaffUserActionTest` |
| TC-ACC-032 | Refuses every role except the jpg administrator and audits the denial | Yes | `CreateStaffUserActionTest` |
| TC-ACC-033 | Refuses a judge actor |  | `CreateStaffUserActionTest` |
| TC-ACC-034 | Refuses the volunteer role for a staff account |  | `CreateStaffUserActionTest` |
| TC-ACC-035 | Rejects invalid staff details | Yes | `CreateStaffUserActionTest` |
| TC-ACC-036 | Treats a username and email that differ only by case as the same | Yes | `CreateStaffUserActionTest` |
| TC-ACC-037 | Stores the username and email in their normalised form |  | `CreateStaffUserActionTest` |
| TC-ACC-038 | Writes one audit row without any password and links it to the new account |  | `CreateStaffUserActionTest` |
| TC-ACC-039 | Creates no account when the audit row cannot be written |  | `CreateStaffUserActionTest` |
| TC-ACC-040 | Creates the first administrator without any signed-in user and prints the password once |  | `CreateStaffUserCommandTest` |
| TC-ACC-041 | Can create two administrators so one lockout does not stop the event |  | `CreateStaffUserCommandTest` |
| TC-ACC-042 | Creates every staff role | Yes | `CreateStaffUserCommandTest` |
| TC-ACC-043 | Records the creation as the system actor and keeps the password out of the audit log |  | `CreateStaffUserCommandTest` |
| TC-ACC-044 | Refuses a role that is not a staff role | Yes | `CreateStaffUserCommandTest` |
| TC-ACC-045 | Reports validation problems and creates nothing | Yes | `CreateStaffUserCommandTest` |
| TC-ACC-046 | Lets the ssg officer and the jpg administrator create a volunteer account | Yes | `CreateVolunteerActionTest` |
| TC-ACC-047 | Creates a volunteer without a department |  | `CreateVolunteerActionTest` |
| TC-ACC-048 | Lets another feature or a seeder create a volunteer as the system actor |  | `CreateVolunteerActionTest` |
| TC-ACC-049 | Refuses the roles that may not manage volunteers and audits the denial | Yes | `CreateVolunteerActionTest` |
| TC-ACC-050 | Rejects a department that does not exist |  | `CreateVolunteerActionTest` |
| TC-ACC-051 | Rejects invalid volunteer details | Yes | `CreateVolunteerActionTest` |
| TC-ACC-052 | Refuses a username already used by a staff account or a volunteer |  | `CreateVolunteerActionTest` |
| TC-ACC-053 | Stores an optional email only when one is given |  | `CreateVolunteerActionTest` |
| TC-ACC-054 | Writes one audit row without any password |  | `CreateVolunteerActionTest` |
| TC-ACC-055 | Deactivates a volunteer and ends every token and session at once | Yes | `DeactivateAccountActionTest` |
| TC-ACC-056 | Lets a jpg administrator deactivate a staff account and closes the panel to it |  | `DeactivateAccountActionTest` |
| TC-ACC-057 | Records the deactivation with the reason |  | `DeactivateAccountActionTest` |
| TC-ACC-058 | Refuses the roles that may not deactivate the account and audits the denial | Yes | `DeactivateAccountActionTest` |
| TC-ACC-059 | Refuses to deactivate the own account |  | `DeactivateAccountActionTest` |
| TC-ACC-060 | Does nothing for an account that is already inactive |  | `DeactivateAccountActionTest` |
| TC-ACC-061 | Does not find an account that does not exist |  | `DeactivateAccountActionTest` |
| TC-ACC-062 | Keeps the account active when the audit row cannot be written |  | `DeactivateAccountActionTest` |
| TC-ACC-063 | Reactivates an inactive account so the volunteer can sign in again | Yes | `DeactivateAccountActionTest` |
| TC-ACC-064 | Refuses reactivation by roles that may not manage the account | Yes | `DeactivateAccountActionTest` |
| TC-ACC-065 | Does nothing when the account is already active |  | `DeactivateAccountActionTest` |
| TC-ACC-066 | Uses the SEMS login page on every panel | Yes | `SemsLoginTest` |
| TC-ACC-067 | Shows a guest the SEMS lockup, the organisation logo and the purpose of the panel | Yes | `SemsLoginTest` |
| TC-ACC-068 | Signs in an active user of the panel | Yes | `SemsLoginTest` |
| TC-ACC-069 | Answers a wrong password and an unknown email with the same message |  | `SemsLoginTest` |
| TC-ACC-070 | Refuses an inactive account and an account of another panel with the same message | Yes | `SemsLoginTest` |
| TC-ACC-071 | Throttles after five attempts and does not sign in on the sixth |  | `SemsLoginTest` |
| TC-ACC-072 | Shows the privacy notice as escaped text with its line breaks kept |  | `SemsLoginTest` |
| TC-ACC-073 | Renders the privacy notice block as exactly this escaped markup |  | `SemsLoginTest` |
| TC-ACC-074 | Hides the privacy notice block when the notice is blank |  | `SemsLoginTest` |
| TC-ACC-075 | Still offers sign in without the notice when the notice cannot be read |  | `SemsLoginTest` |
| TC-ACC-076 | Ends an idle panel session after 120 minutes |  | `IdleTimeoutTest` |
| TC-ACC-077 | Shows the staff users resource to the jpg administrator only | Yes | `JpgUserResourceTest` |
| TC-ACC-078 | Refuses the pages of the resource to every other role | Yes | `JpgUserResourceTest` |
| TC-ACC-079 | Lists staff users and leaves volunteers out |  | `JpgUserResourceTest` |
| TC-ACC-080 | Creates a staff account through the action and shows the password once |  | `JpgUserResourceTest` |
| TC-ACC-081 | Validates the create form and shows action errors on the right fields |  | `JpgUserResourceTest` |
| TC-ACC-082 | Offers the four staff roles and not the volunteer role |  | `JpgUserResourceTest` |
| TC-ACC-083 | Edits the name, email and role of a staff account but never the username |  | `JpgUserResourceTest` |
| TC-ACC-084 | Never puts the password hash or tokens into the edit form state |  | `JpgUserResourceTest` |
| TC-ACC-085 | Refuses to change the own role of the administrator |  | `JpgUserResourceTest` |
| TC-ACC-086 | Does not open a volunteer in the staff resource |  | `JpgUserResourceTest` |
| TC-ACC-087 | Deactivates and reactivates a staff account from the table |  | `JpgUserResourceTest` |
| TC-ACC-088 | Does not let the administrator deactivate their own account from the table |  | `JpgUserResourceTest` |
| TC-ACC-089 | Resets a staff password from the table and shows the new password once |  | `JpgUserResourceTest` |
| TC-ACC-090 | Has no bulk actions and no delete action |  | `JpgUserResourceTest` |
| TC-ACC-091 | Issues a volunteer token that expires after 14 days and returns the profile |  | `LoginVolunteerTest` |
| TC-ACC-092 | Returns a token that authenticates the volunteer on the next call |  | `LoginVolunteerTest` |
| TC-ACC-093 | Never exposes the password hash or any other user field in the login response |  | `LoginVolunteerTest` |
| TC-ACC-094 | Lets a volunteer who must change the password sign in |  | `LoginVolunteerTest` |
| TC-ACC-095 | Keeps earlier tokens of the same volunteer valid when another device signs in |  | `LoginVolunteerTest` |
| TC-ACC-096 | Answers every failed login with the same generic problem document | Yes | `LoginVolunteerTest` |
| TC-ACC-097 | Records a failed login with the reason and without the password |  | `LoginVolunteerTest` |
| TC-ACC-098 | Spends one password hash on an unknown username like on a known one |  | `LoginVolunteerTest` |
| TC-ACC-099 | Refuses the sixth login attempt in a minute with a rate limit problem |  | `LoginVolunteerTest` |
| TC-ACC-100 | Counts the attempts of one username across addresses |  | `LoginVolunteerTest` |
| TC-ACC-101 | Rejects a login without a username or password as a validation problem |  | `LoginVolunteerTest` |
| TC-ACC-102 | Rejects a username or password that is not a string |  | `LoginVolunteerTest` |
| TC-ACC-103 | Revokes the token that made the call and keeps the other tokens of the volunteer |  | `LogoutTest` |
| TC-ACC-104 | Answers a second logout with the same token as unauthenticated |  | `LogoutTest` |
| TC-ACC-105 | Requires a token |  | `LogoutTest` |
| TC-ACC-106 | Lets a volunteer who must still change the password sign out |  | `LogoutTest` |
| TC-ACC-107 | Lets a user into the panel of their role only, and only while active | Yes | `PanelAccessTest` |
| TC-ACC-108 | Shows a volunteer a 403 page on every panel | Yes | `PanelAccessTest` |
| TC-ACC-109 | Closes the panels of the other roles to a staff user | Yes | `PanelAccessTest` |
| TC-ACC-110 | Closes a panel to a deactivated staff user |  | `PanelAccessTest` |
| TC-ACC-111 | Lets an active staff user open the panel of their role | Yes | `PanelAccessTest` |
| TC-ACC-112 | Blocks every other authenticated route until the password is changed |  | `PasswordChangeGateTest` |
| TC-ACC-113 | Lets the volunteer read the profile, change the password and sign out |  | `PasswordChangeGateTest` |
| TC-ACC-114 | Does not block a volunteer who already changed the password |  | `PasswordChangeGateTest` |
| TC-ACC-115 | Returns the profile, department and abilities of the token holder |  | `ProfileTest` |
| TC-ACC-116 | Returns a null department for a volunteer without one |  | `ProfileTest` |
| TC-ACC-117 | Reports that the password must be changed |  | `ProfileTest` |
| TC-ACC-118 | Never exposes the email, password hash or remember token |  | `ProfileTest` |
| TC-ACC-119 | Answers a request without a token with an unauthenticated problem |  | `ProfileTest` |
| TC-ACC-120 | Answers a malformed or unknown token with an unauthenticated problem | Yes | `ProfileTest` |
| TC-ACC-121 | Refuses an expired token |  | `ProfileTest` |
| TC-ACC-122 | Refuses the token of a soft-deleted account |  | `ProfileTest` |
| TC-ACC-123 | Binds the three query contracts to their eloquent implementations |  | `QueryContractsTest` |
| TC-ACC-124 | Lists the active users of a role by id and leaves out inactive, deleted and other roles |  | `QueryContractsTest` |
| TC-ACC-125 | Lists the active volunteers by name without staff, inactive or deleted accounts |  | `QueryContractsTest` |
| TC-ACC-126 | Finds one volunteer, including an inactive one, and nobody else |  | `QueryContractsTest` |
| TC-ACC-127 | Looks volunteers up by id keyed by id in one query |  | `QueryContractsTest` |
| TC-ACC-128 | Returns the actor data of an account, including a deactivated or deleted one |  | `QueryContractsTest` |
| TC-ACC-129 | Looks actors up by id keyed by id in one query and skips unknown ids |  | `QueryContractsTest` |
| TC-ACC-130 | Resets a volunteer password so only the new one works, and ends every token and session | Yes | `ResetPasswordActionsTest` |
| TC-ACC-131 | Lets only a jpg administrator reset a staff password |  | `ResetPasswordActionsTest` |
| TC-ACC-132 | Refuses a staff password reset by every role except the jpg administrator | Yes | `ResetPasswordActionsTest` |
| TC-ACC-133 | Refuses a volunteer password reset by the roles that may not manage volunteers | Yes | `ResetPasswordActionsTest` |
| TC-ACC-134 | Keeps each reset action to its own kind of account |  | `ResetPasswordActionsTest` |
| TC-ACC-135 | Records the reset with the reason and never the password |  | `ResetPasswordActionsTest` |
| TC-ACC-136 | Issues a different password on every reset |  | `ResetPasswordActionsTest` |
| TC-ACC-137 | Shows the volunteer resource to the roles that may read volunteer accounts | Yes | `SsgVolunteerResourceTest` |
| TC-ACC-138 | Refuses the pages of the resource to the roles without access | Yes | `SsgVolunteerResourceTest` |
| TC-ACC-139 | Lets the coa member read the list but not create or edit |  | `SsgVolunteerResourceTest` |
| TC-ACC-140 | Lists volunteers with their department and leaves staff out |  | `SsgVolunteerResourceTest` |
| TC-ACC-141 | Creates a volunteer through the action and shows the password once |  | `SsgVolunteerResourceTest` |
| TC-ACC-142 | Creates a volunteer without a department |  | `SsgVolunteerResourceTest` |
| TC-ACC-143 | Validates the create form and maps action errors to the fields |  | `SsgVolunteerResourceTest` |
| TC-ACC-144 | Offers the departments of the directory and refuses an unknown one |  | `SsgVolunteerResourceTest` |
| TC-ACC-145 | Edits the name, username and department of a volunteer |  | `SsgVolunteerResourceTest` |
| TC-ACC-146 | Never puts the password hash or tokens into the edit form state |  | `SsgVolunteerResourceTest` |
| TC-ACC-147 | Does not open a staff account in the volunteer resource |  | `SsgVolunteerResourceTest` |
| TC-ACC-148 | Deactivates and reactivates a volunteer from the table |  | `SsgVolunteerResourceTest` |
| TC-ACC-149 | Resets a volunteer password from the table and shows the new password once |  | `SsgVolunteerResourceTest` |
| TC-ACC-150 | Hides every write action from the coa member |  | `SsgVolunteerResourceTest` |
| TC-ACC-151 | Stops a forged table action of the coa member and keeps the account active | Yes | `SsgVolunteerResourceTest` |
| TC-ACC-152 | Cannot reach a staff account through a forged table action |  | `SsgVolunteerResourceTest` |
| TC-ACC-153 | Opens the change password page of the panel for its own role only | Yes | `StaffChangePasswordPageTest` |
| TC-ACC-154 | Changes the own password through the action, clears the flag and keeps the session valid | Yes | `StaffChangePasswordPageTest` |
| TC-ACC-155 | Shows errors on the right fields and changes nothing | Yes | `StaffChangePasswordPageTest` |
| TC-ACC-156 | Applies the configured password rule to the new password |  | `StaffChangePasswordPageTest` |
| TC-ACC-157 | Sends a staff user who must change the password to the change password page |  | `StaffChangePasswordPageTest` |
| TC-ACC-158 | Lets a staff user who already changed the password through |  | `StaffChangePasswordPageTest` |
| TC-ACC-159 | Lets the sign out and the page requests of the form pass while the password is pending |  | `StaffChangePasswordPageTest` |
| TC-ACC-160 | Lets a jpg administrator edit the name, email and role of a staff account |  | `UpdateStaffUserActionTest` |
| TC-ACC-161 | Records the changed fields before and after |  | `UpdateStaffUserActionTest` |
| TC-ACC-162 | Ends the sessions and tokens of an account whose role changes |  | `UpdateStaffUserActionTest` |
| TC-ACC-163 | Keeps the sessions of an account whose role stays the same |  | `UpdateStaffUserActionTest` |
| TC-ACC-164 | Writes nothing when nothing changes |  | `UpdateStaffUserActionTest` |
| TC-ACC-165 | Lets an administrator rename themself but not change their own role |  | `UpdateStaffUserActionTest` |
| TC-ACC-166 | Refuses every other role and audits the denial | Yes | `UpdateStaffUserActionTest` |
| TC-ACC-167 | Does not find a volunteer through the staff action |  | `UpdateStaffUserActionTest` |
| TC-ACC-168 | Refuses the volunteer role for a staff account |  | `UpdateStaffUserActionTest` |
| TC-ACC-169 | Rejects an email used by another account but accepts the own email |  | `UpdateStaffUserActionTest` |
| TC-ACC-170 | Rejects invalid names and emails | Yes | `UpdateStaffUserActionTest` |
| TC-ACC-171 | Lets the ssg officer and the jpg administrator edit a volunteer | Yes | `UpdateVolunteerActionTest` |
| TC-ACC-172 | Records the changed fields before and after |  | `UpdateVolunteerActionTest` |
| TC-ACC-173 | Keeps the sign-in of a volunteer whose details change |  | `UpdateVolunteerActionTest` |
| TC-ACC-174 | Can remove the department of a volunteer |  | `UpdateVolunteerActionTest` |
| TC-ACC-175 | Writes nothing when nothing changes |  | `UpdateVolunteerActionTest` |
| TC-ACC-176 | Refuses the roles that may not manage volunteers and audits the denial | Yes | `UpdateVolunteerActionTest` |
| TC-ACC-177 | Does not find a staff account through the volunteer action |  | `UpdateVolunteerActionTest` |
| TC-ACC-178 | Rejects a department that does not exist, a taken username and a bad name | Yes | `UpdateVolunteerActionTest` |
| TC-ACC-179 | Accepts the volunteer own username |  | `UpdateVolunteerActionTest` |
| TC-ACC-180 | Allows an ability to the roles the access matrix names and to nobody else | Yes | `UserPolicyTest` |
| TC-ACC-181 | Lets a volunteer read only their own account |  | `UserPolicyTest` |
| TC-ACC-182 | Lets every account change only its own password | Yes | `UserPolicyTest` |
| TC-ACC-183 | Treats an actor snapshot like the signed-in account |  | `UserPolicyTest` |
| TC-ACC-184 | Lets the system actor create accounts and nothing else |  | `UserPolicyTest` |
| TC-ACC-185 | Gives a judge actor no account abilities, even when the judge id equals a user id |  | `UserPolicyTest` |
| TC-ACC-186 | Is registered with the jpg panel only |  | `UsersByRoleWidgetTest` |
| TC-ACC-187 | Is visible to the jpg administrator only | Yes | `UsersByRoleWidgetTest` |
| TC-ACC-188 | Shows no figures to a role that may not see them even when the component is forced | Yes | `UsersByRoleWidgetTest` |
| TC-ACC-189 | Counts the accounts of every role and the inactive ones |  | `UsersByRoleWidgetTest` |
| TC-ACC-190 | Counts the accounts by role in one place |  | `UsersByRoleWidgetTest` |
| TC-ACC-191 | Links the staff role tiles to the filtered staff list and leaves the volunteer tile unlinked |  | `UsersByRoleWidgetTest` |
| TC-ACC-192 | Shows a calm state when every account can sign in |  | `UsersByRoleWidgetTest` |
| TC-ACC-193 | Exposes no personal data in the rendered widget |  | `UsersByRoleWidgetTest` |
| TC-ACC-194 | Normalises a username to trimmed lowercase | Yes | `AccountRulesTest` |
| TC-ACC-195 | Normalises an email to trimmed lowercase |  | `AccountRulesTest` |
| TC-ACC-196 | Requires a name, a username and an email for a staff account |  | `AccountRulesTest` |
| TC-ACC-197 | Lets the email be left out for a volunteer |  | `AccountRulesTest` |
| TC-ACC-198 | Generates a password of the fixed length with every character class |  | `PasswordGeneratorTest` |
| TC-ACC-199 | Meets the production password minimum of 12 characters |  | `PasswordGeneratorTest` |
| TC-ACC-200 | Avoids look-alike characters and characters that need escaping on screen |  | `PasswordGeneratorTest` |
| TC-ACC-201 | Never repeats a password across many generations |  | `PasswordGeneratorTest` |
| TC-ACC-202 | Places the guaranteed characters at varying positions |  | `PasswordGeneratorTest` |

## Editions

Tests for the edition: creating, activating, selecting and closing it, the refusal to close while approved results wait for release, the rehearsal edition and its reset command, the tie-break rules, and the overall scoring method with its category weights and its lock after the first approved result.

Table: Test cases in the Editions area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-EDN-001 | Activates a draft real edition and audits the status change |  | `ActivateEditionActionTest` |
| TC-EDN-002 | Lets an SSG officer and a JPG admin activate an edition | Yes | `ActivateEditionActionTest` |
| TC-EDN-003 | Reactivates a closed real edition when no other real edition is active |  | `ActivateEditionActionTest` |
| TC-EDN-004 | Answers an edition that is already active without a second audit row |  | `ActivateEditionActionTest` |
| TC-EDN-005 | Refuses a second active real edition with a version conflict and changes nothing |  | `ActivateEditionActionTest` |
| TC-EDN-006 | Allows a new real edition once the running one is closed |  | `ActivateEditionActionTest` |
| TC-EDN-007 | Turns a lost activation race into the same version conflict through the unique backstop |  | `ActivateEditionActionTest` |
| TC-EDN-008 | Activates rehearsal editions next to a running real edition and next to each other |  | `ActivateEditionActionTest` |
| TC-EDN-009 | Reports an unknown edition as not found without auditing |  | `ActivateEditionActionTest` |
| TC-EDN-010 | Refuses roles that may not manage editions and audits the denied attempt against the edition | Yes | `ActivateEditionActionTest` |
| TC-EDN-011 | Rolls the activation back when the audit row cannot be written |  | `ActivateEditionActionTest` |
| TC-EDN-012 | Closes an active edition and audits the status change |  | `CloseEditionActionTest` |
| TC-EDN-013 | Lets an SSG officer and a JPG admin close an edition | Yes | `CloseEditionActionTest` |
| TC-EDN-014 | Closes a draft edition that was never used |  | `CloseEditionActionTest` |
| TC-EDN-015 | Answers an edition that is already closed without a second audit row |  | `CloseEditionActionTest` |
| TC-EDN-016 | Frees the active real edition slot so the next edition can start |  | `CloseEditionActionTest` |
| TC-EDN-017 | Reports an unknown edition as not found without auditing |  | `CloseEditionActionTest` |
| TC-EDN-018 | Refuses roles that may not manage editions and audits the denied attempt against the edition | Yes | `CloseEditionActionTest` |
| TC-EDN-019 | Rolls the close back when the audit row cannot be written |  | `CloseEditionActionTest` |
| TC-EDN-020 | Refuses to close a real edition while approved results wait for release and changes nothing | Yes | `CloseEditionActionTest` |
| TC-EDN-021 | Closes a real edition once nothing waits for release |  | `CloseEditionActionTest` |
| TC-EDN-022 | Closes a rehearsal edition whatever the guard reports because a rehearsal never publishes |  | `CloseEditionActionTest` |
| TC-EDN-023 | Answers an edition that is already closed without asking the guard |  | `CloseEditionActionTest` |
| TC-EDN-024 | Does not ask the guard for an actor that may not close editions |  | `CloseEditionActionTest` |
| TC-EDN-025 | Creates a draft rehearsal edition and audits it |  | `CreateRehearsalEditionActionTest` |
| TC-EDN-026 | Lets an SSG officer and a JPG admin create a rehearsal edition | Yes | `CreateRehearsalEditionActionTest` |
| TC-EDN-027 | Allows any number of rehearsal editions |  | `CreateRehearsalEditionActionTest` |
| TC-EDN-028 | Applies the same edition rules as a normal save |  | `CreateRehearsalEditionActionTest` |
| TC-EDN-029 | Refuses roles that may not manage editions and audits exactly one denied attempt | Yes | `CreateRehearsalEditionActionTest` |
| TC-EDN-030 | Runs every purger in ascending purge order and audits the reset |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-031 | Lets the system, an SSG officer and a JPG admin reset a rehearsal edition | Yes | `ResetRehearsalEditionActionTest` |
| TC-EDN-032 | Refuses everyone else and audits the attempt without running a purger | Yes | `ResetRehearsalEditionActionTest` |
| TC-EDN-033 | Refuses a judge actor |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-034 | Refuses a real edition and a closed real edition without touching any data | Yes | `ResetRehearsalEditionActionTest` |
| TC-EDN-035 | Reports an unknown edition |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-036 | Rolls the whole reset back when a purger fails, audit included |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-037 | Resolves the tagged purgers of the application from the container |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-038 | Runs what a purger deferred until the commit only after every purger finished |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-039 | Never runs what a purger deferred when a later purger fails and the reset rolls back |  | `ResetRehearsalEditionActionTest` |
| TC-EDN-040 | Creates a real edition as a draft and audits the new values |  | `SaveEditionActionTest` |
| TC-EDN-041 | Creates a rehearsal edition when the input says so |  | `SaveEditionActionTest` |
| TC-EDN-042 | Lets an SSG officer and a JPG admin save an edition | Yes | `SaveEditionActionTest` |
| TC-EDN-043 | Stores the edition name without surrounding blanks |  | `SaveEditionActionTest` |
| TC-EDN-044 | Updates an edition and audits only the changed fields with their previous values |  | `SaveEditionActionTest` |
| TC-EDN-045 | Writes nothing and audits nothing when the input equals the stored values |  | `SaveEditionActionTest` |
| TC-EDN-046 | Keeps the status of an edition when its settings are saved | Yes | `SaveEditionActionTest` |
| TC-EDN-047 | Accepts the boundary values of the release delay | Yes | `SaveEditionActionTest` |
| TC-EDN-048 | Rejects input that breaks a rule, names the field and writes nothing | Yes | `SaveEditionActionTest` |
| TC-EDN-049 | Accepts a one-day edition and a name of exactly 255 characters |  | `SaveEditionActionTest` |
| TC-EDN-050 | Refuses to change the kind of an existing edition | Yes | `SaveEditionActionTest` |
| TC-EDN-051 | Reports an unknown edition as not found without auditing |  | `SaveEditionActionTest` |
| TC-EDN-052 | Refuses roles that may not manage editions and audits the denied attempt | Yes | `SaveEditionActionTest` |
| TC-EDN-053 | Refuses an update by a role outside the policy, keeps the stored values and audits the denial against the edition |  | `SaveEditionActionTest` |
| TC-EDN-054 | Rolls the new edition back when the audit row cannot be written |  | `SaveEditionActionTest` |
| TC-EDN-055 | Rolls an update back when the audit row cannot be written |  | `SaveEditionActionTest` |
| TC-EDN-056 | Switches an edition to percentage-based scoring, stores the weights and audits before and after |  | `SaveOverallScoringActionTest` |
| TC-EDN-057 | Recomputes the official and projected standings in the same save |  | `SaveOverallScoringActionTest` |
| TC-EDN-058 | Switches back to accumulated points and drops the weights |  | `SaveOverallScoringActionTest` |
| TC-EDN-059 | Writes nothing when the same method and weights are saved again |  | `SaveOverallScoringActionTest` |
| TC-EDN-060 | Refuses weights that break a rule | Yes | `SaveOverallScoringActionTest` |
| TC-EDN-061 | Refuses the same category twice |  | `SaveOverallScoringActionTest` |
| TC-EDN-062 | Refuses weights for accumulated points |  | `SaveOverallScoringActionTest` |
| TC-EDN-063 | Locks the method and weights once a result of the edition is approved and audits the refused change |  | `SaveOverallScoringActionTest` |
| TC-EDN-064 | Still accepts an unchanged save after the lock |  | `SaveOverallScoringActionTest` |
| TC-EDN-065 | Refuses every role but an SSG officer and audits the denial | Yes | `SaveOverallScoringActionTest` |
| TC-EDN-066 | Refuses an edition that does not exist |  | `SaveOverallScoringActionTest` |
| TC-EDN-067 | Stores a full ordered list with its event and category parameters and audits before and after |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-068 | Accepts a list that holds only total points |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-069 | Accepts several event ranks and category points rules with different parameters |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-070 | Replaces the whole stored list and keeps the rules of other editions |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-071 | Writes and audits nothing when the list equals the stored one |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-072 | Rejects a list that breaks a rule, names the problem and leaves the stored list and audit log untouched | Yes | `SaveTieBreakRulesActionTest` |
| TC-EDN-073 | Turns an event removed during the save into a validation problem and rolls the list back |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-074 | Reports an unknown edition as not found without auditing |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-075 | Refuses every role outside the tie-break policy, including the JPG admin, and audits the denial | Yes | `SaveTieBreakRulesActionTest` |
| TC-EDN-076 | Rolls the replacement back when the audit row cannot be written |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-077 | Recomputes the official and projected standings when the list changes |  | `SaveTieBreakRulesActionTest` |
| TC-EDN-078 | Stores the selected edition id in the session | Yes | `SelectEditionActionTest` |
| TC-EDN-079 | Replaces an earlier selection and clears it when given no edition |  | `SelectEditionActionTest` |
| TC-EDN-080 | Does not audit a selection, because it changes no stored data |  | `SelectEditionActionTest` |
| TC-EDN-081 | Refuses an edition that does not exist and keeps the earlier selection |  | `SelectEditionActionTest` |
| TC-EDN-082 | Refuses anyone but an SSG officer or a JPG admin, audits the denial and leaves the session alone | Yes | `SelectEditionActionTest` |
| TC-EDN-083 | Refuses to clear the selection for a role outside the policy |  | `SelectEditionActionTest` |
| TC-EDN-084 | Resets the only rehearsal edition when no id is given |  | `ResetRehearsalCommandTest` |
| TC-EDN-085 | Resets the edition named by its id |  | `ResetRehearsalCommandTest` |
| TC-EDN-086 | Asks for the id when several rehearsal editions exist |  | `ResetRehearsalCommandTest` |
| TC-EDN-087 | Reports that there is no rehearsal edition |  | `ResetRehearsalCommandTest` |
| TC-EDN-088 | Refuses a real edition even when it is named |  | `ResetRehearsalCommandTest` |
| TC-EDN-089 | Reports an unknown or malformed id | Yes | `ResetRehearsalCommandTest` |
| TC-EDN-090 | Asks for confirmation and changes nothing when it is declined |  | `ResetRehearsalCommandTest` |
| TC-EDN-091 | Goes ahead when the confirmation is accepted |  | `ResetRehearsalCommandTest` |
| TC-EDN-092 | Gives every edition kind and status a label, a colour and an icon |  | `EditionsPanelPolishTest` |
| TC-EDN-093 | Keeps the stored values of the kind and status enums |  | `EditionsPanelPolishTest` |
| TC-EDN-094 | Colours the status so that active reads as success and closed as danger |  | `EditionsPanelPolishTest` |
| TC-EDN-095 | Places the edition pages in the edition group in a fixed order |  | `EditionsPanelPolishTest` |
| TC-EDN-096 | Organises the edition form into identity, dates and release sections |  | `EditionsPanelPolishTest` |
| TC-EDN-097 | Shows the kind and status of a saved edition in the identity description |  | `EditionsPanelPolishTest` |
| TC-EDN-098 | Renders the kind and status as badges with their enum labels |  | `EditionsPanelPolishTest` |
| TC-EDN-099 | Describes the date range under the edition name |  | `EditionsPanelPolishTest` |
| TC-EDN-100 | Shows the empty state of the edition list with a create action |  | `EditionsPanelPolishTest` |
| TC-EDN-101 | Builds the shared edition fields as the identity, dates and release sections |  | `EditionsPanelPolishTest` |
| TC-EDN-102 | Opens the rehearsal modal with the shared sections for the officer |  | `EditionsPanelPolishTest` |
| TC-EDN-103 | Groups the tie-break page into an always-first section and a rule order section |  | `EditionsPanelPolishTest` |
| TC-EDN-104 | Shows the no edition section on the tie-break page when nothing is selected |  | `EditionsPanelPolishTest` |
| TC-EDN-105 | Registers the edition resource and the tie-break page with the SSG panel only |  | `PanelDiscoveryTest` |
| TC-EDN-106 | Mounts each switcher by class name the way a panel render hook does | Yes | `PanelDiscoveryTest` |
| TC-EDN-107 | Lists the edition navigation entries in the SSG panel |  | `PanelDiscoveryTest` |
| TC-EDN-108 | Opens for the SSG officer with accumulated points chosen by default |  | `OverallScoringPageTest` |
| TC-EDN-109 | Answers a role from another panel with 403 at the SSG panel door | Yes | `OverallScoringPageTest` |
| TC-EDN-110 | Lets only the SSG officer update the overall scoring from the page | Yes | `OverallScoringPageTest` |
| TC-EDN-111 | Saves percentage-based scoring with its weights and audits it |  | `OverallScoringPageTest` |
| TC-EDN-112 | Shows the stored method and weights |  | `OverallScoringPageTest` |
| TC-EDN-113 | Tells the officer weights that do not total 100 are refused and keeps the stored setting |  | `OverallScoringPageTest` |
| TC-EDN-114 | Shows the lock and offers no save once a result of the edition is approved |  | `OverallScoringPageTest` |
| TC-EDN-115 | Refuses a forged save after the lock |  | `OverallScoringPageTest` |
| TC-EDN-116 | Refuses a forged change of the edition the page works on |  | `OverallScoringPageTest` |
| TC-EDN-117 | Says so when there is no active or selected edition and offers no form |  | `OverallScoringPageTest` |
| TC-EDN-118 | Opens for the SSG officer on the active real edition |  | `TieBreakRulesPageTest` |
| TC-EDN-119 | Answers a role from another panel with 403 at the SSG panel door | Yes | `TieBreakRulesPageTest` |
| TC-EDN-120 | Sends a guest to the SSG panel login |  | `TieBreakRulesPageTest` |
| TC-EDN-121 | Opens on the edition the officer selected in the session |  | `TieBreakRulesPageTest` |
| TC-EDN-122 | Lets every staff role mount the page and refuses volunteers | Yes | `TieBreakRulesPageTest` |
| TC-EDN-123 | Lets only the SSG officer update the tie-break rules from the page | Yes | `TieBreakRulesPageTest` |
| TC-EDN-124 | Refuses to mount for a volunteer |  | `TieBreakRulesPageTest` |
| TC-EDN-125 | Says so when there is no active or selected edition and offers no form |  | `TieBreakRulesPageTest` |
| TC-EDN-126 | Does nothing when saving without an edition |  | `TieBreakRulesPageTest` |
| TC-EDN-127 | Shows the stored rules after the fixed total points rule |  | `TieBreakRulesPageTest` |
| TC-EDN-128 | Saves the rules in the order shown, puts total points first and audits it |  | `TieBreakRulesPageTest` |
| TC-EDN-129 | Saves a list with total points only when no other rule is added |  | `TieBreakRulesPageTest` |
| TC-EDN-130 | Requires a type for every added rule and an event or category where the type needs one |  | `TieBreakRulesPageTest` |
| TC-EDN-131 | Tells the officer a repeated rule is refused and keeps the stored list |  | `TieBreakRulesPageTest` |
| TC-EDN-132 | Tells the officer a manual rule that is not last is refused |  | `TieBreakRulesPageTest` |
| TC-EDN-133 | Refuses an event of another edition forged into the form |  | `TieBreakRulesPageTest` |
| TC-EDN-134 | Refuses a total points rule forged below the first position |  | `TieBreakRulesPageTest` |
| TC-EDN-135 | Locks the edition the page edits so a client cannot point it at another edition |  | `TieBreakRulesPageTest` |
| TC-EDN-136 | Saves to the edition the page was opened on even when the session selection changes meanwhile |  | `TieBreakRulesPageTest` |
| TC-EDN-137 | Refuses every role outside the tie-break policy that forges a save, shows no save button and audits the denial | Yes | `TieBreakRulesPageTest` |
| TC-EDN-138 | Shows the save button to the SSG officer |  | `TieBreakRulesPageTest` |
| TC-EDN-139 | Lists editions of both types, newest start first |  | `EditionResourceTest` |
| TC-EDN-140 | Filters the list down to rehearsal editions with the type filter |  | `EditionResourceTest` |
| TC-EDN-141 | Filters the list by status |  | `EditionResourceTest` |
| TC-EDN-142 | Encodes edition names that contain markup |  | `EditionResourceTest` |
| TC-EDN-143 | Creates a real draft edition through the save action and audits it |  | `EditionResourceTest` |
| TC-EDN-144 | Starts the create form with the default release delay |  | `EditionResourceTest` |
| TC-EDN-145 | Keeps a real edition real even when a forged kind is posted with the create form |  | `EditionResourceTest` |
| TC-EDN-146 | Shows a required error for every empty edition field |  | `EditionResourceTest` |
| TC-EDN-147 | Rejects an edition that ends before it starts |  | `EditionResourceTest` |
| TC-EDN-148 | Rejects a release delay or a year outside the stored range | Yes | `EditionResourceTest` |
| TC-EDN-149 | Shows the stored values and the kind and status on the edit form |  | `EditionResourceTest` |
| TC-EDN-150 | Edits an edition through the save action and audits the change |  | `EditionResourceTest` |
| TC-EDN-151 | Keeps the kind and the status of an edition when a forged value is posted with the edit form |  | `EditionResourceTest` |
| TC-EDN-152 | Creates a rehearsal edition from the list page and audits it |  | `EditionResourceTest` |
| TC-EDN-153 | Validates the rehearsal edition form before it reaches the action |  | `EditionResourceTest` |
| TC-EDN-154 | Lets a JPG admin create a rehearsal edition too |  | `EditionResourceTest` |
| TC-EDN-155 | Activates a draft edition from the table and audits it |  | `EditionResourceTest` |
| TC-EDN-156 | Tells the officer a second real edition cannot be activated and changes nothing |  | `EditionResourceTest` |
| TC-EDN-157 | Closes an active edition from the table and audits it |  | `EditionResourceTest` |
| TC-EDN-158 | Tells the officer a real edition with approved results waiting for release cannot be closed and keeps it active |  | `EditionResourceTest` |
| TC-EDN-159 | Shows the waiting results in the close confirmation of a real edition and nothing for a rehearsal edition |  | `EditionResourceTest` |
| TC-EDN-160 | Keeps the plain close confirmation of a real edition when nothing waits for release |  | `EditionResourceTest` |
| TC-EDN-161 | Offers activate only for editions that are not active and close only for editions that are not closed |  | `EditionResourceTest` |
| TC-EDN-162 | Offers no delete action for any edition |  | `EditionResourceTest` |
| TC-EDN-163 | Lets every staff role open the list and only SSG officers and JPG admins create | Yes | `EditionResourceTest` |
| TC-EDN-164 | Shows read-only roles the list without any edition or rehearsal action | Yes | `EditionResourceTest` |
| TC-EDN-165 | Forbids read-only roles from opening the create and edit pages | Yes | `EditionResourceTest` |
| TC-EDN-166 | Keeps an edition unchanged when a read-only role forges the activate action | Yes | `EditionResourceTest` |
| TC-EDN-167 | Creates no rehearsal edition when a read-only role forges the rehearsal action | Yes | `EditionResourceTest` |
| TC-EDN-168 | Forbids volunteers from opening the edition list |  | `EditionResourceTest` |
| TC-EDN-169 | Serves the edition list at the panel url to the SSG officer |  | `EditionResourceTest` |
| TC-EDN-170 | Answers every other panel role with 403 at the SSG panel door | Yes | `EditionResourceTest` |
| TC-EDN-171 | Sends a guest to the SSG panel login |  | `EditionResourceTest` |
| TC-EDN-172 | Lists every edition by name once a rehearsal edition exists | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-173 | Adds the type and status only to editions that share a name | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-174 | Says there is no active edition when none runs | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-175 | Renders nothing but its wrapper while no rehearsal edition exists | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-176 | Renders nothing but its wrapper while the rehearsal visibility flag is off | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-177 | Renders nothing for roles that may not switch editions | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-178 | Renders nothing for a guest | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-179 | Stores the chosen edition in the session and tells the browser to reload | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-180 | Clears the choice when the default option is picked | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-181 | Refuses an edition that does not exist, keeps the earlier choice and resets the list | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-182 | Ignores a choice that is not an edition id | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-183 | Refuses a forged choice from a role outside the policy and audits the denial | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-184 | Starts on the default option when no edition was chosen | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-185 | Starts on the edition the current edition query resolved when it is not the active real one | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-186 | Encodes edition names that contain markup | Yes | `EditionSwitcherComponentTest` |
| TC-EDN-187 | Registers one overview widget with each of the jpg and ssg panels |  | `EditionOverviewWidgetTest` |
| TC-EDN-188 | Is visible to the roles that may view editions and never to a volunteer |  | `EditionOverviewWidgetTest` |
| TC-EDN-189 | Shows nothing of an edition to a volunteer even when the component is forced |  | `EditionOverviewWidgetTest` |
| TC-EDN-190 | Shows the current edition with its status, type, dates and release delay on one line | Yes | `EditionOverviewWidgetTest` |
| TC-EDN-191 | Shows a rehearsal edition without a heading suffix |  | `EditionOverviewWidgetTest` |
| TC-EDN-192 | Says so when no edition can be resolved and still reports the rehearsal edition |  | `EditionOverviewWidgetTest` |
| TC-EDN-193 | Shows the empty state when there is no edition at all |  | `EditionOverviewWidgetTest` |
| TC-EDN-194 | Links the edition name to the edition list in the ssg panel only |  | `EditionOverviewWidgetTest` |
| TC-EDN-195 | Does not poll |  | `EditionOverviewWidgetTest` |
| TC-EDN-196 | Encodes an edition name that contains markup |  | `EditionOverviewWidgetTest` |
| TC-EDN-197 | Reads a stored date as an immutable date at the start of the day | Yes | `DateOnlyTest` |
| TC-EDN-198 | Writes a date or a date time as a plain date string | Yes | `DateOnlyTest` |
| TC-EDN-199 | Refuses values that are not dates |  | `DateOnlyTest` |
| TC-EDN-200 | Allows only one active real edition at the storage level |  | `EditionTest` |
| TC-EDN-201 | Allows any number of draft and closed real editions beside the active one |  | `EditionTest` |
| TC-EDN-202 | Allows any number of active rehearsal editions, with or without an active real edition |  | `EditionTest` |
| TC-EDN-203 | Refuses to make a second real edition active through an update |  | `EditionTest` |
| TC-EDN-204 | Derives the active real slot from the kind and the status | Yes | `EditionTest` |
| TC-EDN-205 | Frees and takes the active real slot when the status moves |  | `EditionTest` |
| TC-EDN-206 | Builds draft real editions by default and applies each factory state |  | `EditionTest` |
| TC-EDN-207 | Stores the dates as plain dates |  | `EditionTest` |
| TC-EDN-208 | Maps every stored field into the edition data object |  | `EditionTest` |
| TC-EDN-209 | Lists the audited values with dates as plain strings |  | `EditionTest` |
| TC-EDN-210 | Does not let a mass assignment set the generated slot or the id | Yes | `EditionTest` |
| TC-EDN-211 | Binds the current edition contract to the Eloquent implementation |  | `EloquentCurrentEditionTest` |
| TC-EDN-212 | Returns the single active real edition when nothing is selected | Yes | `EloquentCurrentEditionTest` |
| TC-EDN-213 | Returns the edition an SSG officer or a JPG admin selected in the session | Yes | `EloquentCurrentEditionTest` |
| TC-EDN-214 | Ignores a selection stored in the session of any other role | Yes | `EloquentCurrentEditionTest` |
| TC-EDN-215 | Ignores a selection when nobody is signed in |  | `EloquentCurrentEditionTest` |
| TC-EDN-216 | Falls back to the active real edition when the selected edition no longer exists |  | `EloquentCurrentEditionTest` |
| TC-EDN-217 | Ignores a session value that is not a whole number |  | `EloquentCurrentEditionTest` |
| TC-EDN-218 | Returns nothing when no edition is active, none is selected and no rehearsal edition is open |  | `EloquentCurrentEditionTest` |
| TC-EDN-219 | Falls back to the only open rehearsal edition for every role when no real edition is active and nothing is selected | Yes | `EloquentCurrentEditionTest` |
| TC-EDN-220 | Does not fall back to the rehearsal edition while the rehearsal visibility flag is off |  | `EloquentCurrentEditionTest` |
| TC-EDN-221 | Does not guess between two open rehearsal editions |  | `EloquentCurrentEditionTest` |
| TC-EDN-222 | Does not fall back to a closed rehearsal edition |  | `EloquentCurrentEditionTest` |
| TC-EDN-223 | Lets the active real edition win over the only open rehearsal edition |  | `EloquentCurrentEditionTest` |
| TC-EDN-224 | Lets a selection of an SSG officer win over the rehearsal fallback |  | `EloquentCurrentEditionTest` |
| TC-EDN-225 | Hands API requests and console code the only open rehearsal edition as well |  | `EloquentCurrentEditionTest` |
| TC-EDN-226 | Never offers a rehearsal edition as the active real edition |  | `EloquentCurrentEditionTest` |
| TC-EDN-227 | Hands API requests the active real edition because they carry no session selection |  | `EloquentCurrentEditionTest` |
| TC-EDN-228 | Hands console code the active real edition |  | `EloquentCurrentEditionTest` |
| TC-EDN-229 | Ignores a selected rehearsal edition while the rehearsal visibility flag is off, but keeps a selected real edition |  | `EloquentCurrentEditionTest` |
| TC-EDN-230 | Finds an edition by id as a data object and returns null for an unknown id |  | `EloquentCurrentEditionTest` |
| TC-EDN-231 | Returns the active real edition even when the selection points elsewhere |  | `EloquentCurrentEditionTest` |
| TC-EDN-232 | Returns no active real edition when only rehearsal or inactive editions exist |  | `EloquentCurrentEditionTest` |
| TC-EDN-233 | Lists every edition newest year first, then latest start, then latest id |  | `EloquentCurrentEditionTest` |
| TC-EDN-234 | Lists no editions as an empty array |  | `EloquentCurrentEditionTest` |
| TC-EDN-235 | Binds the tie-break rules contract to the Eloquent implementation |  | `EloquentTieBreakRulesTest` |
| TC-EDN-236 | Lists the rules of an edition by position with their parameters as data objects |  | `EloquentTieBreakRulesTest` |
| TC-EDN-237 | Lists only the rules of the asked edition |  | `EloquentTieBreakRulesTest` |
| TC-EDN-238 | Lists an empty array for an edition without rules and for an unknown edition |  | `EloquentTieBreakRulesTest` |
| TC-EDN-239 | Keeps one rule per position inside an edition |  | `TieBreakRuleTest` |
| TC-EDN-240 | Allows the same position in different editions |  | `TieBreakRuleTest` |
| TC-EDN-241 | Requires an existing edition |  | `TieBreakRuleTest` |
| TC-EDN-242 | Requires an existing event and an existing category for the parameters |  | `TieBreakRuleTest` |
| TC-EDN-243 | Stores the event and category parameters and casts the rule type to the enum |  | `TieBreakRuleTest` |
| TC-EDN-244 | Belongs to its edition |  | `TieBreakRuleTest` |
| TC-EDN-245 | Maps a stored rule into the rule data object |  | `TieBreakRuleTest` |
| TC-EDN-246 | Builds a total points rule at position one by default |  | `TieBreakRuleTest` |
| TC-EDN-247 | Binds both query contracts to their Eloquent implementations | Yes | `EditionsFeatureProviderTest` |
| TC-EDN-248 | Hands out a fresh current edition query per resolution so it never holds a stale request |  | `EditionsFeatureProviderTest` |
| TC-EDN-249 | Registers the matching policy for each edition model | Yes | `EditionsFeatureProviderTest` |
| TC-EDN-250 | Answers every edition ability through the gate for each role | Yes | `EditionsFeatureProviderTest` |
| TC-EDN-251 | Answers every tie-break ability through the gate for each role | Yes | `EditionsFeatureProviderTest` |
| TC-EDN-252 | Denies guests every edition and tie-break ability through the gate | Yes | `EditionsFeatureProviderTest` |
| TC-EDN-253 | Resolves the close guard and keeps a null default that reports nothing waiting |  | `EditionsFeatureProviderTest` |
| TC-EDN-254 | Builds the save input from form data, the record id and the stored kind |  | `EditionFormDataTest` |
| TC-EDN-255 | Reads whole numbers from digit strings and from integers |  | `EditionFormDataTest` |
| TC-EDN-256 | Builds the rehearsal input from form data |  | `EditionFormDataTest` |
| TC-EDN-257 | Rejects a number that is not whole | Yes | `EditionFormDataTest` |
| TC-EDN-258 | Rejects a missing text value |  | `EditionFormDataTest` |
| TC-EDN-259 | Puts total points first and numbers the form rules from two in the order given |  | `TieBreakRulesFormDataTest` |
| TC-EDN-260 | Returns only total points for an empty or malformed rules value | Yes | `TieBreakRulesFormDataTest` |
| TC-EDN-261 | Returns only total points when the state has no rules key |  | `TieBreakRulesFormDataTest` |
| TC-EDN-262 | Reads event and category ids from whole numbers and digit strings |  | `TieBreakRulesFormDataTest` |
| TC-EDN-263 | Leaves an identifier empty when the value is not a whole number | Yes | `TieBreakRulesFormDataTest` |
| TC-EDN-264 | Drops a parameter the rule type does not take, so stale form values never reach the action |  | `TieBreakRulesFormDataTest` |
| TC-EDN-265 | Keeps a forged total points rule so the action can refuse it |  | `TieBreakRulesFormDataTest` |
| TC-EDN-266 | Refuses a rule without a known type and names its position | Yes | `TieBreakRulesFormDataTest` |
| TC-EDN-267 | Refuses a rule item that is not a map |  | `TieBreakRulesFormDataTest` |
| TC-EDN-268 | Labels every rule type in plain words | Yes | `TieRuleLabelsTest` |
| TC-EDN-269 | Offers every rule type except total points, which is fixed at the top |  | `TieRuleLabelsTest` |
| TC-EDN-270 | Lets every staff role view and list editions | Yes | `EditionPolicyTest` |
| TC-EDN-271 | Lets only SSG officers and JPG admins create, update, activate, close and select editions | Yes | `EditionPolicyTest` |
| TC-EDN-272 | Accepts the actor data object as well as an actor |  | `EditionPolicyTest` |
| TC-EDN-273 | Denies a judge and the system every edition ability | Yes | `EditionPolicyTest` |
| TC-EDN-274 | Denies deleting, restoring, replicating and reordering to every role |  | `EditionPolicyTest` |
| TC-EDN-275 | Lets every staff role view the overall scoring method and weights | Yes | `OverallScoringPolicyTest` |
| TC-EDN-276 | Lets only the SSG officer change the overall scoring method and weights, as the access matrix says | Yes | `OverallScoringPolicyTest` |
| TC-EDN-277 | Accepts the actor data object as well as an actor |  | `OverallScoringPolicyTest` |
| TC-EDN-278 | Denies a judge and the system every overall scoring ability | Yes | `OverallScoringPolicyTest` |
| TC-EDN-279 | Denies creating, deleting, restoring, replicating and reordering to every role |  | `OverallScoringPolicyTest` |
| TC-EDN-280 | Lets every staff role view the tie-break list | Yes | `TieBreakRulePolicyTest` |
| TC-EDN-281 | Lets only the SSG officer change the tie-break list, as the access matrix says | Yes | `TieBreakRulePolicyTest` |
| TC-EDN-282 | Accepts the actor data object as well as an actor |  | `TieBreakRulePolicyTest` |
| TC-EDN-283 | Denies a judge and the system every tie-break ability | Yes | `TieBreakRulePolicyTest` |
| TC-EDN-284 | Denies creating, deleting, restoring, replicating and reordering to every role |  | `TieBreakRulePolicyTest` |
| TC-EDN-285 | Accepts a complete valid list |  | `TieBreakRulesValidatorTest` |
| TC-EDN-286 | Accepts a list that holds only total points |  | `TieBreakRulesValidatorTest` |
| TC-EDN-287 | Accepts exactly the largest list length |  | `TieBreakRulesValidatorTest` |
| TC-EDN-288 | Rejects a list that breaks a rule and names the problem | Yes | `TieBreakRulesValidatorTest` |
| TC-EDN-289 | Reports the event and the position of a rule that names an unknown event |  | `TieBreakRulesValidatorTest` |
| TC-EDN-290 | Checks the structure before it asks the contract about events |  | `TieBreakRulesValidatorTest` |
| TC-EDN-291 | Reads a weight with at most two decimals as integer hundredths | Yes | `WeightFormatTest` |
| TC-EDN-292 | Writes integer hundredths as a decimal with two places and reads them back |  | `WeightFormatTest` |

## Directory

Tests for the five departments, the categories and the venues: saving them, refusing to delete one that is in use, and what happens after a real change to a department or a category name, which recomputes standings and refreshes the public identity inside the same save.

Table: Test cases in the Directory area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-DIR-001 | Deletes an unused category and audits its previous values |  | `DeleteCategoryActionTest` |
| TC-DIR-002 | Lets an SSG officer and a JPG admin delete a category | Yes | `DeleteCategoryActionTest` |
| TC-DIR-003 | Refuses to delete a category that another table still references |  | `DeleteCategoryActionTest` |
| TC-DIR-004 | Refuses to delete a category that carries an overall scoring weight |  | `DeleteCategoryActionTest` |
| TC-DIR-005 | Refuses roles that may not manage the directory, keeps the category and audits the attempt | Yes | `DeleteCategoryActionTest` |
| TC-DIR-006 | Reports an unknown category as not found without auditing |  | `DeleteCategoryActionTest` |
| TC-DIR-007 | Deletes an unused department and audits its previous values |  | `DeleteDepartmentActionTest` |
| TC-DIR-008 | Lets an SSG officer and a JPG admin delete a department | Yes | `DeleteDepartmentActionTest` |
| TC-DIR-009 | Refuses to delete a department that users still belong to |  | `DeleteDepartmentActionTest` |
| TC-DIR-010 | Still refuses to delete a department that only soft-deleted users belong to |  | `DeleteDepartmentActionTest` |
| TC-DIR-011 | Refuses roles that may not manage the directory, keeps the department and audits the attempt | Yes | `DeleteDepartmentActionTest` |
| TC-DIR-012 | Keeps the department when the audit row cannot be written |  | `DeleteDepartmentActionTest` |
| TC-DIR-013 | Reports an unknown department as not found without auditing |  | `DeleteDepartmentActionTest` |
| TC-DIR-014 | Deletes an unused venue and audits its previous values |  | `DeleteVenueActionTest` |
| TC-DIR-015 | Lets an SSG officer and a JPG admin delete a venue | Yes | `DeleteVenueActionTest` |
| TC-DIR-016 | Refuses to delete a venue that another table still references |  | `DeleteVenueActionTest` |
| TC-DIR-017 | Refuses roles that may not manage the directory, keeps the venue and audits the attempt | Yes | `DeleteVenueActionTest` |
| TC-DIR-018 | Reports an unknown venue as not found without auditing |  | `DeleteVenueActionTest` |
| TC-DIR-019 | Creates a category and audits the new values |  | `SaveCategoryActionTest` |
| TC-DIR-020 | Lets an SSG officer and a JPG admin save a category | Yes | `SaveCategoryActionTest` |
| TC-DIR-021 | Updates a category and audits only the changed fields with their previous values |  | `SaveCategoryActionTest` |
| TC-DIR-022 | Writes nothing and audits nothing when the input equals the stored values |  | `SaveCategoryActionTest` |
| TC-DIR-023 | Refuses roles that may not manage the directory and audits the denied attempt | Yes | `SaveCategoryActionTest` |
| TC-DIR-024 | Rejects a duplicate slug with a validation problem and writes nothing |  | `SaveCategoryActionTest` |
| TC-DIR-025 | Rolls the new category back when the audit row cannot be written |  | `SaveCategoryActionTest` |
| TC-DIR-026 | Reports an unknown category as not found without auditing |  | `SaveCategoryActionTest` |
| TC-DIR-027 | Asks for the follow-up once when a saved category is renamed |  | `SaveCategoryActionTest` |
| TC-DIR-028 | Skips the follow-up for a new category and for a change that keeps the name |  | `SaveCategoryActionTest` |
| TC-DIR-029 | Rolls the rename and its audit row back when the follow-up fails |  | `SaveCategoryActionTest` |
| TC-DIR-030 | Creates a department and audits the new values |  | `SaveDepartmentActionTest` |
| TC-DIR-031 | Lets an SSG officer and a JPG admin save a department | Yes | `SaveDepartmentActionTest` |
| TC-DIR-032 | Updates a department and audits only the changed fields with their previous values |  | `SaveDepartmentActionTest` |
| TC-DIR-033 | Writes nothing and audits nothing when the input equals the stored values |  | `SaveDepartmentActionTest` |
| TC-DIR-034 | Never touches the logo path of a department |  | `SaveDepartmentActionTest` |
| TC-DIR-035 | Refuses roles that may not manage the directory and audits the denied attempt | Yes | `SaveDepartmentActionTest` |
| TC-DIR-036 | Leaves a department unchanged when a forbidden role tries to update it |  | `SaveDepartmentActionTest` |
| TC-DIR-037 | Rejects a duplicate code with a validation problem and writes nothing |  | `SaveDepartmentActionTest` |
| TC-DIR-038 | Rolls the new department back when the audit row cannot be written |  | `SaveDepartmentActionTest` |
| TC-DIR-039 | Rolls an update back when the audit row cannot be written |  | `SaveDepartmentActionTest` |
| TC-DIR-040 | Reports an unknown department as not found without auditing |  | `SaveDepartmentActionTest` |
| TC-DIR-041 | Asks for the follow-up once when a saved department changes |  | `SaveDepartmentActionTest` |
| TC-DIR-042 | Skips the follow-up for a new department and for a save without a change |  | `SaveDepartmentActionTest` |
| TC-DIR-043 | Rolls the change and its audit row back when the follow-up fails |  | `SaveDepartmentActionTest` |
| TC-DIR-044 | Creates a venue and audits the new values |  | `SaveVenueActionTest` |
| TC-DIR-045 | Lets an SSG officer and a JPG admin save a venue | Yes | `SaveVenueActionTest` |
| TC-DIR-046 | Updates a venue and audits only the changed fields with their previous values |  | `SaveVenueActionTest` |
| TC-DIR-047 | Writes nothing and audits nothing when the input equals the stored values |  | `SaveVenueActionTest` |
| TC-DIR-048 | Refuses roles that may not manage the directory and audits the denied attempt | Yes | `SaveVenueActionTest` |
| TC-DIR-049 | Rejects a duplicate name with a validation problem and writes nothing |  | `SaveVenueActionTest` |
| TC-DIR-050 | Rolls the new venue back when the audit row cannot be written |  | `SaveVenueActionTest` |
| TC-DIR-051 | Reports an unknown venue as not found without auditing |  | `SaveVenueActionTest` |
| TC-DIR-052 | Lists categories by sort order and then name |  | `CategoryResourceTest` |
| TC-DIR-053 | Encodes category names that contain markup |  | `CategoryResourceTest` |
| TC-DIR-054 | Creates a category through the save action and audits it |  | `CategoryResourceTest` |
| TC-DIR-055 | Shows a required error for every empty category field |  | `CategoryResourceTest` |
| TC-DIR-056 | Rejects a category slug that is not lowercase words joined by hyphens | Yes | `CategoryResourceTest` |
| TC-DIR-057 | Rejects a sort order outside the stored range | Yes | `CategoryResourceTest` |
| TC-DIR-058 | Rejects a category slug that already exists |  | `CategoryResourceTest` |
| TC-DIR-059 | Tells the officer when another save takes the slug first and stores nothing |  | `CategoryResourceTest` |
| TC-DIR-060 | Tells the officer when another save takes the new slug first and changes nothing |  | `CategoryResourceTest` |
| TC-DIR-061 | Edits a category through the save action and audits the change |  | `CategoryResourceTest` |
| TC-DIR-062 | Deletes an unused category from the table through the delete action and audits it |  | `CategoryResourceTest` |
| TC-DIR-063 | Deletes a category from its edit page |  | `CategoryResourceTest` |
| TC-DIR-064 | Tells the officer a category that is still used cannot be deleted and keeps it |  | `CategoryResourceTest` |
| TC-DIR-065 | Lets every role open the list and only SSG officers and JPG admins create | Yes | `CategoryResourceTest` |
| TC-DIR-066 | Shows read-only roles the list without edit or delete actions | Yes | `CategoryResourceTest` |
| TC-DIR-067 | Forbids read-only roles from opening the create and edit pages | Yes | `CategoryResourceTest` |
| TC-DIR-068 | Keeps a category when a read-only role forges the delete action | Yes | `CategoryResourceTest` |
| TC-DIR-069 | Lists departments by code with the colour, the code and the team name side by side |  | `DepartmentResourceTest` |
| TC-DIR-070 | Encodes department names that contain markup |  | `DepartmentResourceTest` |
| TC-DIR-071 | Creates a department through the save action and audits it |  | `DepartmentResourceTest` |
| TC-DIR-072 | Shows a required error for every empty department field except the outline |  | `DepartmentResourceTest` |
| TC-DIR-073 | Rejects a department colour that is not a six-digit hex value | Yes | `DepartmentResourceTest` |
| TC-DIR-074 | Rejects a department code that already exists |  | `DepartmentResourceTest` |
| TC-DIR-075 | Tells the officer when another save takes the code first and stores nothing |  | `DepartmentResourceTest` |
| TC-DIR-076 | Tells the officer when another save takes the new code first and changes nothing |  | `DepartmentResourceTest` |
| TC-DIR-077 | Leaves soft-deleted departments out of the list |  | `DepartmentResourceTest` |
| TC-DIR-078 | Edits a department through the save action and audits the change |  | `DepartmentResourceTest` |
| TC-DIR-079 | Keeps the logo of a department when the form is saved |  | `DepartmentResourceTest` |
| TC-DIR-080 | Deletes an unused department from the table through the delete action and audits it |  | `DepartmentResourceTest` |
| TC-DIR-081 | Deletes a department from its edit page |  | `DepartmentResourceTest` |
| TC-DIR-082 | Tells the officer a department with users cannot be deleted and keeps it |  | `DepartmentResourceTest` |
| TC-DIR-083 | Lets every role open the list and only SSG officers and JPG admins create | Yes | `DepartmentResourceTest` |
| TC-DIR-084 | Shows read-only roles the list without edit or delete actions | Yes | `DepartmentResourceTest` |
| TC-DIR-085 | Forbids read-only roles from opening the create and edit pages | Yes | `DepartmentResourceTest` |
| TC-DIR-086 | Keeps a department when a read-only role forges the delete action | Yes | `DepartmentResourceTest` |
| TC-DIR-087 | Places the three directory resources in the directory group in a fixed order |  | `DirectoryPanelPolishTest` |
| TC-DIR-088 | Splits the department form into an identity section and a colours section |  | `DirectoryPanelPolishTest` |
| TC-DIR-089 | Previews the department colours as a swatch while the pickers are filled |  | `DirectoryPanelPolishTest` |
| TC-DIR-090 | Falls back to the fill as the outline of the swatch when no outline is set |  | `DirectoryPanelPolishTest` |
| TC-DIR-091 | Shows no swatch for a colour that is not a six digit hex value |  | `DirectoryPanelPolishTest` |
| TC-DIR-092 | Encodes the code in the swatch |  | `DirectoryPanelPolishTest` |
| TC-DIR-093 | Shows the swatch of a saved department on the edit form |  | `DirectoryPanelPolishTest` |
| TC-DIR-094 | Describes the department team under the name and hides the team column by default |  | `DirectoryPanelPolishTest` |
| TC-DIR-095 | Shows a useful empty state with a create action on each directory list | Yes | `DirectoryPanelPolishTest` |
| TC-DIR-096 | Organises the category and venue forms into titled sections |  | `DirectoryPanelPolishTest` |
| TC-DIR-097 | Lists venues by name |  | `VenueResourceTest` |
| TC-DIR-098 | Encodes venue names and notes that contain markup |  | `VenueResourceTest` |
| TC-DIR-099 | Creates a venue through the save action and audits it |  | `VenueResourceTest` |
| TC-DIR-100 | Stores a venue without notes |  | `VenueResourceTest` |
| TC-DIR-101 | Shows a required error for an empty venue name |  | `VenueResourceTest` |
| TC-DIR-102 | Rejects venue notes longer than the allowed length |  | `VenueResourceTest` |
| TC-DIR-103 | Rejects a venue name that already exists |  | `VenueResourceTest` |
| TC-DIR-104 | Tells the officer when another save takes the name first and stores nothing |  | `VenueResourceTest` |
| TC-DIR-105 | Tells the officer when another save takes the new name first and changes nothing |  | `VenueResourceTest` |
| TC-DIR-106 | Edits a venue through the save action and audits the change |  | `VenueResourceTest` |
| TC-DIR-107 | Deletes an unused venue from the table through the delete action and audits it |  | `VenueResourceTest` |
| TC-DIR-108 | Deletes a venue from its edit page |  | `VenueResourceTest` |
| TC-DIR-109 | Tells the officer a venue that is still used cannot be deleted and keeps it |  | `VenueResourceTest` |
| TC-DIR-110 | Lets every role open the list and only SSG officers and JPG admins create | Yes | `VenueResourceTest` |
| TC-DIR-111 | Shows read-only roles the list without edit or delete actions | Yes | `VenueResourceTest` |
| TC-DIR-112 | Forbids read-only roles from opening the create and edit pages | Yes | `VenueResourceTest` |
| TC-DIR-113 | Keeps a venue when a read-only role forges the delete action | Yes | `VenueResourceTest` |
| TC-DIR-114 | Describes the signed-in panel user as the actor |  | `PanelActorTest` |
| TC-DIR-115 | Refuses to describe a visitor who is not signed in |  | `PanelActorTest` |
| TC-DIR-116 | Rejects a second category with the same slug |  | `CategoryTest` |
| TC-DIR-117 | Allows two categories to share a name |  | `CategoryTest` |
| TC-DIR-118 | Mass assigns only the documented columns |  | `CategoryTest` |
| TC-DIR-119 | Builds the category data object from the stored columns |  | `CategoryTest` |
| TC-DIR-120 | Rejects a second department with the same code |  | `DepartmentTest` |
| TC-DIR-121 | Rejects the code of a soft-deleted department too |  | `DepartmentTest` |
| TC-DIR-122 | Allows two departments to share a name and a team name |  | `DepartmentTest` |
| TC-DIR-123 | Soft deletes a department and keeps the users that belong to it linked |  | `DepartmentTest` |
| TC-DIR-124 | Mass assigns only the documented columns |  | `DepartmentTest` |
| TC-DIR-125 | Builds the department data object from the stored columns |  | `DepartmentTest` |
| TC-DIR-126 | Binds the category list contract to the Eloquent implementation |  | `EloquentCategoryListTest` |
| TC-DIR-127 | Lists categories by sort order, then name, then id, as data objects |  | `EloquentCategoryListTest` |
| TC-DIR-128 | Lists no categories as an empty array |  | `EloquentCategoryListTest` |
| TC-DIR-129 | Finds a category with every documented field |  | `EloquentCategoryListTest` |
| TC-DIR-130 | Returns null for a category that does not exist |  | `EloquentCategoryListTest` |
| TC-DIR-131 | Tells whether a category exists |  | `EloquentCategoryListTest` |
| TC-DIR-132 | Binds the department list contract to the Eloquent implementation |  | `EloquentDepartmentListTest` |
| TC-DIR-133 | Lists departments by code as data objects |  | `EloquentDepartmentListTest` |
| TC-DIR-134 | Lists no departments as an empty array |  | `EloquentDepartmentListTest` |
| TC-DIR-135 | Leaves soft-deleted departments out of the list and the lookups |  | `EloquentDepartmentListTest` |
| TC-DIR-136 | Finds a department with every documented field |  | `EloquentDepartmentListTest` |
| TC-DIR-137 | Returns null for a department that does not exist |  | `EloquentDepartmentListTest` |
| TC-DIR-138 | Tells whether a department exists |  | `EloquentDepartmentListTest` |
| TC-DIR-139 | Binds the venue list contract to the Eloquent implementation |  | `EloquentVenueListTest` |
| TC-DIR-140 | Lists venues by name as data objects |  | `EloquentVenueListTest` |
| TC-DIR-141 | Lists no venues as an empty array |  | `EloquentVenueListTest` |
| TC-DIR-142 | Finds a venue with every documented field |  | `EloquentVenueListTest` |
| TC-DIR-143 | Returns null for a venue that does not exist |  | `EloquentVenueListTest` |
| TC-DIR-144 | Tells whether a venue exists |  | `EloquentVenueListTest` |
| TC-DIR-145 | Rejects a second venue with the same name |  | `VenueTest` |
| TC-DIR-146 | Stores a venue without notes |  | `VenueTest` |
| TC-DIR-147 | Mass assigns only the documented columns |  | `VenueTest` |
| TC-DIR-148 | Builds the venue data object from the stored columns |  | `VenueTest` |
| TC-DIR-149 | Registers the matching policy for each directory model | Yes | `DirectoryFeatureProviderTest` |
| TC-DIR-150 | Lets an SSG officer manage every directory model through the gate | Yes | `DirectoryFeatureProviderTest` |
| TC-DIR-151 | Lets read-only roles view but not change any directory model through the gate | Yes | `DirectoryFeatureProviderTest` |
| TC-DIR-152 | Denies guests every directory ability through the gate | Yes | `DirectoryFeatureProviderTest` |
| TC-DIR-153 | Registers the follow-up that does nothing, which PublicRanking replaces |  | `DirectoryFeatureProviderTest` |
| TC-DIR-154 | Seeds the five categories with their colour tokens in the documented order |  | `CategorySeederTest` |
| TC-DIR-155 | Lists the seeded categories as Sports, Academic, Socio-Cultural, Hiyas and Partner Clubs |  | `CategorySeederTest` |
| TC-DIR-156 | Can run twice without duplicating categories |  | `CategorySeederTest` |
| TC-DIR-157 | Restores a seeded category to the documented values when it was edited |  | `CategorySeederTest` |
| TC-DIR-158 | Seeds the five fixed departments with their team names and colours |  | `DepartmentSeederTest` |
| TC-DIR-159 | Gives every white or yellow fill an outline |  | `DepartmentSeederTest` |
| TC-DIR-160 | Can run twice without duplicating departments |  | `DepartmentSeederTest` |
| TC-DIR-161 | Restores a seeded department to the documented values when it was edited |  | `DepartmentSeederTest` |
| TC-DIR-162 | Brings back a seeded department that was soft-deleted |  | `DepartmentSeederTest` |
| TC-DIR-163 | Keeps the logo of a seeded department |  | `DepartmentSeederTest` |
| TC-DIR-164 | Seeds the fifteen venues of both reference schedules |  | `VenueSeederTest` |
| TC-DIR-165 | Can run twice without duplicating venues |  | `VenueSeederTest` |
| TC-DIR-166 | Keeps the notes SSG wrote on a seeded venue |  | `VenueSeederTest` |
| TC-DIR-167 | Builds the input from validated form data and the record id |  | `SaveCategoryDataTest` |
| TC-DIR-168 | Reads the sort order from a whole-number string as an integer |  | `SaveCategoryDataTest` |
| TC-DIR-169 | Rejects a sort order that is not a whole number | Yes | `SaveCategoryDataTest` |
| TC-DIR-170 | Rejects form data that lacks a required text value | Yes | `SaveCategoryDataTest` |
| TC-DIR-171 | Builds the input from validated form data and the record id |  | `SaveDepartmentDataTest` |
| TC-DIR-172 | Has no id when the form creates a record |  | `SaveDepartmentDataTest` |
| TC-DIR-173 | Stores a missing or blank outline colour as null | Yes | `SaveDepartmentDataTest` |
| TC-DIR-174 | Rejects form data that lacks a required text value | Yes | `SaveDepartmentDataTest` |
| TC-DIR-175 | Builds the input from validated form data and the record id |  | `SaveVenueDataTest` |
| TC-DIR-176 | Has no id when the form creates a record |  | `SaveVenueDataTest` |
| TC-DIR-177 | Stores missing or blank notes as null | Yes | `SaveVenueDataTest` |
| TC-DIR-178 | Rejects form data without a name |  | `SaveVenueDataTest` |
| TC-DIR-179 | Recognises a SQLite and a MySQL foreign key violation as a record in use | Yes | `RecordInUseExceptionTest` |
| TC-DIR-180 | Does not mistake any other database error for a record in use | Yes | `RecordInUseExceptionTest` |
| TC-DIR-181 | Describes the problem as a 422 validation failure that names the record |  | `RecordInUseExceptionTest` |
| TC-DIR-182 | Keeps the SQL out of the problem detail |  | `RecordInUseExceptionTest` |
| TC-DIR-183 | Lets every staff role and volunteers read the directory | Yes | `DirectoryAccessTest` |
| TC-DIR-184 | Lets only SSG officers and JPG admins manage the directory | Yes | `DirectoryAccessTest` |
| TC-DIR-185 | Neither reads nor manages the directory for judges and the system actor | Yes | `DirectoryAccessTest` |
| TC-DIR-186 | Lets a manager through without an audit row |  | `DirectoryAccessTest` |
| TC-DIR-187 | Refuses a non-manager with a forbidden problem and audits the denied attempt | Yes | `DirectoryAccessTest` |
| TC-DIR-188 | Reports the refusal as a 403 forbidden problem without leaking details |  | `DirectoryAccessTest` |
| TC-DIR-189 | Lets every role view and list directory records | Yes | `DirectoryPolicyTest` |
| TC-DIR-190 | Lets only SSG officers and JPG admins create, update and delete | Yes | `DirectoryPolicyTest` |
| TC-DIR-191 | Denies restoring, force deleting, replicating and reordering to every role | Yes | `DirectoryPolicyTest` |
| TC-DIR-192 | Denies a judge every directory ability | Yes | `DirectoryPolicyTest` |

## Events

Tests for events, sessions, entries, points tables and volunteer assignments. Many of them check the locks: once an event's final ranking is approved, its scoring rules, points table and entries can no longer change.

Table: Test cases in the Events area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-EVT-001 | Assigns volunteers to an event with one primary and audits it |  | `AssignVolunteersActionTest` |
| TC-EVT-002 | Accepts a set without a primary volunteer |  | `AssignVolunteersActionTest` |
| TC-EVT-003 | Moves the primary flag to another volunteer without breaking the one-primary key |  | `AssignVolunteersActionTest` |
| TC-EVT-004 | Removes volunteers that are left out and adds new ones |  | `AssignVolunteersActionTest` |
| TC-EVT-005 | Writes and audits nothing when the set does not change |  | `AssignVolunteersActionTest` |
| TC-EVT-006 | Clears all assignments when the set is empty |  | `AssignVolunteersActionTest` |
| TC-EVT-007 | Keeps a volunteer that was deactivated after the assignment |  | `AssignVolunteersActionTest` |
| TC-EVT-008 | Rejects an invalid volunteer set and keeps the previous assignments | Yes | `AssignVolunteersActionTest` |
| TC-EVT-009 | Lets only the SSG officer assign volunteers and audits the refusals | Yes | `AssignVolunteersActionTest` |
| TC-EVT-010 | Reports an unknown event as not found |  | `AssignVolunteersActionTest` |
| TC-EVT-011 | Rolls the assignments back when the audit row cannot be written |  | `AssignVolunteersActionTest` |
| TC-EVT-012 | Copies the points table of another event of the same edition and audits the source |  | `CopyPointsTableActionTest` |
| TC-EVT-013 | Does nothing when the target already has the same table |  | `CopyPointsTableActionTest` |
| TC-EVT-014 | Refuses to copy a table that is empty |  | `CopyPointsTableActionTest` |
| TC-EVT-015 | Refuses to copy an event onto itself |  | `CopyPointsTableActionTest` |
| TC-EVT-016 | Refuses to copy from an event of another edition |  | `CopyPointsTableActionTest` |
| TC-EVT-017 | Refuses to overwrite the table of an event with an approved result |  | `CopyPointsTableActionTest` |
| TC-EVT-018 | Refuses to copy a table onto an event that is not scored |  | `CopyPointsTableActionTest` |
| TC-EVT-019 | Refuses roles that may not change a points table and audits the attempt | Yes | `CopyPointsTableActionTest` |
| TC-EVT-020 | Reports an unknown or deleted event as not found |  | `CopyPointsTableActionTest` |
| TC-EVT-021 | Soft deletes an event and audits what was removed |  | `DeleteEventActionTest` |
| TC-EVT-022 | Keeps the sessions and entries of a deleted event so a restore brings them back |  | `DeleteEventActionTest` |
| TC-EVT-023 | Refuses every role except the SSG officer and audits the denied attempt | Yes | `DeleteEventActionTest` |
| TC-EVT-024 | Refuses to delete an event that has an approved result | Yes | `DeleteEventActionTest` |
| TC-EVT-025 | Refuses to delete an event the result guard reports results for, even when nothing is approved |  | `DeleteEventActionTest` |
| TC-EVT-026 | Deletes the event when the result guard reports no results |  | `DeleteEventActionTest` |
| TC-EVT-027 | Asks the guard about the event being deleted |  | `DeleteEventActionTest` |
| TC-EVT-028 | Does not consult the guard for a role that may not delete |  | `DeleteEventActionTest` |
| TC-EVT-029 | Reports an unknown event as not found |  | `DeleteEventActionTest` |
| TC-EVT-030 | Does not delete an event that is already deleted |  | `DeleteEventActionTest` |
| TC-EVT-031 | Keeps the event when the audit row cannot be written |  | `DeleteEventActionTest` |
| TC-EVT-032 | Soft deletes a session and audits it |  | `DeleteSessionActionTest` |
| TC-EVT-033 | Refuses every role except the SSG officer and audits the denied attempt | Yes | `DeleteSessionActionTest` |
| TC-EVT-034 | Refuses to delete a session of an event that has an approved result |  | `DeleteSessionActionTest` |
| TC-EVT-035 | Deletes a session even when the result guard reports results for the event |  | `DeleteSessionActionTest` |
| TC-EVT-036 | Reports an unknown session as not found |  | `DeleteSessionActionTest` |
| TC-EVT-037 | Points the event at an official version and audits the move | Yes | `OfficialVersionActionsTest` |
| TC-EVT-038 | Clears the official version |  | `OfficialVersionActionsTest` |
| TC-EVT-039 | Audits nothing when the pointer already has that value |  | `OfficialVersionActionsTest` |
| TC-EVT-040 | Refuses every actor except COA and the system and audits the attempt | Yes | `OfficialVersionActionsTest` |
| TC-EVT-041 | Reports an unknown event as not found |  | `OfficialVersionActionsTest` |
| TC-EVT-042 | Locks and unlocks an event with the clock of the application and audits both |  | `OfficialVersionActionsTest` |
| TC-EVT-043 | Audits nothing when the lock already has that state |  | `OfficialVersionActionsTest` |
| TC-EVT-044 | Lets the system lock an event but refuses SSG, JPG, TVP and volunteers |  | `OfficialVersionActionsTest` |
| TC-EVT-045 | Clears the result pointers of the events of the edition and keeps the scenario |  | `PurgeEventPointersActionTest` |
| TC-EVT-046 | Also clears the pointers of deleted events of the edition |  | `PurgeEventPointersActionTest` |
| TC-EVT-047 | Is registered as a rehearsal purger that runs at position 10 |  | `PurgeEventPointersActionTest` |
| TC-EVT-048 | Moves a session to another venue, logs the change and announces it after commit |  | `RescheduleSessionActionTest` |
| TC-EVT-049 | Stores a new time as UTC whatever offset the input carries |  | `RescheduleSessionActionTest` |
| TC-EVT-050 | Does nothing when the session already has that placement |  | `RescheduleSessionActionTest` |
| TC-EVT-051 | Lets an SSG officer and a JPG admin reschedule | Yes | `RescheduleSessionActionTest` |
| TC-EVT-052 | Refuses the other roles, audits the attempt and changes nothing | Yes | `RescheduleSessionActionTest` |
| TC-EVT-053 | Rejects an unknown venue and an end that is not after the start | Yes | `RescheduleSessionActionTest` |
| TC-EVT-054 | Reports an unknown session as not found |  | `RescheduleSessionActionTest` |
| TC-EVT-055 | Reports a session of a deleted event as not found |  | `RescheduleSessionActionTest` |
| TC-EVT-056 | Rolls the session, the change log and the announcement back when the audit row cannot be written |  | `RescheduleSessionActionTest` |
| TC-EVT-057 | Adds several labelled entries for one department and returns them with department details |  | `SaveEntriesActionTest` |
| TC-EVT-058 | Excludes a department that has no participant by removing its entry |  | `SaveEntriesActionTest` |
| TC-EVT-059 | Restores a removed entry when the department takes part again |  | `SaveEntriesActionTest` |
| TC-EVT-060 | Keeps the id of an entry that stays |  | `SaveEntriesActionTest` |
| TC-EVT-061 | Writes and audits nothing when the entries do not change |  | `SaveEntriesActionTest` |
| TC-EVT-062 | Refuses duplicate entries and unknown departments | Yes | `SaveEntriesActionTest` |
| TC-EVT-063 | Lets an SSG officer and a JPG admin add entries | Yes | `SaveEntriesActionTest` |
| TC-EVT-064 | Does not let a JPG admin remove an entry because JPG has no delete right |  | `SaveEntriesActionTest` |
| TC-EVT-065 | Refuses the other roles and audits the attempt | Yes | `SaveEntriesActionTest` |
| TC-EVT-066 | Refuses to change the entries once a result is approved |  | `SaveEntriesActionTest` |
| TC-EVT-067 | Refuses to remove an entry from an event the result guard reports results for |  | `SaveEntriesActionTest` |
| TC-EVT-068 | Refuses to add an entry to an event the result guard reports results for |  | `SaveEntriesActionTest` |
| TC-EVT-069 | Refuses to restore a removed entry while a result is in flight |  | `SaveEntriesActionTest` |
| TC-EVT-070 | Refuses to relabel an entry while a result is in flight because the relabel adds an entry |  | `SaveEntriesActionTest` |
| TC-EVT-071 | Saves the entries it already has again while a result is in flight |  | `SaveEntriesActionTest` |
| TC-EVT-072 | Adds an entry again once the event has no result |  | `SaveEntriesActionTest` |
| TC-EVT-073 | Removes an entry when the result guard reports no results |  | `SaveEntriesActionTest` |
| TC-EVT-074 | Reports an unknown event as not found |  | `SaveEntriesActionTest` |
| TC-EVT-075 | Rolls the entries back when the audit row cannot be written |  | `SaveEntriesActionTest` |
| TC-EVT-076 | Creates an event in the edition with one entry per department and audits it |  | `SaveEventActionTest` |
| TC-EVT-077 | Flags the saved event by the kind of its edition when it creates, updates and restores | Yes | `SaveEventActionTest` |
| TC-EVT-078 | Lets an SSG officer and a JPG admin create an event | Yes | `SaveEventActionTest` |
| TC-EVT-079 | Refuses every other role and audits the denied attempt | Yes | `SaveEventActionTest` |
| TC-EVT-080 | Refuses a system actor and a judge actor | Yes | `SaveEventActionTest` |
| TC-EVT-081 | Trims the event name |  | `SaveEventActionTest` |
| TC-EVT-082 | Rejects an invalid input without writing anything | Yes | `SaveEventActionTest` |
| TC-EVT-083 | Refuses a duplicate event name in the same edition with the validation message |  | `SaveEventActionTest` |
| TC-EVT-084 | Accepts the same event name in another edition |  | `SaveEventActionTest` |
| TC-EVT-085 | Restores a deleted event with the same name instead of failing |  | `SaveEventActionTest` |
| TC-EVT-086 | Updates an event and audits only the changed fields with their previous values |  | `SaveEventActionTest` |
| TC-EVT-087 | Writes and audits nothing when the input equals the stored values |  | `SaveEventActionTest` |
| TC-EVT-088 | Does not seed entries again when an event is updated |  | `SaveEventActionTest` |
| TC-EVT-089 | Reports an unknown event as not found |  | `SaveEventActionTest` |
| TC-EVT-090 | Refuses to change the scoring format once a result is approved | Yes | `SaveEventActionTest` |
| TC-EVT-091 | Still lets an approved event change fields other than the scoring format |  | `SaveEventActionTest` |
| TC-EVT-092 | Refuses to change a scoring policy field once a result is approved | Yes | `SaveEventActionTest` |
| TC-EVT-093 | Lets the policy fields change while no result is approved yet |  | `SaveEventActionTest` |
| TC-EVT-094 | Refuses to switch an event between judged and not judged once it has a result version | Yes | `SaveEventActionTest` |
| TC-EVT-095 | Refuses the judged switch when the result guard reports a result and saves it when none exists |  | `SaveEventActionTest` |
| TC-EVT-096 | Does not ask the result guard when the judged flag stays as it is |  | `SaveEventActionTest` |
| TC-EVT-097 | Refuses to mark an event as not scored while it has a points table |  | `SaveEventActionTest` |
| TC-EVT-098 | Lets an event without a points table become not scored |  | `SaveEventActionTest` |
| TC-EVT-099 | Announces a judged event after commit so Judging can create its setup |  | `SaveEventActionTest` |
| TC-EVT-100 | Does not announce an event that is not judged |  | `SaveEventActionTest` |
| TC-EVT-101 | Does not announce a judged event when nothing changed |  | `SaveEventActionTest` |
| TC-EVT-102 | Rolls the event back and announces nothing when the audit row cannot be written |  | `SaveEventActionTest` |
| TC-EVT-103 | Refuses a scored event in a category without a weight when the edition uses percentage-based scoring |  | `SaveEventActionTest` |
| TC-EVT-104 | Accepts a scored event in any category when the edition uses accumulated points |  | `SaveEventActionTest` |
| TC-EVT-105 | Saves a points table as decimal points and audits the old and new table |  | `SavePointsTableActionTest` |
| TC-EVT-106 | Accepts equal points for neighbouring ranks and a zero |  | `SavePointsTableActionTest` |
| TC-EVT-107 | Replaces the previous table and clears it when the rows are empty |  | `SavePointsTableActionTest` |
| TC-EVT-108 | Writes and audits nothing when the table does not change |  | `SavePointsTableActionTest` |
| TC-EVT-109 | Rejects a table that breaks the rules and keeps the old one | Yes | `SavePointsTableActionTest` |
| TC-EVT-110 | Sorts rows that arrive out of order |  | `SavePointsTableActionTest` |
| TC-EVT-111 | Refuses to edit the table of an event with an approved result | Yes | `SavePointsTableActionTest` |
| TC-EVT-112 | Refuses a points table for an event that is not scored but lets it be cleared |  | `SavePointsTableActionTest` |
| TC-EVT-113 | Lets only the SSG officer change a points table and audits the refusals | Yes | `SavePointsTableActionTest` |
| TC-EVT-114 | Reports an unknown event as not found |  | `SavePointsTableActionTest` |
| TC-EVT-115 | Keeps the old table when the audit row cannot be written |  | `SavePointsTableActionTest` |
| TC-EVT-116 | Adds a session to an event and audits it without announcing a schedule change |  | `SaveSessionActionTest` |
| TC-EVT-117 | Accepts a session without a venue or an end time |  | `SaveSessionActionTest` |
| TC-EVT-118 | Keeps a half day number |  | `SaveSessionActionTest` |
| TC-EVT-119 | Changes only the label and the day without a schedule change |  | `SaveSessionActionTest` |
| TC-EVT-120 | Treats a changed venue or time as a reschedule with a change log and an announcement |  | `SaveSessionActionTest` |
| TC-EVT-121 | Writes nothing when the input equals the stored session |  | `SaveSessionActionTest` |
| TC-EVT-122 | Lets an SSG officer and a JPG admin save a session | Yes | `SaveSessionActionTest` |
| TC-EVT-123 | Refuses the other roles and audits the attempt | Yes | `SaveSessionActionTest` |
| TC-EVT-124 | Rejects invalid session input without writing anything | Yes | `SaveSessionActionTest` |
| TC-EVT-125 | Reports an unknown event or a session of another event as not found |  | `SaveSessionActionTest` |
| TC-EVT-126 | Lists the assignments of the signed-in volunteer with an allow-listed shape |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-127 | Marks an assignment of a rehearsal edition as rehearsal and a real one as not |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-128 | Marks the rehearsal flag on a bucket filtered list too |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-129 | Returns the rehearsal flag as a boolean on every item |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-130 | Returns an empty list for a volunteer without assignments |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-131 | Returns null for the next start and the venue when nothing is scheduled |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-132 | Returns only the assignments of the token holder |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-133 | Filters by bucket |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-134 | Shows a locked event as locked in the finished bucket |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-135 | Rejects an unknown bucket with a validation problem | Yes | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-136 | Rejects a bucket that is not a string |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-137 | Answers a request without a token with an unauthenticated problem |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-138 | Answers a malformed, expired or revoked token with an unauthenticated problem |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-139 | Refuses a token without the volunteer ability |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-140 | Blocks a volunteer who still has to change the password |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-141 | Refuses a staff account even when its token carries the volunteer ability and audits the attempt |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-142 | Refuses a deactivated account |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-143 | Limits reads per token and answers with a rate limit problem |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-144 | Does not use the write limiter for reads |  | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-145 | Only answers GET | Yes | `ListVolunteerAssignmentsApiTest` |
| TC-EVT-146 | Lists the events of the current edition by name | Yes | `ReadOnlyEventResourcesTest` |
| TC-EVT-147 | Filters the list by category | Yes | `ReadOnlyEventResourcesTest` |
| TC-EVT-148 | Shows the full event detail on the view page | Yes | `ReadOnlyEventResourcesTest` |
| TC-EVT-149 | Cannot open an event of another edition | Yes | `ReadOnlyEventResourcesTest` |
| TC-EVT-150 | Encodes event names that contain markup | Yes | `ReadOnlyEventResourcesTest` |
| TC-EVT-151 | Offers no way to create, edit or delete an event | Yes | `ReadOnlyEventResourcesTest` |
| TC-EVT-152 | Shows no event to a volunteer |  | `ReadOnlyEventResourcesTest` |
| TC-EVT-153 | Lists the entries of the event with department and label |  | `EntriesRelationManagerTest` |
| TC-EVT-154 | Opens the entries form filled with the current entries |  | `EntriesRelationManagerTest` |
| TC-EVT-155 | Saves the edited entries through the save action and audits the change |  | `EntriesRelationManagerTest` |
| TC-EVT-156 | Tells the officer about a duplicate entry and changes nothing |  | `EntriesRelationManagerTest` |
| TC-EVT-157 | Tells the officer that an approved event keeps its entries |  | `EntriesRelationManagerTest` |
| TC-EVT-158 | Tells the officer an entry cannot be removed once the event has results and keeps all entries |  | `EntriesRelationManagerTest` |
| TC-EVT-159 | Tells the officer an entry cannot be added once the event has results and keeps the entries |  | `EntriesRelationManagerTest` |
| TC-EVT-160 | Keeps the entries when a read-only role forges the action | Yes | `EntriesRelationManagerTest` |
| TC-EVT-161 | Lists only the events of the current edition by name |  | `EventResourceTest` |
| TC-EVT-162 | Lists nothing when no edition is current |  | `EventResourceTest` |
| TC-EVT-163 | Filters the list by category |  | `EventResourceTest` |
| TC-EVT-164 | Encodes event names that contain markup |  | `EventResourceTest` |
| TC-EVT-165 | Creates an event in the current edition through the save action, seeds its entries and audits it |  | `EventResourceTest` |
| TC-EVT-166 | Shows required errors for an empty name and category |  | `EventResourceTest` |
| TC-EVT-167 | Tells the officer when the name is taken in the edition and stores nothing |  | `EventResourceTest` |
| TC-EVT-168 | Tells the officer to select an edition when none is current |  | `EventResourceTest` |
| TC-EVT-169 | Loads an event into the edit form and saves a change through the save action |  | `EventResourceTest` |
| TC-EVT-170 | Cannot open an event of another edition |  | `EventResourceTest` |
| TC-EVT-171 | Disables the scoring format and the scored switch of an event with an approved result |  | `EventResourceTest` |
| TC-EVT-172 | Disables every scoring policy field of an event with an approved result and keeps the release delay editable |  | `EventResourceTest` |
| TC-EVT-173 | Disables the judged switch once the event has a result but keeps the other policy fields open |  | `EventResourceTest` |
| TC-EVT-174 | Keeps the judged switch open while the event has no result |  | `EventResourceTest` |
| TC-EVT-175 | Refuses a forged policy change on an approved event and keeps the stored policy | Yes | `EventResourceTest` |
| TC-EVT-176 | Refuses a forged judged switch on an event that has a result and keeps the flag |  | `EventResourceTest` |
| TC-EVT-177 | Refuses a forged scoring format change on an approved event and keeps the format |  | `EventResourceTest` |
| TC-EVT-178 | Deletes an event from the table and from its edit page and audits it |  | `EventResourceTest` |
| TC-EVT-179 | Tells the officer an event with an approved result cannot be deleted and keeps it |  | `EventResourceTest` |
| TC-EVT-180 | Tells the officer an event with submitted results cannot be deleted and keeps it |  | `EventResourceTest` |
| TC-EVT-181 | Applies the documented rights of every role to the resource | Yes | `EventResourceTest` |
| TC-EVT-182 | Forbids read-only roles from the create and edit pages | Yes | `EventResourceTest` |
| TC-EVT-183 | Keeps an event when a read-only role forges the delete action | Yes | `EventResourceTest` |
| TC-EVT-184 | Counts the events of the current edition, the approved and locked ones and today's schedule |  | `EventStatusOverviewWidgetTest` |
| TC-EVT-185 | Links the tiles to the events list |  | `EventStatusOverviewWidgetTest` |
| TC-EVT-186 | Shows the figures of a rehearsal edition without a heading suffix |  | `EventStatusOverviewWidgetTest` |
| TC-EVT-187 | Shows an empty state when there is no current edition |  | `EventStatusOverviewWidgetTest` |
| TC-EVT-188 | Shows zeros for an edition without events |  | `EventStatusOverviewWidgetTest` |
| TC-EVT-189 | Is hidden from every role that may not read events | Yes | `EventStatusOverviewWidgetTest` |
| TC-EVT-190 | Is visible to every staff role | Yes | `EventStatusOverviewWidgetTest` |
| TC-EVT-191 | Does not poll and sits right after the awaiting results |  | `EventStatusOverviewWidgetTest` |
| TC-EVT-192 | Gives every case of the policy enums a label, a known colour and an icon |  | `PanelPolishTest` |
| TC-EVT-193 | Keeps the stored values of the policy enums |  | `PanelPolishTest` |
| TC-EVT-194 | Puts the events screens in the Events navigation group |  | `PanelPolishTest` |
| TC-EVT-195 | Organises the event form into the identity, scoring policy and release sections |  | `PanelPolishTest` |
| TC-EVT-196 | Keeps the locked fields disabled on an event with an approved result |  | `PanelPolishTest` |
| TC-EVT-197 | Shows an empty state with a create link on the events list |  | `PanelPolishTest` |
| TC-EVT-198 | Shows an empty state on the read-only events list |  | `PanelPolishTest` |
| TC-EVT-199 | Shows an empty state on the sessions calendar |  | `PanelPolishTest` |
| TC-EVT-200 | Shows an empty state on every relation manager of an event | Yes | `PanelPolishTest` |
| TC-EVT-201 | Shows ranks as ordinals with their points |  | `PanelPolishTest` |
| TC-EVT-202 | Shows the session label under the start time in the sessions relation manager |  | `PanelPolishTest` |
| TC-EVT-203 | Lists the points table of the event by rank |  | `PointsTableRelationManagerTest` |
| TC-EVT-204 | Opens the points form filled with the current rows |  | `PointsTableRelationManagerTest` |
| TC-EVT-205 | Saves a valid points table through the save action and audits it |  | `PointsTableRelationManagerTest` |
| TC-EVT-206 | Tells the officer why a points table was refused | Yes | `PointsTableRelationManagerTest` |
| TC-EVT-207 | Shows the locked message with the reopen hint when a result is already approved |  | `PointsTableRelationManagerTest` |
| TC-EVT-208 | Copies the points table of another event of the edition |  | `PointsTableRelationManagerTest` |
| TC-EVT-209 | Offers only the other events of the same edition as the source |  | `PointsTableRelationManagerTest` |
| TC-EVT-210 | Tells the officer a copy from an empty table is refused |  | `PointsTableRelationManagerTest` |
| TC-EVT-211 | Keeps the points table when a role without the right forges the actions | Yes | `PointsTableRelationManagerTest` |
| TC-EVT-212 | Lists the sessions of the current edition in time order with local times |  | `SessionCalendarPageTest` |
| TC-EVT-213 | Hides the sessions of events that were deleted |  | `SessionCalendarPageTest` |
| TC-EVT-214 | Lists nothing when no edition is current |  | `SessionCalendarPageTest` |
| TC-EVT-215 | Filters the sessions by venue and by day in Manila time |  | `SessionCalendarPageTest` |
| TC-EVT-216 | Reschedules a session through the reschedule action, logs it and announces it |  | `SessionCalendarPageTest` |
| TC-EVT-217 | Opens the reschedule form with the current placement |  | `SessionCalendarPageTest` |
| TC-EVT-218 | Requires a start time and an end after the start |  | `SessionCalendarPageTest` |
| TC-EVT-219 | Does not log a change when the placement stays the same |  | `SessionCalendarPageTest` |
| TC-EVT-220 | Lets only roles with the viewing right open the page | Yes | `SessionCalendarPageTest` |
| TC-EVT-221 | Keeps the schedule when a role without the right forges the reschedule action | Yes | `SessionCalendarPageTest` |
| TC-EVT-222 | Lists the sessions of the event with the venue name |  | `SessionsRelationManagerTest` |
| TC-EVT-223 | Adds a session through the save action, reading the times in Manila and storing UTC, and audits it |  | `SessionsRelationManagerTest` |
| TC-EVT-224 | Requires a start time and rejects an end that is not after the start |  | `SessionsRelationManagerTest` |
| TC-EVT-225 | Reschedules a session when its venue or time is edited and announces the change |  | `SessionsRelationManagerTest` |
| TC-EVT-226 | Deletes a session through the delete action |  | `SessionsRelationManagerTest` |
| TC-EVT-227 | Tells the officer a session of an approved event cannot be deleted |  | `SessionsRelationManagerTest` |
| TC-EVT-228 | Keeps the sessions when a read-only role forges the actions | Yes | `SessionsRelationManagerTest` |
| TC-EVT-229 | Lists the volunteers of the event with their names and the primary flag |  | `VolunteerAssignmentsRelationManagerTest` |
| TC-EVT-230 | Opens the volunteers form filled with the current assignments |  | `VolunteerAssignmentsRelationManagerTest` |
| TC-EVT-231 | Assigns volunteers through the assign action and audits it |  | `VolunteerAssignmentsRelationManagerTest` |
| TC-EVT-232 | Does not offer a deactivated volunteer or a staff account and refuses them |  | `VolunteerAssignmentsRelationManagerTest` |
| TC-EVT-233 | Tells the officer about two primary volunteers and changes nothing |  | `VolunteerAssignmentsRelationManagerTest` |
| TC-EVT-234 | Keeps the assignments when a role without the right forges the action | Yes | `VolunteerAssignmentsRelationManagerTest` |
| TC-EVT-235 | Allows only one event per name in an edition at the storage level |  | `ConstraintsTest` |
| TC-EVT-236 | Allows one entry per department and label, treating a missing label as an empty label |  | `ConstraintsTest` |
| TC-EVT-237 | Allows one primary volunteer per event and one assignment per volunteer |  | `ConstraintsTest` |
| TC-EVT-238 | Allows many non-primary volunteers and a primary in another event |  | `ConstraintsTest` |
| TC-EVT-239 | Allows one points row per rank of an event |  | `ConstraintsTest` |
| TC-EVT-240 | Refuses negative points where the engine supports a check |  | `ConstraintsTest` |
| TC-EVT-241 | Stores points with one decimal and reads them back without float error |  | `ConstraintsTest` |
| TC-EVT-242 | Keeps half days as one decimal |  | `ConstraintsTest` |
| TC-EVT-243 | Stores a schedule change once and refuses to change or delete it |  | `ConstraintsTest` |
| TC-EVT-244 | Soft deletes events, sessions and entries |  | `ConstraintsTest` |
| TC-EVT-245 | Applies the documented event, session and entry rights per role | Yes | `EventsPoliciesTest` |
| TC-EVT-246 | Applies the documented points table and assignment rights per role | Yes | `EventsPoliciesTest` |
| TC-EVT-247 | Denies a guest every ability | Yes | `EventsPoliciesTest` |
| TC-EVT-248 | Lets staff view any record and a volunteer only the records of an assigned event | Yes | `EventsPoliciesTest` |
| TC-EVT-249 | Lets a volunteer view only an own assignment while staff view any |  | `EventsPoliciesTest` |
| TC-EVT-250 | Lets only a volunteer list the own assignments | Yes | `EventsPoliciesTest` |
| TC-EVT-251 | Lets only COA and the system move the result pointers of an event | Yes | `EventsPoliciesTest` |
| TC-EVT-252 | Answers the same for a user and for the actor data of that user | Yes | `EventsPoliciesTest` |
| TC-EVT-253 | Binds the contracts of Events and the tie-break option contract of Editions | Yes | `EventsFeatureProviderTest` |
| TC-EVT-254 | Resolves the result guard to an implementation of the contract |  | `EventsFeatureProviderTest` |
| TC-EVT-255 | Registers the matching policy for each model of Events | Yes | `EventsFeatureProviderTest` |
| TC-EVT-256 | Registers the volunteer assignments route in the api group |  | `EventsFeatureProviderTest` |
| TC-EVT-257 | Binds the availability contract to the Eloquent implementation |  | `EloquentEventAvailabilityTest` |
| TC-EVT-258 | Accepts results for an event of an edition that is not closed | Yes | `EloquentEventAvailabilityTest` |
| TC-EVT-259 | Refuses results for an event of a closed edition | Yes | `EloquentEventAvailabilityTest` |
| TC-EVT-260 | Refuses results for a soft-deleted event |  | `EloquentEventAvailabilityTest` |
| TC-EVT-261 | Refuses results for an unknown event | Yes | `EloquentEventAvailabilityTest` |
| TC-EVT-262 | Does not count the event lock, which Submissions checks on its own |  | `EloquentEventAvailabilityTest` |
| TC-EVT-263 | Does not count an official version either |  | `EloquentEventAvailabilityTest` |
| TC-EVT-264 | Looks at the edition of the event asked about and not at another one |  | `EloquentEventAvailabilityTest` |
| TC-EVT-265 | Answers with a single query |  | `EloquentEventAvailabilityTest` |
| TC-EVT-266 | Treats an event as open again after its closed edition is reopened |  | `EloquentEventAvailabilityTest` |
| TC-EVT-267 | Binds the event catalog contract to the Eloquent implementation |  | `EloquentEventCatalogTest` |
| TC-EVT-268 | Finds an event with its category name and result pointers |  | `EloquentEventCatalogTest` |
| TC-EVT-269 | Does not find an unknown or deleted event |  | `EloquentEventCatalogTest` |
| TC-EVT-270 | Lists the events of one edition by name |  | `EloquentEventCatalogTest` |
| TC-EVT-271 | Lists the events of the edition the current edition contract returns |  | `EloquentEventCatalogTest` |
| TC-EVT-272 | Follows the edition the current edition contract selects |  | `EloquentEventCatalogTest` |
| TC-EVT-273 | Lists no events for the current edition when none is current |  | `EloquentEventCatalogTest` |
| TC-EVT-274 | Lists the ids of every event of an edition including deleted ones |  | `EloquentEventCatalogTest` |
| TC-EVT-275 | Flags an event of a rehearsal edition and not one of a real edition when it finds an event |  | `EloquentEventCatalogTest` |
| TC-EVT-276 | Flags every event of an edition by the kind of that edition | Yes | `EloquentEventCatalogTest` |
| TC-EVT-277 | Flags the events of the current edition by its kind | Yes | `EloquentEventCatalogTest` |
| TC-EVT-278 | Reads the edition once for a whole list and not once per event |  | `EloquentEventCatalogTest` |
| TC-EVT-279 | Does not flag an event whose edition is unknown to the edition contract |  | `EloquentEventCatalogTest` |
| TC-EVT-280 | Searches the events of the current edition by part of the name |  | `EloquentEventCatalogTest` |
| TC-EVT-281 | Treats percent and underscore in the term as plain characters |  | `EloquentEventCatalogTest` |
| TC-EVT-282 | Limits the search and orders it by name |  | `EloquentEventCatalogTest` |
| TC-EVT-283 | Searches nothing when no edition is current |  | `EloquentEventCatalogTest` |
| TC-EVT-284 | Lists the entries of an event with department details and team colours |  | `EloquentEventCatalogTest` |
| TC-EVT-285 | Leaves out deleted entries and entries of other events |  | `EloquentEventCatalogTest` |
| TC-EVT-286 | Lists the sessions of an event in time order with venue names |  | `EloquentEventCatalogTest` |
| TC-EVT-287 | Returns the points table in integer tenths keyed by rank |  | `EloquentEventCatalogTest` |
| TC-EVT-288 | Binds the volunteer contract to the Eloquent implementation |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-289 | Puts an event with a session today in the Today list | Yes | `EloquentEventsForVolunteerTest` |
| TC-EVT-290 | Keeps an event in the Today list while a session that started earlier is in progress |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-291 | Puts an event whose next session is after today in the Upcoming list | Yes | `EloquentEventsForVolunteerTest` |
| TC-EVT-292 | Puts an event without sessions in the Upcoming list |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-293 | Puts an event whose sessions are all before today in the Finished list |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-294 | Puts a locked event in the Finished list even when sessions remain |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-295 | Prefers Today over Upcoming and Upcoming over Finished when sessions mix |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-296 | Returns every assignment without a bucket, soonest next session first and events with nothing ahead last |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-297 | Describes each assignment with category, primary flag, next session, venue and lock |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-298 | Flags the assignments of a rehearsal edition and leaves the real ones unflagged |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-299 | Keeps the rehearsal flag when a bucket is asked for |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-300 | Reads the editions once however many events the volunteer has |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-301 | Uses the venue of the next session |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-302 | Returns only the assignments of the volunteer and skips deleted events |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-303 | Ignores deleted sessions when it sorts an event into a bucket |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-304 | Tells whether a volunteer is assigned to an event |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-305 | Lists the volunteers assigned to an event, lowest user id first |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-306 | Lists the primary and the other volunteers and leaves out nobody who is assigned |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-307 | Leaves out the volunteers of other events |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-308 | Returns an empty list for an event without volunteers or an unknown id | Yes | `EloquentEventsForVolunteerTest` |
| TC-EVT-309 | Returns an empty list for zero and a negative id | Yes | `EloquentEventsForVolunteerTest` |
| TC-EVT-310 | No longer lists a volunteer whose assignment was removed |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-311 | Lists no volunteers for a deleted event, matching who counts as assigned |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-312 | Lists the volunteers of an event with a single query |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-313 | Returns whole numbers for the ids |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-314 | Returns the full event detail of an assigned event only |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-315 | Returns no detail for a deleted event |  | `EloquentEventsForVolunteerTest` |
| TC-EVT-316 | Binds the tie-break option contract of Editions to the Events implementation |  | `EloquentTieBreakParameterOptionsTest` |
| TC-EVT-317 | Lists the events of one edition by name for the event rank rule |  | `EloquentTieBreakParameterOptionsTest` |
| TC-EVT-318 | Lists the categories for the category points rule |  | `EloquentTieBreakParameterOptionsTest` |
| TC-EVT-319 | Checks that an event belongs to an edition |  | `EloquentTieBreakParameterOptionsTest` |
| TC-EVT-320 | Checks that a category exists |  | `EloquentTieBreakParameterOptionsTest` |
| TC-EVT-321 | Reads an event form into typed values |  | `FormDataTest` |
| TC-EVT-322 | Reads a missing or empty release delay and category as no value |  | `FormDataTest` |
| TC-EVT-323 | Refuses an unknown policy or format with a field error | Yes | `FormDataTest` |
| TC-EVT-324 | Reads a session form and normalizes the moments to UTC |  | `FormDataTest` |
| TC-EVT-325 | Reads empty optional session fields as null |  | `FormDataTest` |
| TC-EVT-326 | Refuses a session form without a start or with an unreadable date | Yes | `FormDataTest` |
| TC-EVT-327 | Reads entry rows and skips rows without a department |  | `FormDataTest` |
| TC-EVT-328 | Reads volunteer rows and skips rows without a user |  | `FormDataTest` |
| TC-EVT-329 | Reads points rows into integer tenths |  | `FormDataTest` |
| TC-EVT-330 | Refuses points rows that cannot be read | Yes | `FormDataTest` |
| TC-EVT-331 | Is a result guard |  | `NoEventResultsTest` |
| TC-EVT-332 | Reports no results for any event | Yes | `NoEventResultsTest` |
| TC-EVT-333 | Converts integer tenths to a decimal string with one decimal | Yes | `PointsFormatTest` |
| TC-EVT-334 | Converts a stored decimal string to integer tenths | Yes | `PointsFormatTest` |
| TC-EVT-335 | Parses user input into integer tenths without float arithmetic | Yes | `PointsFormatTest` |
| TC-EVT-336 | Round trips every tenth up to the column maximum |  | `PointsFormatTest` |
| TC-EVT-337 | Normalizes valid rows into tenths keyed by rank in rank order |  | `PointsTableWriterTest` |
| TC-EVT-338 | Treats no rows as an empty table |  | `PointsTableWriterTest` |
| TC-EVT-339 | Accepts a table with exactly 100 ranks |  | `PointsTableWriterTest` |
| TC-EVT-340 | Rejects rows that break a rule with the matching message | Yes | `PointsTableWriterTest` |
| TC-EVT-341 | Rejects more than 100 rows |  | `PointsTableWriterTest` |
| TC-EVT-342 | Describes tenths as decimal strings keyed by rank |  | `PointsTableWriterTest` |

## Submissions

Tests for what volunteers send: results, edits inside the edit window, forfeit reports and photos. They check that a retry is accepted only once, that photos are the right type and size, and that the content of a sent result can never be changed afterwards.

Table: Test cases in the Submissions area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-SUB-001 | Stores the photo of a forfeit report on the private disk against the report |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-002 | Refuses a photo for a report of a closed edition and keeps no file |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-003 | Answers 404 and audits when the volunteer is no longer assigned to the event of the report |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-004 | Refuses a fourth photo for the report |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-005 | Refuses a file that is not a photo |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-006 | Takes no photo once COA resolved the report |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-007 | Answers 404 and audits when the report belongs to another volunteer |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-008 | Refuses the staff roles | Yes | `AttachForfeitPhotoActionTest` |
| TC-SUB-009 | Removes the stored file when the audit row cannot be written |  | `AttachForfeitPhotoActionTest` |
| TC-SUB-010 | Stores a re-encoded photo on the private disk and records it against the version |  | `AttachPhotoActionTest` |
| TC-SUB-011 | Counts the photo as received and no longer pending once all expected photos arrived |  | `AttachPhotoActionTest` |
| TC-SUB-012 | Accepts a webp photo and keeps its type |  | `AttachPhotoActionTest` |
| TC-SUB-013 | Strips the exif block of the photo |  | `AttachPhotoActionTest` |
| TC-SUB-014 | Audits the photo against the result version |  | `AttachPhotoActionTest` |
| TC-SUB-015 | Takes photos while the result waits for review | Yes | `AttachPhotoActionTest` |
| TC-SUB-016 | Accepts a photo for an approved or locked result as late evidence and tells the staff | Yes | `AttachPhotoActionTest` |
| TC-SUB-017 | Does not announce late evidence for a normal score sheet |  | `AttachPhotoActionTest` |
| TC-SUB-018 | Refuses a fourth photo and keeps no file for it |  | `AttachPhotoActionTest` |
| TC-SUB-019 | Refuses a file that is not a photo whatever it is called | Yes | `AttachPhotoActionTest` |
| TC-SUB-020 | Refuses a photo above 1.5 MB |  | `AttachPhotoActionTest` |
| TC-SUB-021 | Refuses a photo for a version that is closed to evidence | Yes | `AttachPhotoActionTest` |
| TC-SUB-022 | Refuses a photo for a result of a closed edition and keeps no file | Yes | `AttachPhotoActionTest` |
| TC-SUB-023 | Answers 404 and audits when the volunteer is no longer assigned to the event |  | `AttachPhotoActionTest` |
| TC-SUB-024 | Still takes late evidence for a locked result of an event that is locked |  | `AttachPhotoActionTest` |
| TC-SUB-025 | Answers 404 and audits when the version belongs to another volunteer |  | `AttachPhotoActionTest` |
| TC-SUB-026 | Answers 404 for a version that does not exist |  | `AttachPhotoActionTest` |
| TC-SUB-027 | Refuses the staff roles | Yes | `AttachPhotoActionTest` |
| TC-SUB-028 | Removes the stored file when the audit row cannot be written |  | `AttachPhotoActionTest` |
| TC-SUB-029 | Counts the photos of the version only, not those of other versions |  | `AttachPhotoActionTest` |
| TC-SUB-030 | Stores a correction as a new approved version and supersedes the one under review |  | `CreateRevisionActionTest` |
| TC-SUB-031 | Audits a correction with the entries before and after and the supersession |  | `CreateRevisionActionTest` |
| TC-SUB-032 | Writes the reason of a correction into the correction row and the supersession row |  | `CreateRevisionActionTest` |
| TC-SUB-033 | Writes the reason of a reopen into its audit row | Yes | `CreateRevisionActionTest` |
| TC-SUB-034 | Writes no reason into the audit rows of a revision when none is given |  | `CreateRevisionActionTest` |
| TC-SUB-035 | Lets the system correct as well |  | `CreateRevisionActionTest` |
| TC-SUB-036 | Refuses a correction without the data the new approved version needs | Yes | `CreateRevisionActionTest` |
| TC-SUB-037 | Validates the corrected entries like a submission |  | `CreateRevisionActionTest` |
| TC-SUB-038 | Accepts a disqualification inside a correction |  | `CreateRevisionActionTest` |
| TC-SUB-039 | Refuses a correction of a version that is not under review | Yes | `CreateRevisionActionTest` |
| TC-SUB-040 | Answers 409 with the newest version when the expected number is stale |  | `CreateRevisionActionTest` |
| TC-SUB-041 | Refuses every actor except COA and the system and audits the attempt | Yes | `CreateRevisionActionTest` |
| TC-SUB-042 | Answers 404 for a source version that does not exist |  | `CreateRevisionActionTest` |
| TC-SUB-043 | Reopens an approved or locked version as a new reopened copy and keeps the source official | Yes | `CreateRevisionActionTest` |
| TC-SUB-044 | Lets COA edit the entries of the reopened copy at once |  | `CreateRevisionActionTest` |
| TC-SUB-045 | Refuses a second reopen while a reopened copy exists |  | `CreateRevisionActionTest` |
| TC-SUB-046 | Refuses to reopen a version that is not approved or locked | Yes | `CreateRevisionActionTest` |
| TC-SUB-047 | Rolls the correction back when the audit row cannot be written |  | `CreateRevisionActionTest` |
| TC-SUB-048 | Replaces the submitted version with a new one inside the edit window |  | `EditResultActionTest` |
| TC-SUB-049 | Audits the supersession of the old version and the submission of the new one |  | `EditResultActionTest` |
| TC-SUB-050 | Leaves the photos on the version they were uploaded to |  | `EditResultActionTest` |
| TC-SUB-051 | Accepts an edit at the last second of the window and refuses it one second later |  | `EditResultActionTest` |
| TC-SUB-052 | Reads the edit window from the settings |  | `EditResultActionTest` |
| TC-SUB-053 | Answers 409 with the current version when the expected number is stale |  | `EditResultActionTest` |
| TC-SUB-054 | Answers 409 when the old version was already replaced |  | `EditResultActionTest` |
| TC-SUB-055 | Answers 409 once COA has taken the version in review or decided on it | Yes | `EditResultActionTest` |
| TC-SUB-056 | Answers 404 and audits when another volunteer tries to edit the version |  | `EditResultActionTest` |
| TC-SUB-057 | Answers 404 for a version that does not exist and for a system version |  | `EditResultActionTest` |
| TC-SUB-058 | Answers 404 when the volunteer is no longer assigned to the event |  | `EditResultActionTest` |
| TC-SUB-059 | Refuses the staff roles and audits the denied attempt | Yes | `EditResultActionTest` |
| TC-SUB-060 | Answers 409 when the event was locked meanwhile |  | `EditResultActionTest` |
| TC-SUB-061 | Refuses an edit when the edition was closed after the submission |  | `EditResultActionTest` |
| TC-SUB-062 | Edits while the edition of the event accepts results |  | `EditResultActionTest` |
| TC-SUB-063 | Asks the real availability and refuses an edit once the edition row is closed |  | `EditResultActionTest` |
| TC-SUB-064 | Rejects invalid content and keeps the old version untouched |  | `EditResultActionTest` |
| TC-SUB-065 | Returns the existing version when the same client uuid is edited again with the same content |  | `EditResultActionTest` |
| TC-SUB-066 | Refuses a client uuid reused for different content |  | `EditResultActionTest` |
| TC-SUB-067 | Rolls the supersession back when the audit row cannot be written |  | `EditResultActionTest` |
| TC-SUB-068 | Marks the due official final rankings as published and audits each one |  | `MarkVersionsPublishedActionTest` |
| TC-SUB-069 | Never publishes a version that is not yet due, is a round result or is not official | Yes | `MarkVersionsPublishedActionTest` |
| TC-SUB-070 | Sets the publication time once and never moves it |  | `MarkVersionsPublishedActionTest` |
| TC-SUB-071 | Stores a publication time given in another timezone as UTC |  | `MarkVersionsPublishedActionTest` |
| TC-SUB-072 | Refuses a publication time that has not come yet |  | `MarkVersionsPublishedActionTest` |
| TC-SUB-073 | Does nothing for an empty list |  | `MarkVersionsPublishedActionTest` |
| TC-SUB-074 | Lets only the system mark versions as published and audits the denied attempts | Yes | `MarkVersionsPublishedActionTest` |
| TC-SUB-075 | Rolls the publication back when an audit row cannot be written |  | `MarkVersionsPublishedActionTest` |
| TC-SUB-076 | Deletes the keys that have expired and keeps the others |  | `PruneIdempotencyKeysActionTest` |
| TC-SUB-077 | Returns zero when nothing has expired |  | `PruneIdempotencyKeysActionTest` |
| TC-SUB-078 | Is refused to every user role and leaves an audit row | Yes | `PruneIdempotencyKeysActionTest` |
| TC-SUB-079 | Runs from the console command as the system |  | `PruneIdempotencyKeysActionTest` |
| TC-SUB-080 | Deletes the result data and the photo files of the rehearsal edition |  | `PurgeResultsActionTest` |
| TC-SUB-081 | Keeps the scenario of the rehearsal edition |  | `PurgeResultsActionTest` |
| TC-SUB-082 | Leaves the results of other editions and their photos alone |  | `PurgeResultsActionTest` |
| TC-SUB-083 | Purges the results of events that were deleted from the rehearsal edition |  | `PurgeResultsActionTest` |
| TC-SUB-084 | Breaks the reopen chain before deleting so the self reference does not block it |  | `PurgeResultsActionTest` |
| TC-SUB-085 | Does nothing for an edition without events |  | `PurgeResultsActionTest` |
| TC-SUB-086 | Keeps a second event of the same edition intact until its own pass |  | `PurgeResultsActionTest` |
| TC-SUB-087 | Removes the photo files only after the surrounding transaction commits |  | `PurgeResultsActionTest` |
| TC-SUB-088 | Keeps the photo files when a later step rolls the purge back with the rows |  | `PurgeResultsActionTest` |
| TC-SUB-089 | Records the report as reported, audits it and tells the staff |  | `ReportForfeitActionTest` |
| TC-SUB-090 | Does not touch the results when a forfeit is reported |  | `ReportForfeitActionTest` |
| TC-SUB-091 | Lets the volunteer report a forfeit in a judged event |  | `ReportForfeitActionTest` |
| TC-SUB-092 | Rejects a reason that is too short or too long and an entry of another event | Yes | `ReportForfeitActionTest` |
| TC-SUB-093 | Accepts a reason of exactly 3 and exactly 1000 characters | Yes | `ReportForfeitActionTest` |
| TC-SUB-094 | Answers 404 and audits when the volunteer is not assigned to the event |  | `ReportForfeitActionTest` |
| TC-SUB-095 | Refuses a report for an event that takes no scores or is locked |  | `ReportForfeitActionTest` |
| TC-SUB-096 | Refuses a forfeit report when the edition of the event is closed |  | `ReportForfeitActionTest` |
| TC-SUB-097 | Refuses the staff roles and audits the denied attempt | Yes | `ReportForfeitActionTest` |
| TC-SUB-098 | Rolls the report back and dispatches nothing when the audit row cannot be written |  | `ReportForfeitActionTest` |
| TC-SUB-099 | Lets a COA member confirm or dismiss a reported forfeit once and audits the decision | Yes | `ResolveForfeitReportActionTest` |
| TC-SUB-100 | Lets the system resolve a report |  | `ResolveForfeitReportActionTest` |
| TC-SUB-101 | Answers 409 when the report was already resolved | Yes | `ResolveForfeitReportActionTest` |
| TC-SUB-102 | Refuses to resolve a report back to reported |  | `ResolveForfeitReportActionTest` |
| TC-SUB-103 | Answers 404 for a report that does not exist |  | `ResolveForfeitReportActionTest` |
| TC-SUB-104 | Refuses everyone except COA and the system and audits the denied attempt | Yes | `ResolveForfeitReportActionTest` |
| TC-SUB-105 | Keeps the report reported when the audit row cannot be written |  | `ResolveForfeitReportActionTest` |
| TC-SUB-106 | Records a submitted final ranking for the assigned volunteer |  | `SubmitResultActionTest` |
| TC-SUB-107 | Audits the submission with the entries in the same transaction |  | `SubmitResultActionTest` |
| TC-SUB-108 | Accepts a result for an informational round of the event |  | `SubmitResultActionTest` |
| TC-SUB-109 | Keeps a round and the final ranking apart so both can be submitted |  | `SubmitResultActionTest` |
| TC-SUB-110 | Stores a tie by sharing the rank and a forfeit without a rank |  | `SubmitResultActionTest` |
| TC-SUB-111 | Numbers the next version after the highest one of the scope, rejected and superseded included |  | `SubmitResultActionTest` |
| TC-SUB-112 | Refuses a second result while the scope is in review or official | Yes | `SubmitResultActionTest` |
| TC-SUB-113 | Lets a volunteer submit a new version after a rejection |  | `SubmitResultActionTest` |
| TC-SUB-114 | Refuses a result that another assigned volunteer already submitted |  | `SubmitResultActionTest` |
| TC-SUB-115 | Converts a lost version number race into a conflict |  | `SubmitResultActionTest` |
| TC-SUB-116 | Returns the stored version when the same client uuid is sent again with the same content |  | `SubmitResultActionTest` |
| TC-SUB-117 | Refuses a client uuid that was used for different content |  | `SubmitResultActionTest` |
| TC-SUB-118 | Refuses a client uuid that belongs to another volunteer |  | `SubmitResultActionTest` |
| TC-SUB-119 | Refuses every role except an assigned volunteer and audits the denied attempt | Yes | `SubmitResultActionTest` |
| TC-SUB-120 | Refuses a judge actor |  | `SubmitResultActionTest` |
| TC-SUB-121 | Answers 404 and audits when the volunteer is not assigned to the event |  | `SubmitResultActionTest` |
| TC-SUB-122 | Answers 404 for an event that does not exist |  | `SubmitResultActionTest` |
| TC-SUB-123 | Refuses a result for an event that takes no scores |  | `SubmitResultActionTest` |
| TC-SUB-124 | Refuses a result for a locked event with a conflict |  | `SubmitResultActionTest` |
| TC-SUB-125 | Refuses a result when the edition of the event is closed | Yes | `SubmitResultActionTest` |
| TC-SUB-126 | Takes a result while the edition of the event accepts results |  | `SubmitResultActionTest` |
| TC-SUB-127 | Asks the real availability and refuses an event of a closed edition but takes one of an active edition |  | `SubmitResultActionTest` |
| TC-SUB-128 | Tells an unassigned volunteer nothing about a closed edition |  | `SubmitResultActionTest` |
| TC-SUB-129 | Leaves the results of a judged event to the judging tabulation |  | `SubmitResultActionTest` |
| TC-SUB-130 | Leaves a judged round to the judging tabulation but lets a volunteer submit an informational round of a judged event |  | `SubmitResultActionTest` |
| TC-SUB-131 | Lets the system submit the tabulated result of a judged event without a user |  | `SubmitResultActionTest` |
| TC-SUB-132 | Refuses a round that belongs to another event or does not exist |  | `SubmitResultActionTest` |
| TC-SUB-133 | Rejects an invalid entry list with the field errors keyed by position | Yes | `SubmitResultActionTest` |
| TC-SUB-134 | Rejects too long remarks and a wrong number of expected photos | Yes | `SubmitResultActionTest` |
| TC-SUB-135 | Accepts remarks of exactly 2000 characters and three expected photos |  | `SubmitResultActionTest` |
| TC-SUB-136 | Supersedes the unreviewed version of the same scope when the system re-tabulates | Yes | `SubmitResultActionTest` |
| TC-SUB-137 | Does not let the system replace an official or reopened version | Yes | `SubmitResultActionTest` |
| TC-SUB-138 | Never lets a volunteer replace a submitted version |  | `SubmitResultActionTest` |
| TC-SUB-139 | Rolls everything back and dispatches nothing when the audit row cannot be written |  | `SubmitResultActionTest` |
| TC-SUB-140 | Stores the device time of the submission only for display |  | `SubmitResultActionTest` |
| TC-SUB-141 | Moves a version along the state machine only from the states the transition allows | Yes | `TransitionResultVersionActionTest` |
| TC-SUB-142 | Writes the audit action that names the transition | Yes | `TransitionResultVersionActionTest` |
| TC-SUB-143 | Writes the reason of the transition into its audit row | Yes | `TransitionResultVersionActionTest` |
| TC-SUB-144 | Writes no reason into the audit row when none is given | Yes | `TransitionResultVersionActionTest` |
| TC-SUB-145 | Keeps the reason out of the stored version and out of the returned data |  | `TransitionResultVersionActionTest` |
| TC-SUB-146 | Lets the system write the reason of a transition as well |  | `TransitionResultVersionActionTest` |
| TC-SUB-147 | Stamps the approval time and the release time and stores them in UTC |  | `TransitionResultVersionActionTest` |
| TC-SUB-148 | Stamps the lock time and nothing else on a lock |  | `TransitionResultVersionActionTest` |
| TC-SUB-149 | Requires a release time to approve | Yes | `TransitionResultVersionActionTest` |
| TC-SUB-150 | Answers 409 with the newest version of the scope when the expected number is stale |  | `TransitionResultVersionActionTest` |
| TC-SUB-151 | Lets the second of two COA members who act at once see the current state |  | `TransitionResultVersionActionTest` |
| TC-SUB-152 | Keeps the scopes of one event apart when it looks for the newest version |  | `TransitionResultVersionActionTest` |
| TC-SUB-153 | Lets a COA member and the system call it and refuses everyone else with an audit row |  | `TransitionResultVersionActionTest` |
| TC-SUB-154 | Answers 404 for a version that does not exist |  | `TransitionResultVersionActionTest` |
| TC-SUB-155 | Leaves the version untouched when the audit row cannot be written |  | `TransitionResultVersionActionTest` |
| TC-SUB-156 | Stores the photo and answers 201 with an allow listed resource that never exposes the path |  | `AttachmentApiTest` |
| TC-SUB-157 | Replays the stored response for the same key and file without storing a second photo |  | `AttachmentApiTest` |
| TC-SUB-158 | Answers 422 idempotency-key-reused when the same key carries another file |  | `AttachmentApiTest` |
| TC-SUB-159 | Requires an idempotency key |  | `AttachmentApiTest` |
| TC-SUB-160 | Answers 415 for a script renamed to a photo, 413 above 1.5 MB and 422 without a file |  | `AttachmentApiTest` |
| TC-SUB-161 | Answers 422 for a fourth photo |  | `AttachmentApiTest` |
| TC-SUB-162 | Accepts a photo for an approved result as late evidence |  | `AttachmentApiTest` |
| TC-SUB-163 | Answers 409 for a rejected result |  | `AttachmentApiTest` |
| TC-SUB-164 | Answers 404 to another volunteer, for an unknown version and for a non numeric id |  | `AttachmentApiTest` |
| TC-SUB-165 | Answers 401 without a token and 403 for a staff account |  | `AttachmentApiTest` |
| TC-SUB-166 | Streams the photo to its owner with private, no sniff headers |  | `AttachmentApiTest` |
| TC-SUB-167 | Answers 404 to another volunteer for the photo of someone else and audits it |  | `AttachmentApiTest` |
| TC-SUB-168 | Answers 404 for an unknown or non numeric attachment and 404 when the file is gone |  | `AttachmentApiTest` |
| TC-SUB-169 | Answers 401 to a guest and 403 to a token without the volunteer ability on the photo route |  | `AttachmentApiTest` |
| TC-SUB-170 | Lets the policy decide for a staff account that holds a volunteer token |  | `AttachmentApiTest` |
| TC-SUB-171 | Lets every staff role open a photo through the session route | Yes | `AttachmentApiTest` |
| TC-SUB-172 | Answers a browser guest on the session route with a plain 401 and never a redirect or a server error |  | `AttachmentApiTest` |
| TC-SUB-173 | Keeps the session route closed to a guest and to a volunteer who is not the owner |  | `AttachmentApiTest` |
| TC-SUB-174 | Answers 200 with the new version that supersedes the old one |  | `EditResultApiTest` |
| TC-SUB-175 | Answers 422 when the expected version number is missing or the content is not valid |  | `EditResultApiTest` |
| TC-SUB-176 | Answers 422 for a raw score the parser would have read as zero | Yes | `EditResultApiTest` |
| TC-SUB-177 | Answers 409 with the current state when the expected number is stale |  | `EditResultApiTest` |
| TC-SUB-178 | Answers 409 once COA took the result in review |  | `EditResultApiTest` |
| TC-SUB-179 | Answers 409 and says it is not retryable for a result that was already decided | Yes | `EditResultApiTest` |
| TC-SUB-180 | Answers 403 with the reason once the edit window is closed |  | `EditResultApiTest` |
| TC-SUB-181 | Answers 404 to another volunteer and for an id that does not exist, and audits the first |  | `EditResultApiTest` |
| TC-SUB-182 | Answers 401 without a token and 403 for a staff account |  | `EditResultApiTest` |
| TC-SUB-183 | Returns the same version when the edit is sent again with the same client uuid |  | `EditResultApiTest` |
| TC-SUB-184 | Does not take an idempotency key header on the edit route |  | `EditResultApiTest` |
| TC-SUB-185 | Answers 201 with the report resource |  | `ForfeitApiTest` |
| TC-SUB-186 | Replays the stored response for the same key and payload |  | `ForfeitApiTest` |
| TC-SUB-187 | Answers 422 for the same key with another payload |  | `ForfeitApiTest` |
| TC-SUB-188 | Requires the key, the entry and a reason of 3 to 1000 characters |  | `ForfeitApiTest` |
| TC-SUB-189 | Answers 422 for an entry of another event |  | `ForfeitApiTest` |
| TC-SUB-190 | Answers 404 when the volunteer is not assigned and 403 for a staff account |  | `ForfeitApiTest` |
| TC-SUB-191 | Takes the photo of the report and answers 201 |  | `ForfeitApiTest` |
| TC-SUB-192 | Replays the stored response when the same photo is sent again |  | `ForfeitApiTest` |
| TC-SUB-193 | Answers 404 to another volunteer, 415 for a script and 409 once resolved |  | `ForfeitApiTest` |
| TC-SUB-194 | Answers 404 for a report id that is not a number |  | `ForfeitApiTest` |
| TC-SUB-195 | Stores the key with the actor, the route, the request hash, the status and the body |  | `IdempotencyMiddlewareTest` |
| TC-SUB-196 | Stores the key in lower case so a retry in capitals still matches |  | `IdempotencyMiddlewareTest` |
| TC-SUB-197 | Does not depend on the order of the keys in the payload |  | `IdempotencyMiddlewareTest` |
| TC-SUB-198 | Treats a different order of a list as a different payload |  | `IdempotencyMiddlewareTest` |
| TC-SUB-199 | Replays the winner when another request stored the same key while this one was processing |  | `IdempotencyMiddlewareTest` |
| TC-SUB-200 | Refuses with 422 when the key stored meanwhile belongs to a different payload |  | `IdempotencyMiddlewareTest` |
| TC-SUB-201 | Answers 409 while the same key is still being processed by another request |  | `IdempotencyMiddlewareTest` |
| TC-SUB-202 | Releases the lock after a request so the next one with the key is not held up |  | `IdempotencyMiddlewareTest` |
| TC-SUB-203 | Never stores the photo bytes in the stored response |  | `IdempotencyMiddlewareTest` |
| TC-SUB-204 | Serialises a result version with exactly the documented fields and no internal one |  | `ResourceShapesTest` |
| TC-SUB-205 | Serialises an attachment without its disk, path or hash |  | `ResourceShapesTest` |
| TC-SUB-206 | Serialises a forfeit report without the reporter |  | `ResourceShapesTest` |
| TC-SUB-207 | Serialises the volunteer event with the documented fields only |  | `ResourceShapesTest` |
| TC-SUB-208 | Serialises the rehearsal flag of the edition as a boolean | Yes | `ResourceShapesTest` |
| TC-SUB-209 | Serialises an event without rounds as an empty list |  | `ResourceShapesTest` |
| TC-SUB-210 | Keeps the official version and the performance order of a round out of the volunteer event |  | `ResourceShapesTest` |
| TC-SUB-211 | Does not leak the lock of the event, its official version or its release delay |  | `ResourceShapesTest` |
| TC-SUB-212 | Serves the attachment route only to an active staff account that has changed its issued password |  | `StaffAttachmentAccountStateTest` |
| TC-SUB-213 | Refuses a deactivated staff account that still holds a session |  | `StaffAttachmentAccountStateTest` |
| TC-SUB-214 | Refuses a staff account that must still change its issued password |  | `StaffAttachmentAccountStateTest` |
| TC-SUB-215 | Answers a guest with 401 |  | `StaffAttachmentAccountStateTest` |
| TC-SUB-216 | Creates the result and answers 201 with the volunteer resource |  | `SubmitResultApiTest` |
| TC-SUB-217 | Keeps a fractional raw score exact |  | `SubmitResultApiTest` |
| TC-SUB-218 | Stores a raw score sent as a plain decimal string exactly |  | `SubmitResultApiTest` |
| TC-SUB-219 | Never stores a score the request rule refuses as zero | Yes | `SubmitResultApiTest` |
| TC-SUB-220 | Audits the submission with the request metadata of the actor |  | `SubmitResultApiTest` |
| TC-SUB-221 | Replays the stored response with 200 for the same key and payload and writes nothing new |  | `SubmitResultApiTest` |
| TC-SUB-222 | Answers 422 idempotency-key-reused for the same key with a different payload |  | `SubmitResultApiTest` |
| TC-SUB-223 | Refuses a key that another volunteer or another event already used |  | `SubmitResultApiTest` |
| TC-SUB-224 | Requires an idempotency key that is a version 4 uuid | Yes | `SubmitResultApiTest` |
| TC-SUB-225 | Does not remember a failed request so the corrected one can use the same key |  | `SubmitResultApiTest` |
| TC-SUB-226 | Expires a stored key after the retention period |  | `SubmitResultApiTest` |
| TC-SUB-227 | Answers 422 with field errors keyed by position when the ranking is not valid |  | `SubmitResultApiTest` |
| TC-SUB-228 | Answers 422 for input the request cannot even parse | Yes | `SubmitResultApiTest` |
| TC-SUB-229 | Answers 422 for an empty body |  | `SubmitResultApiTest` |
| TC-SUB-230 | Answers 409 with the current state when the scope is already taken |  | `SubmitResultApiTest` |
| TC-SUB-231 | Says a scope conflict is not retryable whichever version holds the scope | Yes | `SubmitResultApiTest` |
| TC-SUB-232 | Answers 409 for a locked event and says it is not retryable |  | `SubmitResultApiTest` |
| TC-SUB-233 | Answers 409 for a closed edition and says it is not retryable |  | `SubmitResultApiTest` |
| TC-SUB-234 | Answers 404 and audits when the volunteer is not assigned, and never confirms that the event exists |  | `SubmitResultApiTest` |
| TC-SUB-235 | Answers 403 for a judged event |  | `SubmitResultApiTest` |
| TC-SUB-236 | Answers 404 for an event id that is not a number |  | `SubmitResultApiTest` |
| TC-SUB-237 | Answers 401 without a token and for a malformed, expired or revoked one |  | `SubmitResultApiTest` |
| TC-SUB-238 | Answers 403 for a token without the volunteer ability |  | `SubmitResultApiTest` |
| TC-SUB-239 | Answers 403 and audits a staff account even when its token carries the volunteer ability | Yes | `SubmitResultApiTest` |
| TC-SUB-240 | Blocks a volunteer who still has to change the password |  | `SubmitResultApiTest` |
| TC-SUB-241 | Limits writes per token and answers with a rate limit problem |  | `SubmitResultApiTest` |
| TC-SUB-242 | Only answers POST on the create route | Yes | `SubmitResultApiTest` |
| TC-SUB-243 | Accepts a result for an informational round |  | `SubmitResultApiTest` |
| TC-SUB-244 | Lists the history of the volunteer with the result version resource and the paging meta |  | `VolunteerReadApiTest` |
| TC-SUB-245 | Lists only the results of the token holder |  | `VolunteerReadApiTest` |
| TC-SUB-246 | Returns an empty list for a volunteer without results |  | `VolunteerReadApiTest` |
| TC-SUB-247 | Pages the history with a cursor of 25 by default and 100 at most |  | `VolunteerReadApiTest` |
| TC-SUB-248 | Answers 422 for a limit outside 1 to 100 and for a since that is not a date | Yes | `VolunteerReadApiTest` |
| TC-SUB-249 | Returns the changes after a moment, oldest first, for a client that reconnects |  | `VolunteerReadApiTest` |
| TC-SUB-250 | Reads the history with a fixed number of queries |  | `VolunteerReadApiTest` |
| TC-SUB-251 | Answers 401 for a guest and 403 for a staff account on the history |  | `VolunteerReadApiTest` |
| TC-SUB-252 | Limits reads per token with a rate limit problem |  | `VolunteerReadApiTest` |
| TC-SUB-253 | Shows the event with sessions, entries, the points table and the latest version of each scope |  | `VolunteerReadApiTest` |
| TC-SUB-254 | Shows an empty latest list for an event without results |  | `VolunteerReadApiTest` |
| TC-SUB-255 | Lists the rounds of the event in sequence order with the fields the app needs to enter a round result |  | `VolunteerReadApiTest` |
| TC-SUB-256 | Shows no rounds for an event that has none |  | `VolunteerReadApiTest` |
| TC-SUB-257 | Never shows a round of another event, not even one the volunteer is assigned to |  | `VolunteerReadApiTest` |
| TC-SUB-258 | Does not read or reveal any round for an event the volunteer is not assigned to |  | `VolunteerReadApiTest` |
| TC-SUB-259 | Asks the round catalog once, for the event that was requested |  | `VolunteerReadApiTest` |
| TC-SUB-260 | Flags an event of a rehearsal edition and not one of a real edition |  | `VolunteerReadApiTest` |
| TC-SUB-261 | Answers 404 for an event the volunteer is not assigned to and for one that does not exist |  | `VolunteerReadApiTest` |
| TC-SUB-262 | Answers 401 and 403 on the event detail |  | `VolunteerReadApiTest` |
| TC-SUB-263 | Blocks a volunteer who still has to change the password from the reads |  | `VolunteerReadApiTest` |
| TC-SUB-264 | Shows every submission and status change of the current edition and nothing that is history |  | `ResultFeedResourceTest` |
| TC-SUB-265 | Badges each version with the tag of the notification template | Yes | `ResultFeedResourceTest` |
| TC-SUB-266 | Draws the result path under the status and keeps the badge alone for a rejected result |  | `ResultFeedResourceTest` |
| TC-SUB-267 | Is headed Live feed without the stock breadcrumb |  | `ResultFeedResourceTest` |
| TC-SUB-268 | Shows the unverified warning on unverified results only | Yes | `ResultFeedResourceTest` |
| TC-SUB-269 | Lists the event, its category, the scope and the ranks |  | `ResultFeedResourceTest` |
| TC-SUB-270 | Builds the copy summary from the template of the notification document |  | `ResultFeedResourceTest` |
| TC-SUB-271 | Builds the copy summary of an unverified and of a corrected result |  | `ResultFeedResourceTest` |
| TC-SUB-272 | Copies the summary with the clipboard support of the table, not custom script |  | `ResultFeedResourceTest` |
| TC-SUB-273 | Filters by status, category and day |  | `ResultFeedResourceTest` |
| TC-SUB-274 | Treats the day filter in Manila time |  | `ResultFeedResourceTest` |
| TC-SUB-275 | Puts the latest activity first and pages with a cursor |  | `ResultFeedResourceTest` |
| TC-SUB-276 | Encodes markup in names instead of rendering it |  | `ResultFeedResourceTest` |
| TC-SUB-277 | Is read only and shows no photo |  | `ResultFeedResourceTest` |
| TC-SUB-278 | Stays closed to a volunteer |  | `ResultFeedResourceTest` |
| TC-SUB-279 | Looks the entries of an event up once however many versions it has |  | `ResultFeedResourceTest` |
| TC-SUB-280 | Gives every version state a label, a colour and an icon |  | `ResultListsPolishTest` |
| TC-SUB-281 | Puts both result screens in the Results navigation group |  | `ResultListsPolishTest` |
| TC-SUB-282 | Shows an empty state with an explanation |  | `ResultListsPolishTest` |
| TC-SUB-283 | Shows the category under the event and the state as an enum badge |  | `ResultListsPolishTest` |
| TC-SUB-284 | Shows an empty state with an explanation |  | `ResultListsPolishTest` |
| TC-SUB-285 | Shows the category under the event and keeps the category column available |  | `ResultListsPolishTest` |
| TC-SUB-286 | Shows the newest version of each scope of the events of the current edition |  | `ResultMonitorResourceTest` |
| TC-SUB-287 | Names the event, the scope, the state, who entered it, the photos and the age |  | `ResultMonitorResourceTest` |
| TC-SUB-288 | Draws the result path beside the state of each result |  | `ResultMonitorResourceTest` |
| TC-SUB-289 | Filters by state and by event |  | `ResultMonitorResourceTest` |
| TC-SUB-290 | Orders by the last change, newest first |  | `ResultMonitorResourceTest` |
| TC-SUB-291 | Encodes markup in names instead of rendering it |  | `ResultMonitorResourceTest` |
| TC-SUB-292 | Offers no way to create, edit or delete a result |  | `ResultMonitorResourceTest` |
| TC-SUB-293 | Stays closed to a volunteer and open to the staff roles |  | `ResultMonitorResourceTest` |
| TC-SUB-294 | Clamps a tampered page size to 100 |  | `ResultMonitorResourceTest` |
| TC-SUB-295 | Looks up names once per page whatever the number of rows |  | `ResultMonitorResourceTest` |
| TC-SUB-296 | Draws done, current and future checkpoints with text, shape and the current step marked | Yes | `ResultPathTest` |
| TC-SUB-297 | Counts the versions submitted per day of the last 14 days in the display timezone |  | `ResultsWidgetsTest` |
| TC-SUB-298 | Shows an empty state when nothing was submitted |  | `ResultsWidgetsTest` |
| TC-SUB-299 | Shows the data of a rehearsal edition without a heading suffix |  | `ResultsWidgetsTest` |
| TC-SUB-300 | Does not poll and spans two columns |  | `ResultsWidgetsTest` |
| TC-SUB-301 | Is visible to staff and forbidden to a volunteer |  | `ResultsWidgetsTest` |
| TC-SUB-302 | Counts the latest version of each event and round by state |  | `ResultsWidgetsTest` |
| TC-SUB-303 | Links to the result monitor |  | `ResultsWidgetsTest` |
| TC-SUB-304 | Shows an empty state without results |  | `ResultsWidgetsTest` |
| TC-SUB-305 | Shows the data of a rehearsal edition without a heading suffix |  | `ResultsWidgetsTest` |
| TC-SUB-306 | Does not poll and is forbidden to a volunteer |  | `ResultsWidgetsTest` |
| TC-SUB-307 | Counts the latest results waiting for COA and the ones sent back, highlighted while work waits |  | `ResultsWidgetsTest` |
| TC-SUB-308 | Says that nothing waits when every result is settled |  | `ResultsWidgetsTest` |
| TC-SUB-309 | Shows a rehearsal edition without a heading suffix |  | `ResultsWidgetsTest` |
| TC-SUB-310 | Leads the SSG dashboard, refreshes every thirty seconds and is forbidden to a volunteer |  | `ResultsWidgetsTest` |
| TC-SUB-311 | Lists the eight most recently approved results, newest first |  | `ResultsWidgetsTest` |
| TC-SUB-312 | Shows the event, a status badge and the approval time without any volunteer name |  | `ResultsWidgetsTest` |
| TC-SUB-313 | Links to the live feed |  | `ResultsWidgetsTest` |
| TC-SUB-314 | Shows an empty state before anything is approved |  | `ResultsWidgetsTest` |
| TC-SUB-315 | Shows the results of a rehearsal edition without a heading suffix |  | `ResultsWidgetsTest` |
| TC-SUB-316 | Does not poll, is forbidden to a volunteer and sits last |  | `ResultsWidgetsTest` |
| TC-SUB-317 | Refuses to change the content of a result version that left draft | Yes | `ImmutabilityTest` |
| TC-SUB-318 | Lets the lifecycle columns of a result version move | Yes | `ImmutabilityTest` |
| TC-SUB-319 | Lets a draft version change its content |  | `ImmutabilityTest` |
| TC-SUB-320 | Never deletes a result version | Yes | `ImmutabilityTest` |
| TC-SUB-321 | Keeps the version out of reach of mass assignment for the columns only the actions set | Yes | `ImmutabilityTest` |
| TC-SUB-322 | Never updates or deletes a result entry |  | `ImmutabilityTest` |
| TC-SUB-323 | Keeps the score of an entry as a decimal with three places |  | `ImmutabilityTest` |
| TC-SUB-324 | Never updates or deletes an attachment |  | `ImmutabilityTest` |
| TC-SUB-325 | Lets a forfeit report change its status but nothing else and never be deleted |  | `ImmutabilityTest` |
| TC-SUB-326 | Stores a version number once per event and scope |  | `ImmutabilityTest` |
| TC-SUB-327 | Derives the scope key from the round, zero for the final ranking |  | `ImmutabilityTest` |
| TC-SUB-328 | Keeps client uuids unique but lets system versions have none |  | `ImmutabilityTest` |
| TC-SUB-329 | Lets an entry appear once per version |  | `ImmutabilityTest` |
| TC-SUB-330 | Casts the status of an entry and keeps ranks empty for entries without one |  | `ImmutabilityTest` |
| TC-SUB-331 | Reads the lifecycle timestamps as immutable dates |  | `ImmutabilityTest` |
| TC-SUB-332 | Grants each ability to exactly the roles the matrix names | Yes | `SubmissionsPoliciesTest` |
| TC-SUB-333 | Lets the system do what the pipeline needs and nothing a person does | Yes | `SubmissionsPoliciesTest` |
| TC-SUB-334 | Lets the system resolve forfeits and prune keys but not attach photos |  | `SubmissionsPoliciesTest` |
| TC-SUB-335 | Gives a judge nothing | Yes | `SubmissionsPoliciesTest` |
| TC-SUB-336 | Lets a volunteer view only the versions they created and staff view all |  | `SubmissionsPoliciesTest` |
| TC-SUB-337 | Binds the public contracts to their query implementations | Yes | `SubmissionsFeatureProviderTest` |
| TC-SUB-338 | Registers the no-reasons default for the rejection reasons that Verification replaces |  | `SubmissionsFeatureProviderTest` |
| TC-SUB-339 | Resolves the rejection reasons to an implementation of the contract in the application |  | `SubmissionsFeatureProviderTest` |
| TC-SUB-340 | Registers the policies of its models | Yes | `SubmissionsFeatureProviderTest` |
| TC-SUB-341 | Registers the results purger at position 20 |  | `SubmissionsFeatureProviderTest` |
| TC-SUB-342 | Registers the volunteer routes with their names | Yes | `SubmissionsFeatureProviderTest` |
| TC-SUB-343 | Protects every create route with the idempotency middleware | Yes | `SubmissionsFeatureProviderTest` |
| TC-SUB-344 | Keeps the staff attachment route behind the session guard and the volunteer routes behind the token guard |  | `SubmissionsFeatureProviderTest` |
| TC-SUB-345 | Registers the idempotency prune command |  | `SubmissionsFeatureProviderTest` |
| TC-SUB-346 | Knows an event without results |  | `EloquentEventResultGuardTest` |
| TC-SUB-347 | Sees a result version in any state | Yes | `EloquentEventResultGuardTest` |
| TC-SUB-348 | Sees a forfeit report on its own |  | `EloquentEventResultGuardTest` |
| TC-SUB-349 | Sees the evidence attached to a version or a report of the event |  | `EloquentEventResultGuardTest` |
| TC-SUB-350 | Does not count the results of another event |  | `EloquentEventResultGuardTest` |
| TC-SUB-351 | Asks the database one question |  | `EloquentEventResultGuardTest` |
| TC-SUB-352 | Stops the real delete event action once a submission exists |  | `EloquentEventResultGuardTest` |
| TC-SUB-353 | Lets the real delete event action remove an event that has no results |  | `EloquentEventResultGuardTest` |
| TC-SUB-354 | Returns nothing for an empty list of events | Yes | `EloquentOfficialResultsTest` |
| TC-SUB-355 | Official view holds the approved or locked final ranking of each event | Yes | `EloquentOfficialResultsTest` |
| TC-SUB-356 | Official view leaves out events without an approved final ranking and ignores rounds |  | `EloquentOfficialResultsTest` |
| TC-SUB-357 | Official view keeps the previous approved version official while a reopened copy is being edited |  | `EloquentOfficialResultsTest` |
| TC-SUB-358 | Official view follows a correction and tags it as corrected |  | `EloquentOfficialResultsTest` |
| TC-SUB-359 | Projected view adds the unreviewed final rankings | Yes | `EloquentOfficialResultsTest` |
| TC-SUB-360 | Projected view prefers the official version over a newer unreviewed one |  | `EloquentOfficialResultsTest` |
| TC-SUB-361 | Projected view skips rejected, reopened, superseded and discarded versions and rounds |  | `EloquentOfficialResultsTest` |
| TC-SUB-362 | Projected view takes the newest unreviewed version |  | `EloquentOfficialResultsTest` |
| TC-SUB-363 | Released view holds only versions that were published and never an approved one waiting for its time |  | `EloquentOfficialResultsTest` |
| TC-SUB-364 | Released view keeps the old published version public until the correction is published |  | `EloquentOfficialResultsTest` |
| TC-SUB-365 | Released view shows the previous ranks beside a correction published less than a day ago |  | `EloquentOfficialResultsTest` |
| TC-SUB-366 | Released view drops the previous ranks once a day has passed since the correction was published |  | `EloquentOfficialResultsTest` |
| TC-SUB-367 | Released view keeps the previous ranks right up to the end of the 24 hours |  | `EloquentOfficialResultsTest` |
| TC-SUB-368 | Released view shows no previous ranks beside a version that is not a correction |  | `EloquentOfficialResultsTest` |
| TC-SUB-369 | Released view treats the approved revision of a reopen as a correction |  | `EloquentOfficialResultsTest` |
| TC-SUB-370 | Released view ignores a round result that was published |  | `EloquentOfficialResultsTest` |
| TC-SUB-371 | Reads many events with a fixed number of queries in every view | Yes | `EloquentOfficialResultsTest` |
| TC-SUB-372 | Resolves to the Eloquent reader |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-373 | Lists the reports that still wait for COA, grouped by event, oldest first, with the documented fields |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-374 | Lists only the reports with the status reported |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-375 | Returns every requested event, with an empty list for one without a waiting report |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-376 | Leaves out the reports of events that were not asked for |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-377 | Reads the reports of many events with a single query and none for an empty request |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-378 | Asks for each event once however often its id is repeated |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-379 | Carries nothing but the report itself, no photo and no path |  | `EloquentPendingForfeitReportsTest` |
| TC-SUB-380 | Lists the approved and locked final rankings whose release time has come and that are not yet published |  | `EloquentReleasableResultsTest` |
| TC-SUB-381 | Includes a version whose release time is exactly now and leaves out one a second later |  | `EloquentReleasableResultsTest` |
| TC-SUB-382 | Leaves out published versions, round results and versions that are not official |  | `EloquentReleasableResultsTest` |
| TC-SUB-383 | Only looks at the events of the edition it is asked about |  | `EloquentReleasableResultsTest` |
| TC-SUB-384 | Reports the release time of the oldest due version |  | `EloquentReleasableResultsTest` |
| TC-SUB-385 | Finds no due version for an edition without events |  | `EloquentReleasableResultsTest` |
| TC-SUB-386 | Reads a version with its entries in the order they were stored and its received photos |  | `EloquentResultVersionsTest` |
| TC-SUB-387 | Returns null for a version that does not exist |  | `EloquentResultVersionsTest` |
| TC-SUB-388 | Reads a version for update exactly as it reads it for display and returns null for an unknown one |  | `EloquentResultVersionsTest` |
| TC-SUB-389 | Sees the state a concurrent change left behind when it reads for update |  | `EloquentResultVersionsTest` |
| TC-SUB-390 | Finds the newest version of a scope and keeps the scopes apart |  | `EloquentResultVersionsTest` |
| TC-SUB-391 | Lists the history of one scope newest first with every state |  | `EloquentResultVersionsTest` |
| TC-SUB-392 | Finds the newest version of every scope of an event keyed by round id, zero for the final ranking |  | `EloquentResultVersionsTest` |
| TC-SUB-393 | Lists the review queue oldest submission first |  | `EloquentResultVersionsTest` |
| TC-SUB-394 | Filters the review queue by state, event and creator and limits it |  | `EloquentResultVersionsTest` |
| TC-SUB-395 | Never returns more than 100 queue rows however large the limit |  | `EloquentResultVersionsTest` |
| TC-SUB-396 | Reads many versions with a fixed number of queries |  | `EloquentResultVersionsTest` |
| TC-SUB-397 | Reads the review queue with a fixed number of queries |  | `EloquentResultVersionsTest` |
| TC-SUB-398 | Lists the ids of every version of the asked events in any state and any scope |  | `EloquentResultVersionsTest` |
| TC-SUB-399 | Leaves out the versions of events that were not asked for and answers an unknown event with nothing |  | `EloquentResultVersionsTest` |
| TC-SUB-400 | Lists the ids of the events once however often an event is repeated |  | `EloquentResultVersionsTest` |
| TC-SUB-401 | Lists the ids of more than 100 versions without a limit |  | `EloquentResultVersionsTest` |
| TC-SUB-402 | Lists the ids of many events with a single query and none for an empty request |  | `EloquentResultVersionsTest` |
| TC-SUB-403 | Resolves to the Eloquent reader |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-404 | Groups the photos by version, oldest upload first, with the documented fields |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-405 | Returns every requested version, with an empty list for one that has no photo |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-406 | Leaves out the photos of versions that were not asked for and those of forfeit reports |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-407 | Reads the photos of many versions with a single query and none for an empty request |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-408 | Asks for each version once however often its id is repeated |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-409 | Never exposes the stored path, the disk or the content hash, and never even reads them |  | `EloquentVersionAttachmentsTest` |
| TC-SUB-410 | Lists the versions the volunteer created and no one else's |  | `VolunteerResultQueriesTest` |
| TC-SUB-411 | Shows the version COA corrected, but only in a scope the volunteer submitted to |  | `VolunteerResultQueriesTest` |
| TC-SUB-412 | Shows the approved revision of a reopen but never the reopened copy or a discarded one |  | `VolunteerResultQueriesTest` |
| TC-SUB-413 | Does not show a correction made before the volunteer submitted |  | `VolunteerResultQueriesTest` |
| TC-SUB-414 | Orders the history by the last change, newest first, and pages with a cursor |  | `VolunteerResultQueriesTest` |
| TC-SUB-415 | Returns the changes since a moment oldest first |  | `VolunteerResultQueriesTest` |
| TC-SUB-416 | Caps a page at 100 whatever limit is asked |  | `VolunteerResultQueriesTest` |
| TC-SUB-417 | Ignores a cursor that is not valid and starts at the first page |  | `VolunteerResultQueriesTest` |
| TC-SUB-418 | Adds the COA reason to a rejected version and to no other |  | `VolunteerResultQueriesTest` |
| TC-SUB-419 | Reads a page of history with a fixed number of queries |  | `VolunteerResultQueriesTest` |
| TC-SUB-420 | Refuses every actor except a volunteer to read the history and audits it | Yes | `VolunteerResultQueriesTest` |
| TC-SUB-421 | Shows the latest version of each scope of an event to an assigned volunteer |  | `VolunteerResultQueriesTest` |
| TC-SUB-422 | Hands the rounds of the event over in sequence order and never those of another event |  | `VolunteerResultQueriesTest` |
| TC-SUB-423 | Hands over no rounds for an event without any |  | `VolunteerResultQueriesTest` |
| TC-SUB-424 | Reads no round when the volunteer is not assigned to the event |  | `VolunteerResultQueriesTest` |
| TC-SUB-425 | Hides a reopened copy from the volunteer and keeps showing the approved version |  | `VolunteerResultQueriesTest` |
| TC-SUB-426 | Adds the rejection reason to the latest version when it was rejected |  | `VolunteerResultQueriesTest` |
| TC-SUB-427 | Answers 404 and audits when the event is not one of the volunteer's |  | `VolunteerResultQueriesTest` |
| TC-SUB-428 | Refuses the staff roles for the event detail | Yes | `VolunteerResultQueriesTest` |
| TC-SUB-429 | Turns an input number into integer thousandths without float drift | Yes | `RawScoreTest` |
| TC-SUB-430 | Refuses every input that is not a plain non-negative decimal with at most three decimals instead of reading it as zero | Yes | `RawScoreTest` |
| TC-SUB-431 | Accepts exactly what the request rule accepts | Yes | `RawScoreTest` |
| TC-SUB-432 | Reads a stored decimal into thousandths | Yes | `RawScoreTest` |
| TC-SUB-433 | Writes thousandths back as a fixed three decimal string | Yes | `RawScoreTest` |
| TC-SUB-434 | Shows a whole score as an integer and a fraction as a number | Yes | `RawScoreTest` |
| TC-SUB-435 | Round trips every value through storage | Yes | `RawScoreTest` |
| TC-SUB-436 | Places a result on the path from the states that exist | Yes | `ResultPathStepTest` |
| TC-SUB-437 | Names the three checkpoints in order |  | `ResultPathStepTest` |
| TC-SUB-438 | Reads the raw score of every entry in thousandths and keeps a missing score empty |  | `ResultPayloadTest` |
| TC-SUB-439 | Refuses a raw score it cannot read instead of storing it as zero | Yes | `ResultPayloadTest` |
| TC-SUB-440 | Writes the verified template of the notification document in Manila time |  | `SummaryTextTest` |
| TC-SUB-441 | Tags a correction and says it was corrected |  | `SummaryTextTest` |
| TC-SUB-442 | Warns that an unverified result can change | Yes | `SummaryTextTest` |
| TC-SUB-443 | Leaves out the release sentence when no release time is known |  | `SummaryTextTest` |
| TC-SUB-444 | Names the scope of a round result in the headline |  | `SummaryTextTest` |
| TC-SUB-445 | Shares a rank between tied entries and lists the ones without a rank last |  | `SummaryTextTest` |
| TC-SUB-446 | Writes a no show as two words |  | `SummaryTextTest` |
| TC-SUB-447 | Maps every version state to a tag or to none | Yes | `SummaryTextTest` |
| TC-SUB-448 | Knows which tags are unverified |  | `SummaryTextTest` |
| TC-SUB-449 | Tells the client in the problem extensions whether the same request is worth repeating | Yes | `VersionConflictExceptionTest` |
| TC-SUB-450 | Keeps the retryable flag a real boolean on every conflict | Yes | `VersionConflictExceptionTest` |
| TC-SUB-451 | Marks the in-progress conflict as the only retryable one |  | `VersionConflictExceptionTest` |
| TC-SUB-452 | Keeps the documented details |  | `VersionConflictExceptionTest` |
| TC-SUB-453 | Allows each transition only from the states of the transition table | Yes | `VersionStateMachineTest` |
| TC-SUB-454 | Moves each transition to the state it names | Yes | `VersionStateMachineTest` |
| TC-SUB-455 | Never leaves a terminal history state | Yes | `VersionStateMachineTest` |
| TC-SUB-456 | Classifies the states the review and the standings care about |  | `VersionStateMachineTest` |
| TC-SUB-457 | Targets approved for a correction and reopened for a reopen |  | `VersionStateMachineTest` |

## Verification

Tests for the COA review: open, approve, correct, reject, lock, reopen, discard, photo waiver and notes. Each transition is checked for the right actor, the right starting state, the required reason and the audit row, including two members acting on the same result at once.

Table: Test cases in the Verification area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-VER-001 | Records a note on any result without changing its state | Yes | `AddNoteActionTest` |
| TC-VER-002 | Writes an audit row for the note with the note text and no reason |  | `AddNoteActionTest` |
| TC-VER-003 | Trims the note in the audit row to 200 characters and keeps the whole note in the decision |  | `AddNoteActionTest` |
| TC-VER-004 | Keeps a note of exactly 200 characters whole in the audit row |  | `AddNoteActionTest` |
| TC-VER-005 | Writes one audit row per note |  | `AddNoteActionTest` |
| TC-VER-006 | Records neither the note nor the audit row when the audit row cannot be written |  | `AddNoteActionTest` |
| TC-VER-007 | Writes no note audit row for a refused or invalid note |  | `AddNoteActionTest` |
| TC-VER-008 | Accepts a note of exactly one thousand characters and refuses one longer |  | `AddNoteActionTest` |
| TC-VER-009 | Refuses an empty note | Yes | `AddNoteActionTest` |
| TC-VER-010 | Answers not found for a result that does not exist |  | `AddNoteActionTest` |
| TC-VER-011 | Stores a note as plain text and leaves markup alone for the view to encode |  | `AddNoteActionTest` |
| TC-VER-012 | Refuses every actor but a COA member to add a note | Yes | `AddNoteActionTest` |
| TC-VER-013 | Approves a result, releases it after the edition delay and makes it the official one |  | `ApproveResultActionTest` |
| TC-VER-014 | Recomputes the official standings so the approved ranking counts |  | `ApproveResultActionTest` |
| TC-VER-015 | Uses the release delay of the event when it has one and the edition default otherwise | Yes | `ApproveResultActionTest` |
| TC-VER-016 | Points the round at a round result and leaves the final ranking and the standings alone |  | `ApproveResultActionTest` |
| TC-VER-017 | Refuses a round result whose round belongs to another event and changes nothing |  | `ApproveResultActionTest` |
| TC-VER-018 | Makes a member wait while another member holds the claim and lets the holder through |  | `ApproveResultActionTest` |
| TC-VER-019 | Lets any COA member approve once the claim has expired |  | `ApproveResultActionTest` |
| TC-VER-020 | Waits for the score-sheet photos unless a waiver exists |  | `ApproveResultActionTest` |
| TC-VER-021 | Approves without the photos once COA waived them |  | `ApproveResultActionTest` |
| TC-VER-022 | Shows the second member the current state when the result was already handled |  | `ApproveResultActionTest` |
| TC-VER-023 | Answers with the newest version when the expected number is stale |  | `ApproveResultActionTest` |
| TC-VER-024 | Refuses to approve a result nobody opened |  | `ApproveResultActionTest` |
| TC-VER-025 | Refuses every actor but a COA member and writes a denied attempt | Yes | `ApproveResultActionTest` |
| TC-VER-026 | Rolls everything back when the last step fails |  | `ApproveResultActionTest` |
| TC-VER-027 | Alerts when the oldest waiting result is older than the threshold |  | `CheckQueueAgeActionTest` |
| TC-VER-028 | Stays quiet at exactly the threshold and alerts one second later |  | `CheckQueueAgeActionTest` |
| TC-VER-029 | Stays quiet while every waiting result is younger than the threshold |  | `CheckQueueAgeActionTest` |
| TC-VER-030 | Reads the threshold from the settings |  | `CheckQueueAgeActionTest` |
| TC-VER-031 | Counts a result under review as waiting |  | `CheckQueueAgeActionTest` |
| TC-VER-032 | Ignores results that left the queue | Yes | `CheckQueueAgeActionTest` |
| TC-VER-033 | Alerts about the same result at most once every thirty minutes |  | `CheckQueueAgeActionTest` |
| TC-VER-034 | Alerts for each active edition on its own |  | `CheckQueueAgeActionTest` |
| TC-VER-035 | Ignores editions that are not active and editions without events |  | `CheckQueueAgeActionTest` |
| TC-VER-036 | Refuses everyone but the system to check the queue age | Yes | `CheckQueueAgeActionTest` |
| TC-VER-037 | Checks the queue from the console command |  | `CheckQueueAgeActionTest` |
| TC-VER-038 | Lets the holder release the claim and sends the result back to the queue |  | `ClaimLifecycleActionsTest` |
| TC-VER-039 | Refuses another member while the claim is running and accepts the release after it expired |  | `ClaimLifecycleActionsTest` |
| TC-VER-040 | Refuses to release a result that is not under review |  | `ClaimLifecycleActionsTest` |
| TC-VER-041 | Refuses every actor but a COA member to release a claim | Yes | `ClaimLifecycleActionsTest` |
| TC-VER-042 | Sends every result with an expired claim back to the queue |  | `ClaimLifecycleActionsTest` |
| TC-VER-043 | Leaves a claim alone until the minute it expires |  | `ClaimLifecycleActionsTest` |
| TC-VER-044 | Drops a stale claim of a result that is no longer under review without a transition |  | `ClaimLifecycleActionsTest` |
| TC-VER-045 | Does nothing when no claim has expired |  | `ClaimLifecycleActionsTest` |
| TC-VER-046 | Keeps the claim and the state when the release cannot be audited |  | `ClaimLifecycleActionsTest` |
| TC-VER-047 | Refuses everyone but the system to expire claims | Yes | `ClaimLifecycleActionsTest` |
| TC-VER-048 | Expires claims from the console command |  | `ClaimLifecycleActionsTest` |
| TC-VER-049 | Honours a claim another member takes after the first read and before the lock | Yes | `ClaimRaceTest` |
| TC-VER-050 | Refuses to open a result whose expired claim the rival took over at the same moment |  | `ClaimRaceTest` |
| TC-VER-051 | Does not let a member release a claim the rival took at the same moment |  | `ClaimRaceTest` |
| TC-VER-052 | Approves a corrected copy, supersedes the original and makes the copy official |  | `CorrectResultActionTest` |
| TC-VER-053 | Lists what the correction changed, by department code and without any volunteer name |  | `CorrectResultActionTest` |
| TC-VER-054 | Describes a forfeit, a disqualification, a no show and a score change |  | `CorrectResultActionTest` |
| TC-VER-055 | Keeps at most ten lines of changes and counts the rest |  | `CorrectResultActionTest` |
| TC-VER-056 | Records the decisions of the correction and the superseded original |  | `CorrectResultActionTest` |
| TC-VER-057 | Stores the before and after entries in the audit row of the correction |  | `CorrectResultActionTest` |
| TC-VER-058 | Corrects a round result and points the round without touching the standings |  | `CorrectResultActionTest` |
| TC-VER-059 | Asks for a reason of at least ten characters | Yes | `CorrectResultActionTest` |
| TC-VER-060 | Accepts a reason of exactly ten characters |  | `CorrectResultActionTest` |
| TC-VER-061 | Refuses a correction that changes nothing |  | `CorrectResultActionTest` |
| TC-VER-062 | Validates the corrected ranking exactly like a submission |  | `CorrectResultActionTest` |
| TC-VER-063 | Confirms the pending forfeit report of an entry that COA marks as forfeit |  | `CorrectResultActionTest` |
| TC-VER-064 | Marks an entry as forfeit without a report and leaves other reports alone |  | `CorrectResultActionTest` |
| TC-VER-065 | Audits every entry that COA disqualifies |  | `CorrectResultActionTest` |
| TC-VER-066 | Does not audit a disqualification that was already in the submitted result |  | `CorrectResultActionTest` |
| TC-VER-067 | Makes a member wait while another member holds the claim |  | `CorrectResultActionTest` |
| TC-VER-068 | Waits for the photos of the original unless COA waived them |  | `CorrectResultActionTest` |
| TC-VER-069 | Shows the second member that the result was already handled |  | `CorrectResultActionTest` |
| TC-VER-070 | Refuses a result nobody opened |  | `CorrectResultActionTest` |
| TC-VER-071 | Refuses every actor but a COA member and writes a denied attempt | Yes | `CorrectResultActionTest` |
| TC-VER-072 | Rolls everything back when the last step fails |  | `CorrectResultActionTest` |
| TC-VER-073 | Locks the final ranking and the event |  | `LockEventActionTest` |
| TC-VER-074 | Locks every approved round result with the final ranking |  | `LockEventActionTest` |
| TC-VER-075 | Locks a judged event whose only judged round is tabulated into the final ranking |  | `LockEventActionTest` |
| TC-VER-076 | Locks a judged event whose last judged round feeds the final ranking and still asks for the earlier judged round |  | `LockEventActionTest` |
| TC-VER-077 | Refuses to lock while a defined round has no result at all and locks nothing |  | `LockEventActionTest` |
| TC-VER-078 | Names every blocking round and the missing final ranking together |  | `LockEventActionTest` |
| TC-VER-079 | Refuses to lock an event without a final ranking |  | `LockEventActionTest` |
| TC-VER-080 | Refuses to lock while the final ranking is still waiting for COA | Yes | `LockEventActionTest` |
| TC-VER-081 | Refuses to lock while a round result is not approved and locks nothing | Yes | `LockEventActionTest` |
| TC-VER-082 | Refuses to lock while a newer result is waiting beside the approved one |  | `LockEventActionTest` |
| TC-VER-083 | Locks when the newest result is a discarded reopen of the approved one |  | `LockEventActionTest` |
| TC-VER-084 | Refuses to lock an event that is already locked |  | `LockEventActionTest` |
| TC-VER-085 | Marks the event as locked when its results are already locked and the event is not |  | `LockEventActionTest` |
| TC-VER-086 | Answers not found for an event that does not exist |  | `LockEventActionTest` |
| TC-VER-087 | Refuses every actor but a COA member and audits the denial against the event | Yes | `LockEventActionTest` |
| TC-VER-088 | Locks nothing when the event cannot be marked as locked |  | `LockEventActionTest` |
| TC-VER-089 | Opens a submitted result, claims it for the member and records the decision |  | `OpenResultActionTest` |
| TC-VER-090 | Names the volunteer who entered the result in the event and none for a system made result |  | `OpenResultActionTest` |
| TC-VER-091 | Sets the claim expiry from the claim minutes setting |  | `OpenResultActionTest` |
| TC-VER-092 | Opens a round result the same way |  | `OpenResultActionTest` |
| TC-VER-093 | Refuses a second member while the first claim is running and tells who is waiting |  | `OpenResultActionTest` |
| TC-VER-094 | Lets the member who holds the claim open the result again without changing anything |  | `OpenResultActionTest` |
| TC-VER-095 | Releases an expired claim of another member and claims the result for the new member |  | `OpenResultActionTest` |
| TC-VER-096 | Answers already handled when the version number is stale |  | `OpenResultActionTest` |
| TC-VER-097 | Refuses a result that is no longer waiting for review | Yes | `OpenResultActionTest` |
| TC-VER-098 | Answers not found for a result that does not exist |  | `OpenResultActionTest` |
| TC-VER-099 | Refuses every actor but a COA member and writes a denied attempt | Yes | `OpenResultActionTest` |
| TC-VER-100 | Treats a COA actor without an account id as unauthorised |  | `OpenResultActionTest` |
| TC-VER-101 | Changes nothing when the audit row of the transition cannot be written |  | `OpenResultActionTest` |
| TC-VER-102 | Deletes the claims and decisions of the events of the edition and leaves other editions alone |  | `PurgeVerificationActionTest` |
| TC-VER-103 | Does nothing for an edition without events |  | `PurgeVerificationActionTest` |
| TC-VER-104 | Runs at position 15, before the results are removed |  | `PurgeVerificationActionTest` |
| TC-VER-105 | Releases the claim and records the superseded decision when a re-tabulation replaces a result under review |  | `RecordSupersededActionTest` |
| TC-VER-106 | Records the superseded decision of a result that was still waiting in the queue |  | `RecordSupersededActionTest` |
| TC-VER-107 | Does nothing for a first submission that replaces nothing |  | `RecordSupersededActionTest` |
| TC-VER-108 | Ignores a result that is not superseded and records a superseded result only once |  | `RecordSupersededActionTest` |
| TC-VER-109 | Is queued so a slow listener never holds the submission back |  | `RecordSupersededActionTest` |
| TC-VER-110 | Listens to result submissions |  | `RecordSupersededActionTest` |
| TC-VER-111 | Refuses everyone but the system to record a superseded result | Yes | `RecordSupersededActionTest` |
| TC-VER-112 | Rejects a result under review, sends it back with the reason and drops the claim |  | `RejectResultActionTest` |
| TC-VER-113 | Rejects a result that is still in the queue without a claim |  | `RejectResultActionTest` |
| TC-VER-114 | Rejects a round result too |  | `RejectResultActionTest` |
| TC-VER-115 | Asks for a reason of at least ten characters | Yes | `RejectResultActionTest` |
| TC-VER-116 | Makes a member wait while another member holds the claim |  | `RejectResultActionTest` |
| TC-VER-117 | Lets any member reject once the claim has expired |  | `RejectResultActionTest` |
| TC-VER-118 | Shows the second member that the result was already rejected |  | `RejectResultActionTest` |
| TC-VER-119 | Refuses to reject an approved result |  | `RejectResultActionTest` |
| TC-VER-120 | Refuses every actor but a COA member and writes a denied attempt | Yes | `RejectResultActionTest` |
| TC-VER-121 | Feeds the reason back to the volunteer through the rejection reasons contract |  | `RejectResultActionTest` |
| TC-VER-122 | Reopens an approved result as a copy and leaves the approved one official |  | `ReopenFlowActionsTest` |
| TC-VER-123 | Reopens with the corrected entries when COA supplies them |  | `ReopenFlowActionsTest` |
| TC-VER-124 | Unlocks the event when a locked result is reopened |  | `ReopenFlowActionsTest` |
| TC-VER-125 | Asks for a justification of at least twenty characters | Yes | `ReopenFlowActionsTest` |
| TC-VER-126 | Accepts a justification of exactly twenty characters |  | `ReopenFlowActionsTest` |
| TC-VER-127 | Refuses to reopen a result that is not approved or locked | Yes | `ReopenFlowActionsTest` |
| TC-VER-128 | Refuses a second reopen while a revision is open |  | `ReopenFlowActionsTest` |
| TC-VER-129 | Refuses every actor but a COA member to reopen | Yes | `ReopenFlowActionsTest` |
| TC-VER-130 | Approves the revision, supersedes the old official result and moves the pointer |  | `ReopenFlowActionsTest` |
| TC-VER-131 | Supersedes a locked official result when its revision is approved and keeps the event unlocked |  | `ReopenFlowActionsTest` |
| TC-VER-132 | Approves the revision of a round result and moves the round pointer only |  | `ReopenFlowActionsTest` |
| TC-VER-133 | Refuses to approve a revision whose scope points at a result of another event |  | `ReopenFlowActionsTest` |
| TC-VER-134 | Rolls the revision approval back when the standings cannot be recomputed |  | `ReopenFlowActionsTest` |
| TC-VER-135 | Discards a reopened revision and leaves the approved result official |  | `ReopenFlowActionsTest` |
| TC-VER-136 | Locks the event again when the discarded revision came from a locked result |  | `ReopenFlowActionsTest` |
| TC-VER-137 | Keeps the event unlocked when the discarded revision came from an approved result |  | `ReopenFlowActionsTest` |
| TC-VER-138 | Requires a reason to discard and only discards a reopened revision |  | `ReopenFlowActionsTest` |
| TC-VER-139 | Shows the second member that the revision was already handled |  | `ReopenFlowActionsTest` |
| TC-VER-140 | Refuses every actor but a COA member to discard a reopen | Yes | `ReopenFlowActionsTest` |
| TC-VER-141 | Audits an entry that COA disqualifies in the reopened copy |  | `ReopenFlowActionsTest` |
| TC-VER-142 | Waives the missing photos with a reason, a decision and an audit row |  | `WaivePhotosActionTest` |
| TC-VER-143 | Waives photos of a result that is still in the queue |  | `WaivePhotosActionTest` |
| TC-VER-144 | Requires a reason | Yes | `WaivePhotosActionTest` |
| TC-VER-145 | Has nothing to waive when every expected photo arrived or none was expected | Yes | `WaivePhotosActionTest` |
| TC-VER-146 | Waives the photos of a result only once |  | `WaivePhotosActionTest` |
| TC-VER-147 | Makes a member wait while another member holds the claim |  | `WaivePhotosActionTest` |
| TC-VER-148 | Refuses to waive photos of a result that is no longer waiting for review |  | `WaivePhotosActionTest` |
| TC-VER-149 | Refuses every actor but a COA member to waive photos | Yes | `WaivePhotosActionTest` |
| TC-VER-150 | Shows the waiting, under review and oldest figures of the queue |  | `CoaWidgetsTest` |
| TC-VER-151 | Colours the oldest waiting result by its age against the 30 minute limit | Yes | `CoaWidgetsTest` |
| TC-VER-152 | Refreshes the queue overview every fifteen seconds and leads the dashboard |  | `CoaWidgetsTest` |
| TC-VER-153 | Says that nothing is waiting when the queue is empty |  | `CoaWidgetsTest` |
| TC-VER-154 | Leaves the rehearsal marker to the panel band on a rehearsal edition | Yes | `CoaWidgetsTest` |
| TC-VER-155 | Shows the latest decisions with the decision badge and the time and no names |  | `CoaWidgetsTest` |
| TC-VER-156 | Keeps only the eight latest decisions in the table |  | `CoaWidgetsTest` |
| TC-VER-157 | Shows an empty state when COA has decided nothing |  | `CoaWidgetsTest` |
| TC-VER-158 | Does not list decisions of an event outside the current edition |  | `CoaWidgetsTest` |
| TC-VER-159 | Counts approvals and rejections of the last fourteen days |  | `CoaWidgetsTest` |
| TC-VER-160 | Shows an empty state in the chart when nothing was decided |  | `CoaWidgetsTest` |
| TC-VER-161 | Turns every role but COA away from the widgets |  | `CoaWidgetsTest` |
| TC-VER-162 | Puts the widgets on the COA dashboard |  | `CoaWidgetsTest` |
| TC-VER-163 | Derives the stage of each event from its sessions and versions |  | `EventLifecyclePageTest` |
| TC-VER-164 | Offers lock only for approved or published events and reopen for every official one |  | `EventLifecyclePageTest` |
| TC-VER-165 | Locks an event from the lifecycle page |  | `EventLifecyclePageTest` |
| TC-VER-166 | Tells COA why an event cannot be locked yet |  | `EventLifecyclePageTest` |
| TC-VER-167 | Ignores a forged lock or reopen of an event whose stage does not allow it |  | `EventLifecyclePageTest` |
| TC-VER-168 | Reopens the official result with a justification and moves to the revision |  | `EventLifecyclePageTest` |
| TC-VER-169 | Asks for a justification of at least twenty characters |  | `EventLifecyclePageTest` |
| TC-VER-170 | Filters by category and searches by name |  | `EventLifecyclePageTest` |
| TC-VER-171 | Pages the events at 25 rows |  | `EventLifecyclePageTest` |
| TC-VER-172 | Leaves out the events of other editions |  | `EventLifecyclePageTest` |
| TC-VER-173 | Opens at its panel address for COA and turns every other role away |  | `EventLifecyclePageTest` |
| TC-VER-174 | Refuses every role but COA even when the page is mounted directly | Yes | `EventLifecyclePageTest` |
| TC-VER-175 | Uses sessions only while an event has no result yet |  | `EventLifecyclePageTest` |
| TC-VER-176 | Shows the submitted result with its facts, ranking and history |  | `ReviewPageTest` |
| TC-VER-177 | Answers 404 for a result that does not exist, is not numeric or belongs to another edition |  | `ReviewPageTest` |
| TC-VER-178 | Opens at its panel address for COA and turns every other role away |  | `ReviewPageTest` |
| TC-VER-179 | Offers only the actions that fit the state of the result | Yes | `ReviewPageTest` |
| TC-VER-180 | Lets the member who holds the claim review, approve, correct and release it |  | `ReviewPageTest` |
| TC-VER-181 | Shows another member that the result is being reviewed and offers no way to release the claim |  | `ReviewPageTest` |
| TC-VER-182 | Opens a result for review from its page |  | `ReviewPageTest` |
| TC-VER-183 | Approves the result and shows the new state |  | `ReviewPageTest` |
| TC-VER-184 | Tells the member why approval is blocked until the photos arrive and lets them waive the photos |  | `ReviewPageTest` |
| TC-VER-185 | Rejects a result with a reason of at least ten characters |  | `ReviewPageTest` |
| TC-VER-186 | Corrects and approves with the edited entries and moves to the new version |  | `ReviewPageTest` |
| TC-VER-187 | Shows what changed on the corrected version |  | `ReviewPageTest` |
| TC-VER-188 | Marks an entry as forfeit, closes the gap and confirms the pending report |  | `ReviewPageTest` |
| TC-VER-189 | Disqualifies an entry with an audit row |  | `ReviewPageTest` |
| TC-VER-190 | Refuses a forfeit that is not a forfeit, a no show or a disqualification |  | `ReviewPageTest` |
| TC-VER-191 | Keeps a note as plain text for SSG and TVP and never as markup |  | `ReviewPageTest` |
| TC-VER-192 | Encodes the remarks of the volunteer |  | `ReviewPageTest` |
| TC-VER-193 | Reopens an approved result and then approves or discards the revision |  | `ReviewPageTest` |
| TC-VER-194 | Reopens with an unchanged copy when the entries were not touched and can discard it |  | `ReviewPageTest` |
| TC-VER-195 | Asks for a justification of at least twenty characters to reopen |  | `ReviewPageTest` |
| TC-VER-196 | Tells the second member that the result was already handled |  | `ReviewPageTest` |
| TC-VER-197 | Releases the claim from the page |  | `ReviewPageTest` |
| TC-VER-198 | Serves the photos through the staff attachment route and lets the member rotate and zoom them |  | `ReviewPageTest` |
| TC-VER-199 | Shows the photos of every version in the chain of a corrected result |  | `ReviewPageTest` |
| TC-VER-200 | Hides every hidden action from a forged call and locks the version being reviewed |  | `ReviewPageTest` |
| TC-VER-201 | Shows the decisions of the chain with who decided them |  | `ReviewPageTest` |
| TC-VER-202 | Lists the waiting results oldest first with their facts |  | `ReviewQueuePageTest` |
| TC-VER-203 | Shows each waiting result on the result path at the verification checkpoint |  | `ReviewQueuePageTest` |
| TC-VER-204 | Leaves out results that are not waiting for COA and results of other editions |  | `ReviewQueuePageTest` |
| TC-VER-205 | Shows the member who holds a claim |  | `ReviewQueuePageTest` |
| TC-VER-206 | Filters by category, event, state and volunteer |  | `ReviewQueuePageTest` |
| TC-VER-207 | Pages the queue at 25 rows |  | `ReviewQueuePageTest` |
| TC-VER-208 | Opens a result from the queue and sends the member to its review page |  | `ReviewQueuePageTest` |
| TC-VER-209 | Tells the second member that the result was already opened |  | `ReviewQueuePageTest` |
| TC-VER-210 | Shows a badge with the number of waiting results and warns when the oldest is overdue |  | `ReviewQueuePageTest` |
| TC-VER-211 | Keeps the badge calm while every waiting result is younger than the queue age threshold |  | `ReviewQueuePageTest` |
| TC-VER-212 | Shows no badge when nothing waits or the member is not COA |  | `ReviewQueuePageTest` |
| TC-VER-213 | Opens at its panel address for COA and turns every other role away |  | `ReviewQueuePageTest` |
| TC-VER-214 | Refuses every role but COA even when the page is mounted directly | Yes | `ReviewQueuePageTest` |
| TC-VER-215 | Asks for an active edition before it shows a queue |  | `ReviewQueuePageTest` |
| TC-VER-216 | Shows what COA decided, newest first, with the reason or the note | Yes | `VerificationActivityPageTest` |
| TC-VER-217 | Shows a system decision as done by the system | Yes | `VerificationActivityPageTest` |
| TC-VER-218 | Can be narrowed to the COA notes | Yes | `VerificationActivityPageTest` |
| TC-VER-219 | Encodes a note and never renders it as markup | Yes | `VerificationActivityPageTest` |
| TC-VER-220 | Only shows decisions of events of the current edition | Yes | `VerificationActivityPageTest` |
| TC-VER-221 | Pages the decisions at 25 rows | Yes | `VerificationActivityPageTest` |
| TC-VER-222 | Opens at its panel address for its own role and turns the others away | Yes | `VerificationActivityPageTest` |
| TC-VER-223 | Shows the page to nobody who cannot read decisions | Yes | `VerificationActivityPageTest` |
| TC-VER-224 | Takes a result from submission to lock, reopen and a corrected revision with every decision recorded |  | `LifecycleIntegrationTest` |
| TC-VER-225 | Sends a rejected result back with its reason and approves the volunteer second try |  | `LifecycleIntegrationTest` |
| TC-VER-226 | Records the superseded decision when a volunteer edit replaces a result that was still in the queue |  | `LifecycleIntegrationTest` |
| TC-VER-227 | Gives an expired claim back to the queue so another member can finish the review |  | `LifecycleIntegrationTest` |
| TC-VER-228 | Makes a correction after the release wait for a new release delay while the old version stays public |  | `LifecycleIntegrationTest` |
| TC-VER-229 | Keeps a decision as it was written and refuses to change or delete it |  | `VerificationModelsTest` |
| TC-VER-230 | Stores a decision with its enum states and its creation time and nothing to update |  | `VerificationModelsTest` |
| TC-VER-231 | Maps a decision to its data object |  | `VerificationModelsTest` |
| TC-VER-232 | Allows one claim per result and drops the rows with a plain delete |  | `VerificationModelsTest` |
| TC-VER-233 | Knows when a claim has expired and who holds it |  | `VerificationModelsTest` |
| TC-VER-234 | Cannot keep a claim or a decision for a result that does not exist |  | `VerificationModelsTest` |
| TC-VER-235 | Refuses to fill a column that is not listed |  | `VerificationModelsTest` |
| TC-VER-236 | Registers the policy on the decision model |  | `VerificationGateTest` |
| TC-VER-237 | Answers the abilities of the matrix for each role through the gate | Yes | `VerificationGateTest` |
| TC-VER-238 | Denies every ability to a guest | Yes | `VerificationGateTest` |
| TC-VER-239 | Denies the abilities nobody holds | Yes | `VerificationGateTest` |
| TC-VER-240 | Is listed in the bootstrap providers |  | `VerificationFeatureProviderTest` |
| TC-VER-241 | Replaces the default rejection reasons of Submissions with its own |  | `VerificationFeatureProviderTest` |
| TC-VER-242 | Tags the purger for the rehearsal reset |  | `VerificationFeatureProviderTest` |
| TC-VER-243 | Registers the scheduled commands |  | `VerificationFeatureProviderTest` |
| TC-VER-244 | Listens to result submissions |  | `VerificationFeatureProviderTest` |
| TC-VER-245 | Adds no API route, so no PWA token can reach a verification action |  | `VerificationFeatureProviderTest` |
| TC-VER-246 | Serves its pages from the right panels only |  | `VerificationFeatureProviderTest` |
| TC-VER-247 | Gives the decisions of the given results oldest first |  | `DecisionQueriesTest` |
| TC-VER-248 | Feeds the decisions of the given events newest first and pages them |  | `DecisionQueriesTest` |
| TC-VER-249 | Feeds nothing for no events and clamps the page size |  | `DecisionQueriesTest` |
| TC-VER-250 | Can keep just one kind of decision in the feed |  | `DecisionQueriesTest` |
| TC-VER-251 | Returns the latest rejection reason of each result in one pass |  | `DecisionQueriesTest` |
| TC-VER-252 | Names who decided, the round and the event in the activity feed with a fixed number of queries |  | `DecisionQueriesTest` |
| TC-VER-253 | Leaves the decisions of other editions out of the activity feed |  | `DecisionQueriesTest` |
| TC-VER-254 | Gathers everything the review page shows about a result |  | `ReviewDetailTest` |
| TC-VER-255 | Knows nothing about results of other editions or that do not exist |  | `ReviewDetailTest` |
| TC-VER-256 | Compares a corrected result with the one it replaced and keeps the photos of the chain |  | `ReviewDetailTest` |
| TC-VER-257 | Compares a reopened copy with the result it was made from |  | `ReviewDetailTest` |
| TC-VER-258 | Reports an active waiver and an expired claim |  | `ReviewDetailTest` |
| TC-VER-259 | Lists the photos of every version of the chain, oldest version first, and no path |  | `ReviewDetailTest` |
| TC-VER-260 | Shows no photos for a result without any |  | `ReviewDetailTest` |
| TC-VER-261 | Lists only the forfeit reports of the event that still wait for COA |  | `ReviewDetailTest` |
| TC-VER-262 | Lists the waiting results of the current edition oldest first |  | `ReviewQueueTest` |
| TC-VER-263 | Colours each row by its age against the threshold setting |  | `ReviewQueueTest` |
| TC-VER-264 | Keeps results of other editions out |  | `ReviewQueueTest` |
| TC-VER-265 | Narrows the queue by category, event, state and volunteer |  | `ReviewQueueTest` |
| TC-VER-266 | Names the round and the volunteer and shows an active claim only |  | `ReviewQueueTest` |
| TC-VER-267 | Calls a result without an author a result of the system |  | `ReviewQueueTest` |
| TC-VER-268 | Lists the options for the filters |  | `ReviewQueueTest` |
| TC-VER-269 | Stops at 100 rows |  | `ReviewQueueTest` |
| TC-VER-270 | Asks the database the same number of questions for five rows as for twenty |  | `ReviewQueueTest` |
| TC-VER-271 | Is the implementation Verification binds for the edition close guard |  | `UnpublishedApprovedResultsTest` |
| TC-VER-272 | Counts nothing for an edition without events |  | `UnpublishedApprovedResultsTest` |
| TC-VER-273 | Counts every event whose official final ranking is not published | Yes | `UnpublishedApprovedResultsTest` |
| TC-VER-274 | Does not count a final ranking that was published |  | `UnpublishedApprovedResultsTest` |
| TC-VER-275 | Counts an approved correction that no release published even when its original was |  | `UnpublishedApprovedResultsTest` |
| TC-VER-276 | Does not count the approved result of a round because only final rankings are published |  | `UnpublishedApprovedResultsTest` |
| TC-VER-277 | Counts only the events of the edition it is asked for |  | `UnpublishedApprovedResultsTest` |
| TC-VER-278 | Keeps a real edition open while an approved result waits for release and closes it once it is published |  | `UnpublishedApprovedResultsTest` |
| TC-VER-279 | Closes a rehearsal edition with approved results that never publish |  | `UnpublishedApprovedResultsTest` |
| TC-VER-280 | Lists a swap of two ranks as one line per entry |  | `CorrectionSummaryTest` |
| TC-VER-281 | Says nothing about entries that did not change |  | `CorrectionSummaryTest` |
| TC-VER-282 | Describes every kind of status change | Yes | `CorrectionSummaryTest` |
| TC-VER-283 | Describes an entry that competes again |  | `CorrectionSummaryTest` |
| TC-VER-284 | Describes a score change in three decimals and a combined change on one line |  | `CorrectionSummaryTest` |
| TC-VER-285 | Names the entry of a department with its label when the department has more than one |  | `CorrectionSummaryTest` |
| TC-VER-286 | Keeps ten lines whole, adds the count of the rest after them and never adds a line for none | Yes | `CorrectionSummaryTest` |
| TC-VER-287 | Shows the count of the rest in the last line |  | `CorrectionSummaryTest` |
| TC-VER-288 | Points the event at a final ranking version and the round at a round version |  | `OfficialPointerTest` |
| TC-VER-289 | Reads the version a scope points at |  | `OfficialPointerTest` |
| TC-VER-290 | Refuses a round result that is pointed at another round than its own |  | `OfficialPointerTest` |
| TC-VER-291 | Refuses a round result that is pointed at as the final ranking |  | `OfficialPointerTest` |
| TC-VER-292 | Refuses a round that belongs to another event than the result |  | `OfficialPointerTest` |
| TC-VER-293 | Refuses a round that does not exist |  | `OfficialPointerTest` |
| TC-VER-294 | Refuses everyone but COA and the system to move a pointer | Yes | `OfficialPointerTest` |
| TC-VER-295 | Treats the same entries in any order as unchanged |  | `EntryChangesTest` |
| TC-VER-296 | Sees every kind of change |  | `EntryChangesTest` |
| TC-VER-297 | Lists the entries that newly take a status |  | `EntryChangesTest` |
| TC-VER-298 | Turns entries into form rows and back without loss |  | `EntryFormDataTest` |
| TC-VER-299 | Reads form values typed by a person |  | `EntryFormDataTest` |
| TC-VER-300 | Refuses a row it cannot understand | Yes | `EntryFormDataTest` |
| TC-VER-301 | Reads nothing as no entries |  | `EntryFormDataTest` |
| TC-VER-302 | Offers every entry status with its label |  | `EntryFormDataTest` |
| TC-VER-303 | Stays scheduled without sessions, before a session and while a session runs |  | `LifecycleStageResolverTest` |
| TC-VER-304 | Waits for a result when every session is over or, without an end time, has started |  | `LifecycleStageResolverTest` |
| TC-VER-305 | Is still scheduled while one of two sessions has not started |  | `LifecycleStageResolverTest` |
| TC-VER-306 | Is awaiting the result the moment the last session ends |  | `LifecycleStageResolverTest` |
| TC-VER-307 | Follows the newest result while it waits for COA | Yes | `LifecycleStageResolverTest` |
| TC-VER-308 | Shows a rejected result as awaiting the next try |  | `LifecycleStageResolverTest` |
| TC-VER-309 | Follows the official result once nothing newer waits | Yes | `LifecycleStageResolverTest` |
| TC-VER-310 | Keeps the official stage when the newest version is a discarded reopen |  | `LifecycleStageResolverTest` |
| TC-VER-311 | Reads a locked event as locked even when only its flag says so |  | `LifecycleStageResolverTest` |
| TC-VER-312 | Lets a pending result win over the locked flag so a reopen shows under review |  | `LifecycleStageResolverTest` |
| TC-VER-313 | Says which stages can be locked and reopened |  | `LifecycleStageResolverTest` |
| TC-VER-314 | Colours the age green below half the threshold, amber below the threshold and red from the threshold on | Yes | `QueueAgeTest` |
| TC-VER-315 | Measures whole minutes between two moments and never goes below zero |  | `QueueAgeTest` |
| TC-VER-316 | Closes the gap below an entry that stops competing when the event closes gaps | Yes | `RankAdjusterTest` |
| TC-VER-317 | Keeps the ranks of the others when the event keeps ranks |  | `RankAdjusterTest` |
| TC-VER-318 | Keeps ties together when it closes the gap |  | `RankAdjusterTest` |
| TC-VER-319 | Closes the gap when the last entry stops competing too and leaves earlier non-competing entries alone |  | `RankAdjusterTest` |
| TC-VER-320 | Keeps the raw score of the entry that stops competing and leaves the input untouched |  | `RankAdjusterTest` |
| TC-VER-321 | Can put an entry back to competing without losing its rank |  | `RankAdjusterTest` |
| TC-VER-322 | Trims a reason and keeps it |  | `ReasonRuleTest` |
| TC-VER-323 | Counts characters after trimming and not bytes |  | `ReasonRuleTest` |
| TC-VER-324 | Accepts a reason of exactly the minimum and refuses one character less | Yes | `ReasonRuleTest` |
| TC-VER-325 | Refuses a missing or blank reason under the field name it was given | Yes | `ReasonRuleTest` |
| TC-VER-326 | Accepts a reason of the maximum length and refuses a longer one |  | `ReasonRuleTest` |
| TC-VER-327 | Checks a note the same way under the note field |  | `ReasonRuleTest` |
| TC-VER-328 | Writes integer thousandths with three decimals | Yes | `ScoreTextTest` |
| TC-VER-329 | Reads text into integer thousandths without float drift | Yes | `ScoreTextTest` |
| TC-VER-330 | Lets a COA member and nobody else use the COA abilities | Yes | `VerificationPolicyTest` |
| TC-VER-331 | Lets only the system run the scheduled work | Yes | `VerificationPolicyTest` |
| TC-VER-332 | Lets the four staff roles read decisions and nobody else |  | `VerificationPolicyTest` |
| TC-VER-333 | Allows nobody to write, delete or restore a decision through the model abilities |  | `VerificationPolicyTest` |

## Scoring

Tests for how a ranking becomes points, including the golden tests built from the worked examples EX-A to EX-D, EX-F and EX-G of the scoring rules, and for rounds and their official result. The point values in these tests are illustrative, not official.

Table: Test cases in the Scoring area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-SCR-001 | Deletes an unused round and audits its previous values with the edition of its event |  | `DeleteRoundActionTest` |
| TC-SCR-002 | Refuses a JPG admin, keeps the round and audits the denied deletion |  | `DeleteRoundActionTest` |
| TC-SCR-003 | Refuses to delete a round that a result version still references and keeps it |  | `DeleteRoundActionTest` |
| TC-SCR-004 | Refuses to delete a round whose event is not in the current edition and keeps it |  | `DeleteRoundActionTest` |
| TC-SCR-005 | Refuses to delete any round while no edition is current |  | `DeleteRoundActionTest` |
| TC-SCR-006 | Refuses every actor but an SSG officer, keeps the round and audits the attempt | Yes | `DeleteRoundActionTest` |
| TC-SCR-007 | Refuses the system and a judge | Yes | `DeleteRoundActionTest` |
| TC-SCR-008 | Refuses a forbidden actor before it looks anything up |  | `DeleteRoundActionTest` |
| TC-SCR-009 | Keeps the round when the audit row cannot be written |  | `DeleteRoundActionTest` |
| TC-SCR-010 | Reports an unknown round as not found without auditing |  | `DeleteRoundActionTest` |
| TC-SCR-011 | Declares the ability the access matrix lists for it |  | `DeleteRoundActionTest` |
| TC-SCR-012 | Clears the official version of every round of the edition and keeps the rounds |  | `PurgeRoundPointersActionTest` |
| TC-SCR-013 | Also clears the rounds of soft-deleted events of the edition |  | `PurgeRoundPointersActionTest` |
| TC-SCR-014 | Leaves the rounds of soft-deleted events of other editions alone |  | `PurgeRoundPointersActionTest` |
| TC-SCR-015 | Leaves the rounds of other editions alone |  | `PurgeRoundPointersActionTest` |
| TC-SCR-016 | Does nothing for an edition without events |  | `PurgeRoundPointersActionTest` |
| TC-SCR-017 | Lets the result versions be deleted afterwards because nothing points at them |  | `PurgeRoundPointersActionTest` |
| TC-SCR-018 | Writes no audit row of its own |  | `PurgeRoundPointersActionTest` |
| TC-SCR-019 | Creates a round and audits the new values with the edition of its event |  | `SaveRoundActionTest` |
| TC-SCR-020 | Lets an SSG officer and a JPG admin save a round | Yes | `SaveRoundActionTest` |
| TC-SCR-021 | Stores a round without a performance order as a null column |  | `SaveRoundActionTest` |
| TC-SCR-022 | Updates a round and audits only the changed fields with their previous values |  | `SaveRoundActionTest` |
| TC-SCR-023 | Audits a changed performance order as a list before and after |  | `SaveRoundActionTest` |
| TC-SCR-024 | Clears the performance order when an empty list is saved |  | `SaveRoundActionTest` |
| TC-SCR-025 | Writes nothing and audits nothing when the input equals the stored values |  | `SaveRoundActionTest` |
| TC-SCR-026 | Never touches the official version pointer when it saves a round |  | `SaveRoundActionTest` |
| TC-SCR-027 | Refuses roles that may not manage rounds and audits the denied attempt | Yes | `SaveRoundActionTest` |
| TC-SCR-028 | Refuses the system and a judge, and names the round in the denial of an update | Yes | `SaveRoundActionTest` |
| TC-SCR-029 | Refuses a forbidden actor before it looks anything up |  | `SaveRoundActionTest` |
| TC-SCR-030 | Refuses an event of another edition with a validation problem on the event field and stores nothing |  | `SaveRoundActionTest` |
| TC-SCR-031 | Refuses every event while no edition is current |  | `SaveRoundActionTest` |
| TC-SCR-032 | Refuses to update a round whose event is not in the current edition and leaves it alone |  | `SaveRoundActionTest` |
| TC-SCR-033 | Asks the catalog for the current edition once per save |  | `SaveRoundActionTest` |
| TC-SCR-034 | Rejects invalid input with a validation problem that names the field and stores nothing | Yes | `SaveRoundActionTest` |
| TC-SCR-035 | Rejects a sequence another round of the event already uses and leaves that round alone |  | `SaveRoundActionTest` |
| TC-SCR-036 | Lets two events use the same sequence |  | `SaveRoundActionTest` |
| TC-SCR-037 | Tells the caller when another save takes the sequence between the check and the insert |  | `SaveRoundActionTest` |
| TC-SCR-038 | Refuses to move a round to another event |  | `SaveRoundActionTest` |
| TC-SCR-039 | Rolls the new round back when the audit row cannot be written |  | `SaveRoundActionTest` |
| TC-SCR-040 | Reports an unknown round as not found without auditing |  | `SaveRoundActionTest` |
| TC-SCR-041 | Declares the ability the access matrix lists for it |  | `SaveRoundActionTest` |
| TC-SCR-042 | Refuses to change the kind of a round once its event has a result version and keeps the round | Yes | `SaveRoundActionTest` |
| TC-SCR-043 | Refuses the kind change when the result guard reports a result for the event |  | `SaveRoundActionTest` |
| TC-SCR-044 | Lets a round change its kind while its event has no result |  | `SaveRoundActionTest` |
| TC-SCR-045 | Still lets a round with results rename and reorder while its kind stays |  | `SaveRoundActionTest` |
| TC-SCR-046 | Creates a round with any kind even when the event already has results |  | `SaveRoundActionTest` |
| TC-SCR-047 | Lets a COA member point a round at its official version and audits the change |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-048 | Lets the system point a round at its official version |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-049 | Moves the pointer to a newer version and records the previous one |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-050 | Clears the pointer when no version is given |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-051 | Audits nothing when the pointer already has that version |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-052 | Audits nothing when a pointer that is already clear is cleared again |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-053 | Refuses every other actor, leaves the pointer alone and audits the denied attempt | Yes | `SetOfficialRoundVersionActionTest` |
| TC-SCR-054 | Refuses an unauthorised actor before it reveals whether the round exists |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-055 | Reports an unknown round as not found to an authorised actor without auditing |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-056 | Rejects a version that does not exist and keeps the pointer |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-057 | Keeps the old pointer when the audit row cannot be written |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-058 | Declares the ability the access matrix lists for it |  | `SetOfficialRoundVersionActionTest` |
| TC-SCR-059 | Gives every round kind a label, a colour and an icon and keeps the stored values |  | `RoundResourcePolishTest` |
| TC-SCR-060 | Puts rounds in the Events navigation group after the events |  | `RoundResourcePolishTest` |
| TC-SCR-061 | Shows the event under the round name and the kind as a badge |  | `RoundResourcePolishTest` |
| TC-SCR-062 | Shows an empty state with a create link when there are no rounds |  | `RoundResourcePolishTest` |
| TC-SCR-063 | Organises the round form into sections |  | `RoundResourcePolishTest` |
| TC-SCR-064 | Lists rounds by event then sequence and names the event of each |  | `RoundResourceTest` |
| TC-SCR-065 | Searches rounds by name |  | `RoundResourceTest` |
| TC-SCR-066 | Asks the catalog for the current edition once for the page and looks nothing up per row |  | `RoundResourceTest` |
| TC-SCR-067 | Lists only the rounds of events of the current edition |  | `RoundResourceTest` |
| TC-SCR-068 | Lists no rounds while no edition is current |  | `RoundResourceTest` |
| TC-SCR-069 | Does not open the edit page of a round that belongs to another edition |  | `RoundResourceTest` |
| TC-SCR-070 | Names an event the current edition does not list by a placeholder in the filter indicator |  | `RoundResourceTest` |
| TC-SCR-071 | Filters the list by event and names the event in the filter indicator |  | `RoundResourceTest` |
| TC-SCR-072 | Encodes round and event names that contain markup |  | `RoundResourceTest` |
| TC-SCR-073 | Searches events through the event catalog and shows the stored event by name |  | `RoundResourceTest` |
| TC-SCR-074 | Creates a round through the save action and audits it |  | `RoundResourceTest` |
| TC-SCR-075 | Offers only the entries of the chosen event for the performance order |  | `RoundResourceTest` |
| TC-SCR-076 | Shows a required error for the fields an officer leaves empty |  | `RoundResourceTest` |
| TC-SCR-077 | Rejects a sequence outside the stored range | Yes | `RoundResourceTest` |
| TC-SCR-078 | Tells the officer when the sequence is already taken and stores nothing |  | `RoundResourceTest` |
| TC-SCR-079 | Rejects a forged form that names an event that does not exist |  | `RoundResourceTest` |
| TC-SCR-080 | Rejects a forged form that lists an entry of another event |  | `RoundResourceTest` |
| TC-SCR-081 | Edits a round through the save action and audits the change |  | `RoundResourceTest` |
| TC-SCR-082 | Shows the event of a stored round by name and locks the field |  | `RoundResourceTest` |
| TC-SCR-083 | Locks the kind of a round once its event has a result and keeps it open before |  | `RoundResourceTest` |
| TC-SCR-084 | Tells the officer a forged kind change is refused once the event has a result and keeps the kind |  | `RoundResourceTest` |
| TC-SCR-085 | Keeps the event of a round whatever the form sends |  | `RoundResourceTest` |
| TC-SCR-086 | Tells the officer when the new sequence is taken and changes nothing |  | `RoundResourceTest` |
| TC-SCR-087 | Deletes an unused round from the table through the delete action and audits it |  | `RoundResourceTest` |
| TC-SCR-088 | Deletes a round from its edit page |  | `RoundResourceTest` |
| TC-SCR-089 | Tells the officer a round that is still used cannot be deleted and keeps it |  | `RoundResourceTest` |
| TC-SCR-090 | Lets staff roles open the list, SSG officers and JPG admins create, and only SSG officers delete | Yes | `RoundResourceTest` |
| TC-SCR-091 | Shows a JPG admin the edit action but not the delete action |  | `RoundResourceTest` |
| TC-SCR-092 | Lets a JPG admin create and edit a round through the save action |  | `RoundResourceTest` |
| TC-SCR-093 | Keeps the round and hides the delete action on the edit page of a JPG admin |  | `RoundResourceTest` |
| TC-SCR-094 | Tells the officer when a forged form names an event of another edition and stores nothing |  | `RoundResourceTest` |
| TC-SCR-095 | Shows read-only staff the list without edit or delete actions | Yes | `RoundResourceTest` |
| TC-SCR-096 | Forbids read-only staff from opening the create and edit pages | Yes | `RoundResourceTest` |
| TC-SCR-097 | Keeps a round when read-only staff forge the delete action | Yes | `RoundResourceTest` |
| TC-SCR-098 | Forbids volunteers and guests from the list |  | `RoundResourceTest` |
| TC-SCR-099 | Is the implementation bound to the round catalog contract |  | `EloquentRoundCatalogTest` |
| TC-SCR-100 | Finds a round by id as plain data |  | `EloquentRoundCatalogTest` |
| TC-SCR-101 | Returns nothing for an unknown round |  | `EloquentRoundCatalogTest` |
| TC-SCR-102 | Lists the rounds of one event by sequence and no others |  | `EloquentRoundCatalogTest` |
| TC-SCR-103 | Lists no rounds for an event without any |  | `EloquentRoundCatalogTest` |
| TC-SCR-104 | Tells whether a round belongs to an event |  | `EloquentRoundCatalogTest` |
| TC-SCR-105 | Mass assigns only the documented columns and never the official version |  | `RoundTest` |
| TC-SCR-106 | Builds the round data object from the stored columns |  | `RoundTest` |
| TC-SCR-107 | Stores a round without an entry order as an empty list and without an official version |  | `RoundTest` |
| TC-SCR-108 | Keeps only whole numbers of a stored entry order |  | `RoundTest` |
| TC-SCR-109 | Rejects a second round with the same sequence in the same event |  | `RoundTest` |
| TC-SCR-110 | Lets different events reuse the same sequence |  | `RoundTest` |
| TC-SCR-111 | Refuses a round for an event that does not exist |  | `RoundTest` |
| TC-SCR-112 | Lists the audited values of a round with the kind as text and the entry order as a list |  | `RoundTest` |
| TC-SCR-113 | Binds the round catalog contract to its Eloquent implementation |  | `ScoringFeatureProviderTest` |
| TC-SCR-114 | Registers the round policy |  | `ScoringFeatureProviderTest` |
| TC-SCR-115 | Tags the round pointer purge as a rehearsal purger that runs at position 11 |  | `ScoringFeatureProviderTest` |
| TC-SCR-116 | Shares one event name lookup for the duration of a request |  | `ScoringFeatureProviderTest` |
| TC-SCR-117 | Lets an SSG officer view, create, update and delete rounds through the gate |  | `ScoringFeatureProviderTest` |
| TC-SCR-118 | Lets a JPG admin view, create and update rounds but not delete them through the gate |  | `ScoringFeatureProviderTest` |
| TC-SCR-119 | Lets COA and TVP staff view but not change rounds through the gate | Yes | `ScoringFeatureProviderTest` |
| TC-SCR-120 | Denies volunteers every round ability through the gate |  | `ScoringFeatureProviderTest` |
| TC-SCR-121 | Denies guests every round ability through the gate |  | `ScoringFeatureProviderTest` |
| TC-SCR-122 | Denies the abilities the policy does not define, even to the roles that manage rounds | Yes | `ScoringFeatureProviderTest` |
| TC-SCR-123 | Builds the data from the form state |  | `SaveRoundDataTest` |
| TC-SCR-124 | Carries the id of the round being edited |  | `SaveRoundDataTest` |
| TC-SCR-125 | Treats a missing, null or empty performance order as an empty list | Yes | `SaveRoundDataTest` |
| TC-SCR-126 | Keeps a performance order that is missing from the form as an empty list |  | `SaveRoundDataTest` |
| TC-SCR-127 | Rejects form state that is missing or not valid and names the field | Yes | `SaveRoundDataTest` |
| TC-SCR-128 | Describes each invalid round value in words an officer can act on |  | `SaveRoundDataTest` |
| TC-SCR-129 | Gives nobody points when the points table is empty but still ranks the entries | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-130 | Pays a lone entry the first row of the table | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-131 | Pays a lone entry nothing when the table is empty |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-132 | Returns an empty result for an event without entries | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-133 | Pays zero for ranks beyond the points table | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-134 | Lists every entry last, without rank or points, when all of them are out of the competition | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-135 | Treats forfeit, disqualified and no show alike under both forfeit policies | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-136 | Ignores a rank that was sent along with a non competing status |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-137 | Closes the gap a forfeit leaves and pays the freed row to the next entry under close_gap |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-138 | Leaves a vacated rank unpaid under keep_rank so nobody receives its row |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-139 | Applies the close_gap renumbering to a tie that follows a vacated rank |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-140 | Gives shared ranks the medal of the shared rank | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-141 | Lists competing entries by rank then entry id and the others by entry id |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-142 | Keeps the status of every entry in the result |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-143 | Returns the same result for the same input run twice | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-144 | Returns the same result whatever the order of the input entries | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-145 | Returns only whole numbers for ranks and points | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-146 | Does not change the input it was given |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-147 | Rejects invalid input with a validation problem that names the rule | Yes | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-148 | Reports the lowest entry id first when several entries are invalid |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-149 | Describes each invalid input in words an officer can act on |  | `ComputeEventPointsEdgeCasesTest` |
| TC-SCR-150 | Reproduces the worked examples of the scoring rules | Yes | `ComputeEventPointsGoldenTest` |
| TC-SCR-151 | Applies every tie policy together with every forfeit policy | Yes | `ComputeEventPointsGoldenTest` |
| TC-SCR-152 | Pays tied entries by the tie policy for ties of two, three and four at the top, the middle and the bottom | Yes | `ComputeEventPointsGoldenTest` |
| TC-SCR-153 | Rounds an average that is not a multiple of a tenth half up | Yes | `ComputeEventPointsGoldenTest` |
| TC-SCR-154 | Adds the points of EX-A, EX-B and EX-C into the EX-D standings |  | `ComputeEventPointsGoldenTest` |
| TC-SCR-155 | Moves two points between the two entries when a correction swaps first and second as in EX-F |  | `ComputeEventPointsGoldenTest` |
| TC-SCR-156 | Keeps the EX-G three-way tie within the documented rounding bound of its configured places |  | `ComputeEventPointsGoldenTest` |
| TC-SCR-157 | Pays the EX-G tie by the other tie policies as well | Yes | `ComputeEventPointsGoldenTest` |
| TC-SCR-158 | Accepts every generated ranking as valid under the forfeit policy it was generated for | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-159 | Agrees with an independent oracle on ranks and points for generated rankings | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-160 | Is deterministic and independent of the order of the input entries | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-161 | Lists competing entries by rank then id, then the others by id, with the medal of the displayed rank | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-162 | Gives entries that are out of the competition no rank, no points and no medal | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-163 | Never pays a better placed entry less than a worse placed one | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-164 | Conserves the points of the tied places exactly when the mean is a multiple of a tenth and within the rounding bound otherwise | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-165 | Renumbers competing ranks without gaps under close_gap and keeps the entered ranks under keep_rank | Yes | `ComputeEventPointsPropertiesTest` |
| TC-SCR-166 | Finds no violation in a ranking that is valid under either forfeit policy | Yes | `ValidateRankingTest` |
| TC-SCR-167 | Accepts a gap that a status explains under keep_rank and refuses it under close_gap | Yes | `ValidateRankingTest` |
| TC-SCR-168 | Reports the same violations under both forfeit policies for rankings that are wrong either way | Yes | `ValidateRankingTest` |
| TC-SCR-169 | Lists the violations in the same order whatever the order of the entries | Yes | `ValidateRankingTest` |
| TC-SCR-170 | Flags every entry of a group that breaks the ordering |  | `ValidateRankingTest` |
| TC-SCR-171 | Accepts under keep_rank a group of ties that fits behind the forfeits |  | `ValidateRankingTest` |
| TC-SCR-172 | Refuses under keep_rank a group of ties that needs more places than the entries have |  | `ValidateRankingTest` |
| TC-SCR-173 | Does not change the entries it was given |  | `ValidateRankingTest` |
| TC-SCR-174 | Lets the four staff roles read rounds and nobody else | Yes | `RoundAccessTest` |
| TC-SCR-175 | Lets only SSG officers and JPG admins manage rounds | Yes | `RoundAccessTest` |
| TC-SCR-176 | Lets only SSG officers delete rounds | Yes | `RoundAccessTest` |
| TC-SCR-177 | Lets only COA members and the system set the official version of a round | Yes | `RoundAccessTest` |
| TC-SCR-178 | Treats the system as able to set an official version but not to read or manage rounds |  | `RoundAccessTest` |
| TC-SCR-179 | Gives judges and users without a role no access at all | Yes | `RoundAccessTest` |
| TC-SCR-180 | Lets a manager through without an audit row |  | `RoundAccessTest` |
| TC-SCR-181 | Refuses a non-manager with a forbidden problem and audits the denied attempt | Yes | `RoundAccessTest` |
| TC-SCR-182 | Audits a denied creation without a round id |  | `RoundAccessTest` |
| TC-SCR-183 | Lets COA and the system through the official version check without an audit row | Yes | `RoundAccessTest` |
| TC-SCR-184 | Refuses everyone else the official version check and audits the denied attempt | Yes | `RoundAccessTest` |
| TC-SCR-185 | Reports the refusals as 403 forbidden problems without leaking details | Yes | `RoundAccessTest` |
| TC-SCR-186 | Refuses everyone but an SSG officer the deletion check and audits the denied attempt | Yes | `RoundAccessTest` |
| TC-SCR-187 | Lets an SSG officer through the deletion check without an audit row |  | `RoundAccessTest` |
| TC-SCR-188 | Answers the policy abilities through the access rules | Yes | `RoundAccessTest` |
| TC-SCR-189 | Denies a judge every policy ability |  | `RoundAccessTest` |

## Judging

Tests for judged events: PIN sign-in and lockout, judge tokens that only reach the judge's own rounds, blind scoring inside the scale, locking and unlocking a round, and the average tabulation that turns scores into a ranking.

Table: Test cases in the Judging area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-JDG-001 | Enters the scores of an absent judge from the paper tally and locks them |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-002 | Tabulates the round when the paper tally completes it |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-003 | Corrects a judge who already locked by writing the next revision |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-004 | Refuses a tally that does not cover every entry and criterion before it stores the photo |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-005 | Refuses a value outside the scale or off the step |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-006 | Requires a photo, a real photo and a reason |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-007 | Removes the stored photo when the tally is refused after the photo was stored |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-008 | Refuses a removed judge and removes the stored photo |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-009 | Lets only COA enter scores for a judge | Yes | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-010 | Keeps a tally photo from changing or being deleted |  | `EnterJudgeScoresForAbsentJudgeActionTest` |
| TC-JDG-011 | Creates the judge and the assignment and returns the pin once |  | `JudgeAssignmentActionsTest` |
| TC-JDG-012 | Never stores or audits the pin in plain text |  | `JudgeAssignmentActionsTest` |
| TC-JDG-013 | Draws a random pin for every judge |  | `JudgeAssignmentActionsTest` |
| TC-JDG-014 | Asks for a name when the handle is new and reuses the judge when the handle exists |  | `JudgeAssignmentActionsTest` |
| TC-JDG-015 | Refuses a judge that is already assigned to the event |  | `JudgeAssignmentActionsTest` |
| TC-JDG-016 | Assigns a removed judge again with a new pin while the judge has no scores |  | `JudgeAssignmentActionsTest` |
| TC-JDG-017 | Refuses to assign a judge again who was removed after scoring started |  | `JudgeAssignmentActionsTest` |
| TC-JDG-018 | Refuses an invalid handle, a long name and an event that is not judged |  | `JudgeAssignmentActionsTest` |
| TC-JDG-019 | Lets only the SSG officer and the JPG administrator manage judges | Yes | `JudgeAssignmentActionsTest` |
| TC-JDG-020 | Resets the pin, revokes the tokens of the judge for that event and audits the reset |  | `JudgeAssignmentActionsTest` |
| TC-JDG-021 | Refuses to reset the pin of a removed assignment and of an unknown one |  | `JudgeAssignmentActionsTest` |
| TC-JDG-022 | Removes an assignment before any round opens, revokes its tokens and audits it |  | `JudgeAssignmentActionsTest` |
| TC-JDG-023 | Refuses to remove an assignment once a round has opened |  | `JudgeAssignmentActionsTest` |
| TC-JDG-024 | Refuses to remove the same assignment twice |  | `JudgeAssignmentActionsTest` |
| TC-JDG-025 | Clears the lockout of a judge and audits it |  | `JudgeAssignmentActionsTest` |
| TC-JDG-026 | Leaves a judge that is not locked out alone and writes no audit row |  | `JudgeAssignmentActionsTest` |
| TC-JDG-027 | Refuses to unlock an unknown judge |  | `JudgeAssignmentActionsTest` |
| TC-JDG-028 | Locks a complete round for the judge, audits it and announces the progress |  | `LockRoundActionTest` |
| TC-JDG-029 | Counts the judges that have locked in the announcement |  | `LockRoundActionTest` |
| TC-JDG-030 | Refuses to lock a round that is not completely scored and writes nothing |  | `LockRoundActionTest` |
| TC-JDG-031 | Refuses to lock a round the judge has not scored at all |  | `LockRoundActionTest` |
| TC-JDG-032 | Returns the existing lock when the judge locks again and writes nothing new |  | `LockRoundActionTest` |
| TC-JDG-033 | Does not tabulate until the last active judge has locked |  | `LockRoundActionTest` |
| TC-JDG-034 | Leaves the judges that were removed out of the count that completes a round |  | `LockRoundActionTest` |
| TC-JDG-035 | Refuses a removed judge |  | `LockRoundActionTest` |
| TC-JDG-036 | Refuses a round outside the event of the token with a not found and audits the attempt |  | `LockRoundActionTest` |
| TC-JDG-037 | Refuses an unknown round with a not found |  | `LockRoundActionTest` |
| TC-JDG-038 | Refuses a round that is not a judged round |  | `LockRoundActionTest` |
| TC-JDG-039 | Refuses to lock while the scale and the criteria are not set |  | `LockRoundActionTest` |
| TC-JDG-040 | Keeps a lock out of reach of anyone but a judge |  | `LockRoundActionTest` |
| TC-JDG-041 | Issues a token for the one event whose pin matches, expiring six hours after the last session ends |  | `LoginJudgeActionTest` |
| TC-JDG-042 | Finds the judge whatever the case and the blanks around the handle |  | `LoginJudgeActionTest` |
| TC-JDG-043 | Expires the token at the end of the day of a last session without an end, plus six hours |  | `LoginJudgeActionTest` |
| TC-JDG-044 | Uses the last session by start time and not the one with the latest end |  | `LoginJudgeActionTest` |
| TC-JDG-045 | Expires the token at the end of the login day plus six hours when the event has no session |  | `LoginJudgeActionTest` |
| TC-JDG-046 | Refuses a correct pin for an event that ended more than six hours ago like any wrong credential |  | `LoginJudgeActionTest` |
| TC-JDG-047 | Answers a wrong pin and an unknown handle with the same error and counts the failure of a real handle |  | `LoginJudgeActionTest` |
| TC-JDG-048 | Never writes a pin to the audit log |  | `LoginJudgeActionTest` |
| TC-JDG-049 | Locks a real handle for fifteen minutes after five consecutive failures and audits the lockout once |  | `LoginJudgeActionTest` |
| TC-JDG-050 | Answers a locked handle with a 429 and the seconds left even for the correct pin, without counting more failures |  | `LoginJudgeActionTest` |
| TC-JDG-051 | Locks an unknown handle the same way and answers with the same 429 |  | `LoginJudgeActionTest` |
| TC-JDG-052 | Lets the correct pin in again once the lock has expired and resets the counter |  | `LoginJudgeActionTest` |
| TC-JDG-053 | Starts counting again after the lock expired and a wrong pin |  | `LoginJudgeActionTest` |
| TC-JDG-054 | Resets the failure counter on a successful login so that failures must be consecutive |  | `LoginJudgeActionTest` |
| TC-JDG-055 | Lets SSG or JPG unlock a locked handle at once |  | `LoginJudgeActionTest` |
| TC-JDG-056 | Refuses a removed assignment like a wrong pin |  | `LoginJudgeActionTest` |
| TC-JDG-057 | Logs a judge of two events in once per event with the pin of each |  | `LoginJudgeActionTest` |
| TC-JDG-058 | Treats an empty handle as an unknown one |  | `LoginJudgeActionTest` |
| TC-JDG-059 | Keeps the clock in the lock and does not read the system time |  | `LoginJudgeActionTest` |
| TC-JDG-060 | Stores the expiry of a session without an end in UTC so that the server enforces the same instant it reports |  | `LoginJudgeTokenLifetimeTest` |
| TC-JDG-061 | Stores the expiry of an event without any session in UTC |  | `LoginJudgeTokenLifetimeTest` |
| TC-JDG-062 | Counts the failures of an unknown handle as long as those of a real handle so that a slow trickle locks both |  | `LoginJudgeTokenLifetimeTest` |
| TC-JDG-063 | Deletes the scores, locks, tabulations, tally photos and unlock requests of the edition and keeps the scenario |  | `PurgeJudgingActionTest` |
| TC-JDG-064 | Leaves the judging data of other editions alone |  | `PurgeJudgingActionTest` |
| TC-JDG-065 | Does nothing for an edition without judged events |  | `PurgeJudgingActionTest` |
| TC-JDG-066 | Removes the tally photos only after the surrounding transaction commits |  | `PurgeJudgingActionTest` |
| TC-JDG-067 | Keeps the tally photos when a later step rolls the purge back with the rows |  | `PurgeJudgingActionTest` |
| TC-JDG-068 | Saves the draft scores of the first revision and returns the judge own scores |  | `SaveJudgeScoresActionTest` |
| TC-JDG-069 | Stores the exact decimal value |  | `SaveJudgeScoresActionTest` |
| TC-JDG-070 | Accepts a partial save and keeps the rest empty |  | `SaveJudgeScoresActionTest` |
| TC-JDG-071 | Accepts the lowest and the highest value of the scale |  | `SaveJudgeScoresActionTest` |
| TC-JDG-072 | Is idempotent by the natural key and replaces a draft value |  | `SaveJudgeScoresActionTest` |
| TC-JDG-073 | Refuses invalid scores with a field error and saves nothing | Yes | `SaveJudgeScoresActionTest` |
| TC-JDG-074 | Reports every faulty score of the same request together |  | `SaveJudgeScoresActionTest` |
| TC-JDG-075 | Refuses a round of another event with a not found and audits it |  | `SaveJudgeScoresActionTest` |
| TC-JDG-076 | Refuses a judge that was removed |  | `SaveJudgeScoresActionTest` |
| TC-JDG-077 | Refuses to score while the scale and the criteria are not set |  | `SaveJudgeScoresActionTest` |
| TC-JDG-078 | Keeps the scores of a locked revision untouched and answers round locked |  | `SaveJudgeScoresActionTest` |
| TC-JDG-079 | Opens the next revision after an unlock without touching the locked rows |  | `SaveJudgeScoresActionTest` |
| TC-JDG-080 | Answers round locked to a device that still sends the revision that was locked |  | `SaveJudgeScoresActionTest` |
| TC-JDG-081 | Refuses a revision that is ahead of the server |  | `SaveJudgeScoresActionTest` |
| TC-JDG-082 | Keeps the model from changing or deleting a score of a locked revision |  | `SaveJudgeScoresActionTest` |
| TC-JDG-083 | Lets the model change a draft score |  | `SaveJudgeScoresActionTest` |
| TC-JDG-084 | Keeps scoring out of reach of anyone but a judge | Yes | `SaveJudgeScoresActionTest` |
| TC-JDG-085 | Saves the method, the scale and the criteria of a judged event and audits the change |  | `SaveJudgingSetupActionTest` |
| TC-JDG-086 | Refuses weights that do not total 100 with the documented message | Yes | `SaveJudgingSetupActionTest` |
| TC-JDG-087 | Refuses an invalid scale, criterion or id with field errors and writes nothing | Yes | `SaveJudgingSetupActionTest` |
| TC-JDG-088 | Refuses a criterion id that belongs to another event |  | `SaveJudgingSetupActionTest` |
| TC-JDG-089 | Lets only the SSG officer and the JPG administrator save the setup | Yes | `SaveJudgingSetupActionTest` |
| TC-JDG-090 | Refuses an event that is not judged |  | `SaveJudgingSetupActionTest` |
| TC-JDG-091 | Writes nothing when nothing changed |  | `SaveJudgingSetupActionTest` |
| TC-JDG-092 | Reorders, renames, adds and removes criteria before any score exists |  | `SaveJudgingSetupActionTest` |
| TC-JDG-093 | Swaps the sequence of two criteria without breaking the unique key |  | `SaveJudgingSetupActionTest` |
| TC-JDG-094 | Keeps the scale and the criteria once a judge has saved a score but still lets the method change |  | `SaveJudgingSetupActionTest` |
| TC-JDG-095 | Tabulates the rounds that waited for a method as soon as one that works is set |  | `SaveJudgingSetupActionTest` |
| TC-JDG-096 | Does not tabulate when the method set still does not work |  | `SaveJudgingSetupActionTest` |
| TC-JDG-097 | Submits the final ranking of the only judged round when the last active judge locks |  | `TabulateRoundActionTest` |
| TC-JDG-098 | Averages the judges per criterion with exact arithmetic |  | `TabulateRoundActionTest` |
| TC-JDG-099 | Passes a tie on as shared ranks and never breaks it by row order |  | `TabulateRoundActionTest` |
| TC-JDG-100 | Does nothing when the same inputs were tabulated already |  | `TabulateRoundActionTest` |
| TC-JDG-101 | Refuses to tabulate while a judge has not locked |  | `TabulateRoundActionTest` |
| TC-JDG-102 | Keeps the lock and announces a blocked tabulation while the method is not set |  | `TabulateRoundActionTest` |
| TC-JDG-103 | Blocks a method that is not implemented yet | Yes | `TabulateRoundActionTest` |
| TC-JDG-104 | Throws the blocked tabulation to a direct caller after announcing it |  | `TabulateRoundActionTest` |
| TC-JDG-105 | Blocks a tabulation when the scale is missing |  | `TabulateRoundActionTest` |
| TC-JDG-106 | Keeps the lock and announces the refusal when the result cannot be submitted |  | `TabulateRoundActionTest` |
| TC-JDG-107 | Keeps the tabulation out of reach of anyone but the system | Yes | `TabulateRoundActionTest` |
| TC-JDG-108 | Supersedes the submitted version when the unlocked judge locks again with other scores |  | `TabulateRoundActionTest` |
| TC-JDG-109 | Supersedes a version that is under review when the round is tabulated again |  | `TabulateRoundActionTest` |
| TC-JDG-110 | Treats the lock of the same scores at a new revision as new inputs |  | `TabulateRoundActionTest` |
| TC-JDG-111 | Submits a round version when the event has several judged rounds and no rule picks the last one |  | `TabulateRoundActionTest` |
| TC-JDG-112 | Submits the final ranking from the last judged round under the last round only rule |  | `TabulateRoundActionTest` |
| TC-JDG-113 | Uses the revision each judge last locked and nothing from other revisions |  | `TabulateRoundActionTest` |
| TC-JDG-114 | Unlocks a locked judge with a reason, opens the next revision with a copy of the scores and audits it |  | `UnlockJudgeRoundActionTest` |
| TC-JDG-115 | Refuses a reason that is too short or too long and changes nothing | Yes | `UnlockJudgeRoundActionTest` |
| TC-JDG-116 | Lets only COA unlock a judge | Yes | `UnlockJudgeRoundActionTest` |
| TC-JDG-117 | Refuses a judge that has not locked the round and a judge that was unlocked already |  | `UnlockJudgeRoundActionTest` |
| TC-JDG-118 | Refuses to unlock a round whose tabulated result is already approved or reopened | Yes | `UnlockJudgeRoundActionTest` |
| TC-JDG-119 | Unlocks a round whose tabulated result was rejected or is still waiting | Yes | `UnlockJudgeRoundActionTest` |
| TC-JDG-120 | Refuses a removed judge, an unknown assignment, an unknown round and a round that is not judged |  | `UnlockJudgeRoundActionTest` |
| TC-JDG-121 | Refuses a round of another event |  | `UnlockJudgeRoundActionTest` |
| TC-JDG-122 | Keeps a lock row from changing except for the one time unlock columns |  | `UnlockJudgeRoundActionTest` |
| TC-JDG-123 | Files a request for a judge who locked the round |  | `UnlockRequestActionsTest` |
| TC-JDG-124 | Audits the filing of a request in the same transaction with the reason |  | `UnlockRequestActionsTest` |
| TC-JDG-125 | Writes no filing audit row for a refused request |  | `UnlockRequestActionsTest` |
| TC-JDG-126 | Rolls the request back when its audit row cannot be written |  | `UnlockRequestActionsTest` |
| TC-JDG-127 | Refuses a second pending request, a judge who is not locked and a short reason |  | `UnlockRequestActionsTest` |
| TC-JDG-128 | Lets only the SSG officer file a request | Yes | `UnlockRequestActionsTest` |
| TC-JDG-129 | Refuses a request for an unknown assignment or a round of another event |  | `UnlockRequestActionsTest` |
| TC-JDG-130 | Approves a request, unlocks the judge with the answer as the reason and closes the request |  | `UnlockRequestActionsTest` |
| TC-JDG-131 | Declines a request and leaves the judge locked |  | `UnlockRequestActionsTest` |
| TC-JDG-132 | Answers a request once |  | `UnlockRequestActionsTest` |
| TC-JDG-133 | Keeps the request pending when the unlock itself is refused |  | `UnlockRequestActionsTest` |
| TC-JDG-134 | Rolls the answer, the unlock and the audit rows back when the answer audit row cannot be written |  | `UnlockRequestActionsTest` |
| TC-JDG-135 | Refuses an unknown request and a short answer |  | `UnlockRequestActionsTest` |
| TC-JDG-136 | Lets only COA answer a request | Yes | `UnlockRequestActionsTest` |
| TC-JDG-137 | Keeps an answered request from changing and any request from being deleted |  | `UnlockRequestActionsTest` |
| TC-JDG-138 | Puts the own assignment id in the judge object of the login response and nowhere else |  | `JudgeAssignmentIdApiTest` |
| TC-JDG-139 | Gives each judge only the own assignment id on the assignments endpoint |  | `JudgeAssignmentIdApiTest` |
| TC-JDG-140 | Keeps the assignment id out of the round, the saved scores and the lock |  | `JudgeAssignmentIdApiTest` |
| TC-JDG-141 | Gives the assignment of the event the token is for when the judge sits on two events |  | `JudgeAssignmentIdApiTest` |
| TC-JDG-142 | Exposes the id that authorises the private channel of the judge |  | `JudgeAssignmentIdApiTest` |
| TC-JDG-143 | Exposes an id that no longer authorises once the seat is removed |  | `JudgeAssignmentIdApiTest` |
| TC-JDG-144 | Answers a correct login with the token, its expiry in Manila time and the judge |  | `JudgeLoginApiTest` |
| TC-JDG-145 | Gives a token that works on the judge endpoints |  | `JudgeLoginApiTest` |
| TC-JDG-146 | Answers a wrong pin and an unknown handle with the same 401 problem |  | `JudgeLoginApiTest` |
| TC-JDG-147 | Locks a real handle after five failures with a 429 problem and the seconds to wait |  | `JudgeLoginApiTest` |
| TC-JDG-148 | Locks an unknown handle the same way, with the same problem |  | `JudgeLoginApiTest` |
| TC-JDG-149 | Refuses the correct pin of a locked handle with the lock and never issues a token |  | `JudgeLoginApiTest` |
| TC-JDG-150 | Limits the login to five attempts a minute per address |  | `JudgeLoginApiTest` |
| TC-JDG-151 | Validates the handle and the pin | Yes | `JudgeLoginApiTest` |
| TC-JDG-152 | Does not start a session or set a cookie |  | `JudgeLoginApiTest` |
| TC-JDG-153 | Revokes a judge token on logout and refuses the same token afterwards |  | `JudgeLogoutApiTest` |
| TC-JDG-154 | Revokes only the token that was used |  | `JudgeLogoutApiTest` |
| TC-JDG-155 | Answers 401 to a logout without a token |  | `JudgeLogoutApiTest` |
| TC-JDG-156 | Has a sample for every judge resource so that none escapes the serialisation test |  | `JudgeResourcesTest` |
| TC-JDG-157 | Serialises every judge resource to exactly its documented top level keys and no forbidden key |  | `JudgeResourcesTest` |
| TC-JDG-158 | Lets the key assignment_id appear only at the top level of the assignments and in the judge of the token |  | `JudgeResourcesTest` |
| TC-JDG-159 | Shows a judge only the own handle, name and assignment when the token is issued |  | `JudgeResourcesTest` |
| TC-JDG-160 | Serialises the nested objects of a judge round as the documentation lists them |  | `JudgeResourcesTest` |
| TC-JDG-161 | Never lets any judge endpoint show another judge, a rank, a total, progress or a verification state |  | `JudgeResourcesTest` |
| TC-JDG-162 | Lists the event of the token with its judged rounds and the lock state of each |  | `JudgeRoundsApiTest` |
| TC-JDG-163 | Shows a round with its entries in performance order, the criteria, the scale and the lock |  | `JudgeRoundsApiTest` |
| TC-JDG-164 | Shows the lock time in Manila time once the judge has locked |  | `JudgeRoundsApiTest` |
| TC-JDG-165 | Answers 422 while the scale and the criteria are not set |  | `JudgeRoundsApiTest` |
| TC-JDG-166 | Saves draft scores and answers with the own scores of the revision |  | `JudgeRoundsApiTest` |
| TC-JDG-167 | Is idempotent when the same scores are sent again |  | `JudgeRoundsApiTest` |
| TC-JDG-168 | Rejects scores outside the scale or off the step with a 422 problem naming the field | Yes | `JudgeRoundsApiTest` |
| TC-JDG-169 | Validates the shape of the request | Yes | `JudgeRoundsApiTest` |
| TC-JDG-170 | Rejects an entry or a criterion that is not part of the round |  | `JudgeRoundsApiTest` |
| TC-JDG-171 | Answers 409 round locked to scores sent after the lock and keeps the locked scores |  | `JudgeRoundsApiTest` |
| TC-JDG-172 | Locks the round and answers with the lock, then answers the same again |  | `JudgeRoundsApiTest` |
| TC-JDG-173 | Answers 422 to a lock with scores missing |  | `JudgeRoundsApiTest` |
| TC-JDG-174 | Shows only the own scores with the revision and the lock |  | `JudgeRoundsApiTest` |
| TC-JDG-175 | Starts with no scores at the first revision |  | `JudgeRoundsApiTest` |
| TC-JDG-176 | Follows a COA unlock: the locked revision stays, the next revision opens with a copy and a stale device gets 409 |  | `JudgeRoundsApiTest` |
| TC-JDG-177 | Tabulates when the last judge locks over the api and shows the judge nothing of it |  | `JudgeRoundsApiTest` |
| TC-JDG-178 | Limits the reads of a token and answers 429 with Retry-After |  | `JudgeThrottleApiTest` |
| TC-JDG-179 | Limits the writes of a token and answers 429 with Retry-After |  | `JudgeThrottleApiTest` |
| TC-JDG-180 | Counts the limit per token, so another judge is not slowed down |  | `JudgeThrottleApiTest` |
| TC-JDG-181 | Answers 401 without a token | Yes | `JudgeTokenScopingApiTest` |
| TC-JDG-182 | Answers 401 to a token that does not exist | Yes | `JudgeTokenScopingApiTest` |
| TC-JDG-183 | Answers 401 to an expired token | Yes | `JudgeTokenScopingApiTest` |
| TC-JDG-184 | Answers 403 to a volunteer token and audits the attempt | Yes | `JudgeTokenScopingApiTest` |
| TC-JDG-185 | Answers 403 to a staff token |  | `JudgeTokenScopingApiTest` |
| TC-JDG-186 | Answers 404 for a round of another event and audits it | Yes | `JudgeTokenScopingApiTest` |
| TC-JDG-187 | Answers 404 for a round that does not exist, is not numeric or is not judged |  | `JudgeTokenScopingApiTest` |
| TC-JDG-188 | Answers 404 when the token is valid but the assignment was removed without revoking it | Yes | `JudgeTokenScopingApiTest` |
| TC-JDG-189 | Stops a token for good when the pin is reset |  | `JudgeTokenScopingApiTest` |
| TC-JDG-190 | Never lets one judge read or write the scores of another |  | `JudgeTokenScopingApiTest` |
| TC-JDG-191 | Keeps a judge token away from the volunteer endpoints |  | `JudgeTokenScopingApiTest` |
| TC-JDG-192 | Registers the page in the JPG panel only |  | `JudgeResetToolsPageTest` |
| TC-JDG-193 | Serves the page to the JPG admin only | Yes | `JudgeResetToolsPageTest` |
| TC-JDG-194 | Sends a guest to the login page |  | `JudgeResetToolsPageTest` |
| TC-JDG-195 | Refuses the Livewire page to every role but the JPG admin | Yes | `JudgeResetToolsPageTest` |
| TC-JDG-196 | Lists every judge of the current edition with the event and the account state |  | `JudgeResetToolsPageTest` |
| TC-JDG-197 | Shows a judge once for each event the judge is assigned to |  | `JudgeResetToolsPageTest` |
| TC-JDG-198 | Says so when no judge is assigned yet |  | `JudgeResetToolsPageTest` |
| TC-JDG-199 | Never renders a pin or a pin hash |  | `JudgeResetToolsPageTest` |
| TC-JDG-200 | Encodes the names it prints |  | `JudgeResetToolsPageTest` |
| TC-JDG-201 | Pages through the judges, 25 to a page |  | `JudgeResetToolsPageTest` |
| TC-JDG-202 | Searches by handle, name, affiliation and event |  | `JudgeResetToolsPageTest` |
| TC-JDG-203 | Resets a pin, shows it once in a modal and keeps it out of storage |  | `JudgeResetToolsPageTest` |
| TC-JDG-204 | Resets only the pin of the assignment it was called for when the judge sits on two events |  | `JudgeResetToolsPageTest` |
| TC-JDG-205 | Unlocks the account of a locked judge and records it |  | `JudgeResetToolsPageTest` |
| TC-JDG-206 | Offers only the actions that make sense for each row |  | `JudgeResetToolsPageTest` |
| TC-JDG-207 | Refuses a forged reset of a removed assignment |  | `JudgeResetToolsPageTest` |
| TC-JDG-208 | Refuses a forged unlock of an account that has nothing to clear |  | `JudgeResetToolsPageTest` |
| TC-JDG-209 | Refuses forged calls for an assignment of another edition |  | `JudgeResetToolsPageTest` |
| TC-JDG-210 | Stops forged calls at the panel once the user is no longer a JPG admin |  | `JudgeResetToolsPageTest` |
| TC-JDG-211 | Ignores a forged call of an action that does not exist |  | `JudgeResetToolsPageTest` |
| TC-JDG-212 | Lists the judges of the event with their handle, name, affiliation and state |  | `JudgesRelationManagerTest` |
| TC-JDG-213 | Assigns a judge, shows the pin card once and stores only the hash |  | `JudgesRelationManagerTest` |
| TC-JDG-214 | Refuses a duplicate or invalid judge with a notification and shows no pin card |  | `JudgesRelationManagerTest` |
| TC-JDG-215 | Resets a pin, shows the new one once and revokes the open session of the judge |  | `JudgesRelationManagerTest` |
| TC-JDG-216 | Removes a judge before the round opens |  | `JudgesRelationManagerTest` |
| TC-JDG-217 | Tells SSG why a judge cannot be removed once a round has opened |  | `JudgesRelationManagerTest` |
| TC-JDG-218 | Unlocks the account of a judge who was locked out |  | `JudgesRelationManagerTest` |
| TC-JDG-219 | Offers only the actions that make sense for each row |  | `JudgesRelationManagerTest` |
| TC-JDG-220 | Shows COA the judge records but no way to change them |  | `JudgesRelationManagerTest` |
| TC-JDG-221 | Refuses forged calls of the judge actions from COA |  | `JudgesRelationManagerTest` |
| TC-JDG-222 | Keeps the pin out of the page when it is not shown |  | `JudgesRelationManagerTest` |
| TC-JDG-223 | Lists the rounds whose judges all locked and that are not tabulated, with counts only |  | `JudgingDashboardTest` |
| TC-JDG-224 | Leaves out rounds that are tabulated or still being judged |  | `JudgingDashboardTest` |
| TC-JDG-225 | Shows an empty state when there is no judged event |  | `JudgingDashboardTest` |
| TC-JDG-226 | Leaves the rehearsal marker to the panel band on a rehearsal edition |  | `JudgingDashboardTest` |
| TC-JDG-227 | Turns every role but COA away from the widget |  | `JudgingDashboardTest` |
| TC-JDG-228 | Puts the widget on the COA dashboard |  | `JudgingDashboardTest` |
| TC-JDG-229 | Derives the round status from the real state |  | `JudgingDashboardTest` |
| TC-JDG-230 | Gives every round status and unlock request status a colour and an icon |  | `JudgingDashboardTest` |
| TC-JDG-231 | Shows the number of pending unlock requests as a navigation badge to COA |  | `JudgingDashboardTest` |
| TC-JDG-232 | Shows the number of pending unlock requests as a navigation badge to SSG |  | `JudgingDashboardTest` |
| TC-JDG-233 | Shows no unlock request badge when nothing is pending or the role may not see the inbox |  | `JudgingDashboardTest` |
| TC-JDG-234 | Lets SSG, COA and TVP open the progress page and shows the progress of every judged round | Yes | `JudgingProgressPagesTest` |
| TC-JDG-235 | Says "Not set" for a method that was never picked |  | `JudgingProgressPagesTest` |
| TC-JDG-236 | Says when everything is locked and the round is tabulated or waiting for a method |  | `JudgingProgressPagesTest` |
| TC-JDG-237 | Lists only the judged events of the current edition |  | `JudgingProgressPagesTest` |
| TC-JDG-238 | Forbids the page to a volunteer and to a guest |  | `JudgingProgressPagesTest` |
| TC-JDG-239 | Serves the page only to the role of the panel | Yes | `JudgingProgressPagesTest` |
| TC-JDG-240 | Shows the scores of each judge by handle to every staff role and never a name | Yes | `JudgingProgressPagesTest` |
| TC-JDG-241 | Lets COA unlock a judge with a reason |  | `JudgingProgressPagesTest` |
| TC-JDG-242 | Asks COA for a judge who locked and a reason of ten characters |  | `JudgingProgressPagesTest` |
| TC-JDG-243 | Keeps the COA actions off the SSG and TVP pages | Yes | `JudgingProgressPagesTest` |
| TC-JDG-244 | Keeps the request action off the COA and TVP pages and offers it to SSG |  | `JudgingProgressPagesTest` |
| TC-JDG-245 | Lets SSG ask COA to unlock a judge |  | `JudgingProgressPagesTest` |
| TC-JDG-246 | Lets COA enter the scores of an absent judge from a paper tally with a photo |  | `JudgingProgressPagesTest` |
| TC-JDG-247 | Asks for every score, the reason and the photo of a paper tally and refuses a value off the scale |  | `JudgingProgressPagesTest` |
| TC-JDG-248 | Keeps the tally and unlock actions off a volunteer even with forged calls |  | `JudgingProgressPagesTest` |
| TC-JDG-249 | Lists the judging setups of the judged events of the current edition with their method and scale |  | `JudgingSetupResourceTest` |
| TC-JDG-250 | Shows the number of criteria and of active judges |  | `JudgingSetupResourceTest` |
| TC-JDG-251 | Fills the form with the method, the scale and the criteria |  | `JudgingSetupResourceTest` |
| TC-JDG-252 | Saves the setup through the action and audits it |  | `JudgingSetupResourceTest` |
| TC-JDG-253 | Refuses weights that do not total 100 and shows the documented message |  | `JudgingSetupResourceTest` |
| TC-JDG-254 | Says the weights are fine when they total 100 |  | `JudgingSetupResourceTest` |
| TC-JDG-255 | Tells SSG the scale and the criteria are frozen once a judge has saved a score |  | `JudgingSetupResourceTest` |
| TC-JDG-256 | Validates the fields of the form before it calls the action |  | `JudgingSetupResourceTest` |
| TC-JDG-257 | Does not open the setup of an event outside the current edition |  | `JudgingSetupResourceTest` |
| TC-JDG-258 | Keeps the setup editor from every role but SSG and JPG | Yes | `JudgingSetupResourceTest` |
| TC-JDG-259 | Keeps the list from a volunteer |  | `JudgingSetupResourceTest` |
| TC-JDG-260 | Encodes markup in an event name and a criterion name |  | `JudgingSetupResourceTest` |
| TC-JDG-261 | Lists the requests of the current edition for COA and SSG with the judge handle, never the name | Yes | `UnlockRequestsPagesTest` |
| TC-JDG-262 | Offers the inbox to SSG and COA only |  | `UnlockRequestsPagesTest` |
| TC-JDG-263 | Forbids the inbox to a volunteer |  | `UnlockRequestsPagesTest` |
| TC-JDG-264 | Lets COA approve a request: the judge is unlocked and the request is closed with the reason |  | `UnlockRequestsPagesTest` |
| TC-JDG-265 | Lets COA decline a request and keeps the judge locked |  | `UnlockRequestsPagesTest` |
| TC-JDG-266 | Asks COA for a reason of ten characters and hides the answer actions once a request is answered |  | `UnlockRequestsPagesTest` |
| TC-JDG-267 | Tells COA when the request cannot be approved any more |  | `UnlockRequestsPagesTest` |
| TC-JDG-268 | Gives SSG no way to answer a request |  | `UnlockRequestsPagesTest` |
| TC-JDG-269 | Pages through the requests twenty five at a time, the waiting ones first |  | `UnlockRequestsPagesTest` |
| TC-JDG-270 | Encodes markup in a reason |  | `UnlockRequestsPagesTest` |
| TC-JDG-271 | Creates the judging setup of a judged event without a method |  | `CreateJudgingSetupForEventTest` |
| TC-JDG-272 | Is idempotent and leaves an existing setup alone |  | `CreateJudgingSetupForEventTest` |
| TC-JDG-273 | Creates the setup when SSG saves a judged event through the Events action |  | `CreateJudgingSetupForEventTest` |
| TC-JDG-274 | Does not create a setup for an event that is not judged |  | `CreateJudgingSetupForEventTest` |
| TC-JDG-275 | Keeps the creation of a setup out of reach of anyone but the system | Yes | `CreateJudgingSetupForEventTest` |
| TC-JDG-276 | Refuses a judge as the author of a setup |  | `CreateJudgingSetupForEventTest` |
| TC-JDG-277 | Allows one judge per handle |  | `ConstraintsTest` |
| TC-JDG-278 | Allows one judging setup per event |  | `ConstraintsTest` |
| TC-JDG-279 | Allows one criterion per sequence of a setup |  | `ConstraintsTest` |
| TC-JDG-280 | Allows one assignment per judge and setup |  | `ConstraintsTest` |
| TC-JDG-281 | Allows one score per judge, round, entry, criterion and revision |  | `ConstraintsTest` |
| TC-JDG-282 | Allows one lock per judge, round and revision |  | `ConstraintsTest` |
| TC-JDG-283 | Refuses a score for a judge, round, entry or criterion that does not exist | Yes | `ConstraintsTest` |
| TC-JDG-284 | Keeps the attributes only the actions set out of mass assignment | Yes | `ConstraintsTest` |
| TC-JDG-285 | Keeps the pin hash out of the serialised assignment |  | `ConstraintsTest` |
| TC-JDG-286 | Refuses to change or delete the insert-only tables |  | `ConstraintsTest` |
| TC-JDG-287 | Allows exactly the actors the access matrix names | Yes | `JudgingPoliciesTest` |
| TC-JDG-288 | Lets a judge view only the own judge record |  | `JudgingPoliciesTest` |
| TC-JDG-289 | Denies a guest every ability | Yes | `JudgingPoliciesTest` |
| TC-JDG-290 | Registers the matching policy for each model of Judging that has an entry point | Yes | `JudgingFeatureProviderTest` |
| TC-JDG-291 | Listens to a judged event being saved with a queued listener |  | `JudgingFeatureProviderTest` |
| TC-JDG-292 | Registers the purger with its order |  | `JudgingFeatureProviderTest` |
| TC-JDG-293 | Registers the judge routes in the api group | Yes | `JudgingFeatureProviderTest` |
| TC-JDG-294 | Throttles the login and guards every other judge route with a token |  | `JudgingFeatureProviderTest` |
| TC-JDG-295 | Throttles reads at the read limit and writes at the write limit |  | `JudgingFeatureProviderTest` |
| TC-JDG-296 | Is the implementation bound to the contract |  | `EloquentJudgeSeatsTest` |
| TC-JDG-297 | Names the event of the own active seat |  | `EloquentJudgeSeatsTest` |
| TC-JDG-298 | Names the event of the seat that was asked for when the judge sits on two events |  | `EloquentJudgeSeatsTest` |
| TC-JDG-299 | Says nothing about the seat of someone else |  | `EloquentJudgeSeatsTest` |
| TC-JDG-300 | Says nothing about a removed seat |  | `EloquentJudgeSeatsTest` |
| TC-JDG-301 | Says nothing about ids that do not exist |  | `EloquentJudgeSeatsTest` |
| TC-JDG-302 | Lists the active assignments of the event only |  | `EloquentJudgeSeatsTest` |
| TC-JDG-303 | Lists nothing for an event without a judging setup |  | `EloquentJudgeSeatsTest` |
| TC-JDG-304 | Lists nothing for a setup whose judges were all removed |  | `EloquentJudgeSeatsTest` |
| TC-JDG-305 | Lists the assignments in ascending id order whatever the order they were stored in |  | `EloquentJudgeSeatsTest` |
| TC-JDG-306 | Reads each answer with one query |  | `EloquentJudgeSeatsTest` |
| TC-JDG-307 | Parses a plain decimal into fixed point | Yes | `FixedPointTest` |
| TC-JDG-308 | Reads a stored decimal whatever the number of decimals the engine returns | Yes | `FixedPointTest` |
| TC-JDG-309 | Writes fixed point as a stored decimal and as a short text | Yes | `FixedPointTest` |
| TC-JDG-310 | Writes a number that json shows as an integer when it is whole |  | `FixedPointTest` |
| TC-JDG-311 | Refuses a number of decimals it does not know |  | `FixedPointTest` |
| TC-JDG-312 | Round trips every value of a scale of ten in thousandths |  | `FixedPointTest` |
| TC-JDG-313 | Draws a six digit pin and hashes it |  | `PinIssuerTest` |
| TC-JDG-314 | Draws different pins |  | `PinIssuerTest` |
| TC-JDG-315 | Can draw a pin with leading zeros |  | `PinIssuerTest` |
| TC-JDG-316 | Draws again when the pin opens another event of the same judge |  | `PinIssuerTest` |
| TC-JDG-317 | Gives up after twenty draws that all clash |  | `PinIssuerTest` |
| TC-JDG-318 | Reproduces the wireframe example of the judging rules |  | `TabulateAverageTest` |
| TC-JDG-319 | Takes the mean across judges per criterion before it weighs |  | `TabulateAverageTest` |
| TC-JDG-320 | Lists the entries best rank first |  | `TabulateAverageTest` |
| TC-JDG-321 | Gives a perfect score a total of one hundred and a zero score a total of zero |  | `TabulateAverageTest` |
| TC-JDG-322 | Ranks tied entries with a shared rank and skips the ranks they occupy |  | `TabulateAverageTest` |
| TC-JDG-323 | Ties every entry that has the same scores from every judge |  | `TabulateAverageTest` |
| TC-JDG-324 | Rounds the displayed total half up to a thousandth | Yes | `TabulateAverageTest` |
| TC-JDG-325 | Rounds a third of a thousandth down and two thirds up | Yes | `TabulateAverageTest` |
| TC-JDG-326 | Compares entries on the exact numerators, never on the rounded totals |  | `TabulateAverageTest` |
| TC-JDG-327 | Does not depend on the order of the entries, the criteria, the judges or the cells |  | `TabulateAverageTest` |
| TC-JDG-328 | Returns the same result for any order of a random valid input and a valid competition ranking | Yes | `TabulateAverageTest` |
| TC-JDG-329 | Refuses input that cannot be tabulated exactly with a typed error | Yes | `TabulateAverageTest` |
| TC-JDG-330 | Names the entry, the criterion and the judge assignment of a missing score |  | `TabulateAverageTest` |
| TC-JDG-331 | Stores the exact numerators in the output array |  | `TabulateAverageTest` |
| TC-JDG-332 | Handles the largest judge count and scale the engine accepts without losing precision |  | `TabulateAverageTest` |
| TC-JDG-333 | Is a pure function of its input |  | `TabulateAverageTest` |

## Standings

Tests for the department standings and the overall score, including the golden tests for EX-A to EX-I and property tests that the result is the same in any input order and on every recompute. EX-G waits for a rounding decision and EX-H and EX-I use illustrative weights.

Table: Test cases in the Standings area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-STD-001 | Deletes the snapshots and the tie decisions of the edition and nothing else |  | `PurgeStandingsActionTest` |
| TC-STD-002 | Does nothing for an edition without standings |  | `PurgeStandingsActionTest` |
| TC-STD-003 | Is one of the purgers the rehearsal reset runs, after the pointers into result versions are cleared |  | `PurgeStandingsActionTest` |
| TC-STD-004 | Stores an official and a projected snapshot of the worked example |  | `RecomputeStandingsActionTest` |
| TC-STD-005 | Gives the official and the projected snapshot different hashes because the view is part of the input |  | `RecomputeStandingsActionTest` |
| TC-STD-006 | Lists the counted rankings of the edition, newest version first, with their category and ranks |  | `RecomputeStandingsActionTest` |
| TC-STD-007 | Feeds each view with its own results: official counts approved, projected adds submitted, released only what was published |  | `RecomputeStandingsActionTest` |
| TC-STD-008 | Carries the ranks of the version published before a correction |  | `RecomputeStandingsActionTest` |
| TC-STD-009 | Recomputes official and projected when no view is named and honours the order and the repeats of the views named |  | `RecomputeStandingsActionTest` |
| TC-STD-010 | Asks the official results for the view it computes |  | `RecomputeStandingsActionTest` |
| TC-STD-011 | Lists a department that only has entries without a result, with zero points after the others and tied among themselves |  | `RecomputeStandingsActionTest` |
| TC-STD-012 | Stores an empty snapshot when the edition has no scored event |  | `RecomputeStandingsActionTest` |
| TC-STD-013 | Leaves out events that are not scored and events of another edition |  | `RecomputeStandingsActionTest` |
| TC-STD-014 | Orders by the tie-break rules of the edition as the contract returns them |  | `RecomputeStandingsActionTest` |
| TC-STD-015 | Is idempotent: the same input stores nothing new and announces an unchanged recompute |  | `RecomputeStandingsActionTest` |
| TC-STD-016 | Stores a new snapshot when an input changes and announces it as changed |  | `RecomputeStandingsActionTest` |
| TC-STD-017 | Stores a new snapshot when only the points table changes |  | `RecomputeStandingsActionTest` |
| TC-STD-018 | Writes one standings.recomputed audit row for each snapshot it stores and none for a repeat |  | `RecomputeStandingsActionTest` |
| TC-STD-019 | Names the snapshot it replaces in the audit row of the next one |  | `RecomputeStandingsActionTest` |
| TC-STD-020 | Computes a rehearsal edition through the same path |  | `RecomputeStandingsActionTest` |
| TC-STD-021 | Keeps the snapshots of two editions apart |  | `RecomputeStandingsActionTest` |
| TC-STD-022 | Allows only COA and the system to recompute | Yes | `RecomputeStandingsActionTest` |
| TC-STD-023 | Refuses an unauthorised actor before it looks at the edition and audits the denial without the unknown edition |  | `RecomputeStandingsActionTest` |
| TC-STD-024 | Reports an unknown edition and stores nothing |  | `RecomputeStandingsActionTest` |
| TC-STD-025 | Rolls every snapshot back when the audit log is unavailable |  | `RecomputeStandingsActionTest` |
| TC-STD-026 | Rolls the official snapshot back when the projected view cannot be computed |  | `RecomputeStandingsActionTest` |
| TC-STD-027 | Fails on an entry that belongs to no department instead of leaving it out |  | `RecomputeStandingsActionTest` |
| TC-STD-028 | Counts the forfeit, disqualification and no show of an entry and pays no points for them |  | `RecomputeStandingsActionTest` |
| TC-STD-029 | Reads the entries of the edition once per recompute, not once per view |  | `RecomputeStandingsActionTest` |
| TC-STD-030 | Applies a tie decision stored for the edition and ignores one stored for another edition |  | `RecomputeStandingsActionTest` |
| TC-STD-031 | Records the decision, orders the tied departments and recomputes official and projected |  | `RecordTieDecisionActionTest` |
| TC-STD-032 | Writes the tie.decided audit row with the reason and the decided order |  | `RecordTieDecisionActionTest` |
| TC-STD-033 | Stores a new official snapshot for the decision and a first projected one in the same transaction |  | `RecordTieDecisionActionTest` |
| TC-STD-034 | Announces both recomputed views as changed |  | `RecordTieDecisionActionTest` |
| TC-STD-035 | Orders a three-way tie and gives the departments the ranks they occupy |  | `RecordTieDecisionActionTest` |
| TC-STD-036 | Keeps the decision for the released view too, which the public page is built from |  | `RecordTieDecisionActionTest` |
| TC-STD-037 | Trims the reason before it stores it and accepts the shortest and the longest allowed | Yes | `RecordTieDecisionActionTest` |
| TC-STD-038 | Refuses a reason that is too short or too long and stores nothing | Yes | `RecordTieDecisionActionTest` |
| TC-STD-039 | Refuses departments and an order that do not describe one group | Yes | `RecordTieDecisionActionTest` |
| TC-STD-040 | Refuses a group that is not tied in the latest official standings and rolls the recompute back | Yes | `RecordTieDecisionActionTest` |
| TC-STD-041 | Refuses a decision when nothing is tied |  | `RecordTieDecisionActionTest` |
| TC-STD-042 | Refuses a second decision for a group the first one already settled |  | `RecordTieDecisionActionTest` |
| TC-STD-043 | Keeps a stored decision for a group that is no longer tied and uses it again if the same tie returns |  | `RecordTieDecisionActionTest` |
| TC-STD-044 | Allows only COA to record a decision and audits every refusal | Yes | `RecordTieDecisionActionTest` |
| TC-STD-045 | Refuses a COA actor that has no user id to record as the decider |  | `RecordTieDecisionActionTest` |
| TC-STD-046 | Reports an unknown edition after the authorisation and stores nothing |  | `RecordTieDecisionActionTest` |
| TC-STD-047 | Stores neither the decision nor any snapshot when the audit log is unavailable |  | `RecordTieDecisionActionTest` |
| TC-STD-048 | Keeps decisions of one edition out of another |  | `RecordTieDecisionActionTest` |
| TC-STD-049 | Offers the tie decision to COA while the official standings hold a tie |  | `CoaStandingsPageTest` |
| TC-STD-050 | Hides the tie decision when nothing is tied |  | `CoaStandingsPageTest` |
| TC-STD-051 | Records a tie decision from the form, announces it and shows the decided order |  | `CoaStandingsPageTest` |
| TC-STD-052 | Fills the decided order with the departments of the group chosen |  | `CoaStandingsPageTest` |
| TC-STD-053 | Asks for the group, the order and a reason of at least ten characters |  | `CoaStandingsPageTest` |
| TC-STD-054 | Offers only the groups that are tied and refuses any other value of the group |  | `CoaStandingsPageTest` |
| TC-STD-055 | Tells COA when the order does not name each tied department once |  | `CoaStandingsPageTest` |
| TC-STD-056 | Keeps the tie decision away from every role but COA even when the mount call is forged | Yes | `CoaStandingsPageTest` |
| TC-STD-057 | Recomputes the standings on request |  | `CoaStandingsPageTest` |
| TC-STD-058 | Asks for a confirmation before it recomputes |  | `CoaStandingsPageTest` |
| TC-STD-059 | Keeps the recompute away from roles that may not recompute even when the mount call is forged |  | `CoaStandingsPageTest` |
| TC-STD-060 | Does not offer the recompute action when there is no edition |  | `CoaStandingsPageTest` |
| TC-STD-061 | Lets only COA use the two actions | Yes | `CoaStandingsPageTest` |
| TC-STD-062 | Shows the official points of the current edition | Yes | `PanelWidgetsTest` |
| TC-STD-063 | Lists the five best departments with rank, code, name and points in the preview |  | `PanelWidgetsTest` |
| TC-STD-064 | Summarises the points of every department for assistive technology in the chart |  | `PanelWidgetsTest` |
| TC-STD-065 | Leaves the rehearsal marker to the panel band on a rehearsal edition | Yes | `PanelWidgetsTest` |
| TC-STD-066 | Shows an empty state when nothing has been computed | Yes | `PanelWidgetsTest` |
| TC-STD-067 | Shows an empty state when there is no edition | Yes | `PanelWidgetsTest` |
| TC-STD-068 | Turns every other role away from the chart of SSG |  | `PanelWidgetsTest` |
| TC-STD-069 | Turns every other role away from the preview of TVP |  | `PanelWidgetsTest` |
| TC-STD-070 | Puts the widgets on the dashboard of their panel | Yes | `PanelWidgetsTest` |
| TC-STD-071 | Shows the overall score in the preview of a percentage-based edition |  | `PanelWidgetsTest` |
| TC-STD-072 | Charts the overall score of a percentage-based edition |  | `PanelWidgetsTest` |
| TC-STD-073 | Shows the official standings of the current edition first, best rank on top | Yes | `StandingsPagesTest` |
| TC-STD-074 | Opens at its panel address for its own role | Yes | `StandingsPagesTest` |
| TC-STD-075 | Turns away a role that does not belong to the panel and sends a guest to the login | Yes | `StandingsPagesTest` |
| TC-STD-076 | Shows the projected standings with the label that they include unverified results | Yes | `StandingsPagesTest` |
| TC-STD-077 | Falls back to the official view when the tab is forged to anything else | Yes | `StandingsPagesTest` |
| TC-STD-078 | Flags tied departments with a badge and names them in a notice |  | `StandingsPagesTest` |
| TC-STD-079 | Does not announce a tie when none exists |  | `StandingsPagesTest` |
| TC-STD-080 | Opens the breakdown of a department with its result in every counted event |  | `StandingsPagesTest` |
| TC-STD-081 | Shows a forfeit in the breakdown without a rank |  | `StandingsPagesTest` |
| TC-STD-082 | Opens no breakdown for a department the standings do not hold |  | `StandingsPagesTest` |
| TC-STD-083 | Says so in the breakdown of a department that has no counted result yet |  | `StandingsPagesTest` |
| TC-STD-084 | Says so when there is no active or selected edition and shows no table |  | `StandingsPagesTest` |
| TC-STD-085 | Says so when nothing has been computed yet |  | `StandingsPagesTest` |
| TC-STD-086 | Shows only the standings of the current edition |  | `StandingsPagesTest` |
| TC-STD-087 | Encodes department names that contain markup |  | `StandingsPagesTest` |
| TC-STD-088 | Locks the edition the page was opened on so a client cannot point it elsewhere |  | `StandingsPagesTest` |
| TC-STD-089 | Lets the four staff roles open the page and refuses a volunteer | Yes | `StandingsPagesTest` |
| TC-STD-090 | Refuses to mount for a volunteer |  | `StandingsPagesTest` |
| TC-STD-091 | Has no recompute or tie decision action on the read-only pages | Yes | `StandingsPagesTest` |
| TC-STD-092 | Ranks a percentage-based edition by overall score and shows it next to the points | Yes | `StandingsPagesTest` |
| TC-STD-093 | Breaks a department down by category in a percentage-based edition |  | `StandingsPagesTest` |
| TC-STD-094 | Shows no overall score column for accumulated points |  | `StandingsPagesTest` |
| TC-STD-095 | Returns nothing when no snapshot exists for the edition and view |  | `EloquentStandingsQueryTest` |
| TC-STD-096 | Rebuilds the standings and the counted rankings from the stored snapshot |  | `EloquentStandingsQueryTest` |
| TC-STD-097 | Reads the newest snapshot of each view |  | `EloquentStandingsQueryTest` |
| TC-STD-098 | Refuses a stored snapshot it cannot read instead of showing wrong standings |  | `EloquentStandingsQueryTest` |
| TC-STD-099 | Casts the view, the computation time and the payload |  | `StandingSnapshotTest` |
| TC-STD-100 | Refuses to change a snapshot |  | `StandingSnapshotTest` |
| TC-STD-101 | Refuses to delete a snapshot |  | `StandingSnapshotTest` |
| TC-STD-102 | Fills only the columns the fillable list names and refuses the rest |  | `StandingSnapshotTest` |
| TC-STD-103 | Needs an existing edition |  | `StandingSnapshotTest` |
| TC-STD-104 | Finds the latest snapshot of an edition and view by computation time, then by id |  | `StandingSnapshotTest` |
| TC-STD-105 | Casts the departments and the order to arrays and reads them as whole numbers |  | `TieDecisionTest` |
| TC-STD-106 | Leaves out stored values that are not whole numbers so the engine rejects the decision |  | `TieDecisionTest` |
| TC-STD-107 | Refuses to change a decision |  | `TieDecisionTest` |
| TC-STD-108 | Refuses to delete a decision |  | `TieDecisionTest` |
| TC-STD-109 | Needs an existing edition and an existing user |  | `TieDecisionTest` |
| TC-STD-110 | Fills only the columns the fillable list names and refuses the rest |  | `TieDecisionTest` |
| TC-STD-111 | Applies the documented standings rights per role through the gate | Yes | `StandingsPolicyTest` |
| TC-STD-112 | Answers the same for a user and for the actor data of that user | Yes | `StandingsPolicyTest` |
| TC-STD-113 | Lets the system recompute and nothing else |  | `StandingsPolicyTest` |
| TC-STD-114 | Denies a guest every ability | Yes | `StandingsPolicyTest` |
| TC-STD-115 | Binds the standings query to its Eloquent implementation |  | `StandingsFeatureProviderTest` |
| TC-STD-116 | Registers the standings policy for the snapshot model |  | `StandingsFeatureProviderTest` |
| TC-STD-117 | Gives Sports and Academic the same influence whatever their point scales in example H |  | `ComputeOverallScoresTest` |
| TC-STD-118 | Keeps accumulated points for the same results in example H |  | `ComputeOverallScoresTest` |
| TC-STD-119 | Breaks the overall score down by category in example H |  | `ComputeOverallScoresTest` |
| TC-STD-120 | Gives every department that leads a category the full weight of it |  | `ComputeOverallScoresTest` |
| TC-STD-121 | Applies uneven weights and reports an exact tie in example I |  | `ComputeOverallScoresTest` |
| TC-STD-122 | Separates an overall tie with the tie-break rules |  | `ComputeOverallScoresTest` |
| TC-STD-123 | Scores nothing for a weighted category without results and ties everyone at zero before any result |  | `ComputeOverallScoresTest` |
| TC-STD-124 | Refuses a counted event whose category has no weight |  | `ComputeOverallScoresTest` |
| TC-STD-125 | Rounds each contribution half up in integer hundredths of a percent |  | `ComputeOverallScoresTest` |
| TC-STD-126 | Gives the same scores whatever order the weights and departments arrive in |  | `ComputeOverallScoresTest` |
| TC-STD-127 | Computes the worked examples of the scoring rules | Yes | `ComputeStandingsGoldenTest` |
| TC-STD-128 | Breaks the EX-E tie exactly as the rule list orders it | Yes | `ComputeStandingsGoldenTest` |
| TC-STD-129 | Lists the per-event breakdown of a department in event order |  | `ComputeStandingsGoldenTest` |
| TC-STD-130 | Lists the counted final rankings with their displayed ranks, newest version first |  | `ComputeStandingsGoldenTest` |
| TC-STD-131 | Agrees with an independent oracle on totals, medals, ranks and tie flags for generated inputs | Yes | `ComputeStandingsPropertiesTest` |
| TC-STD-132 | Does not change when the order of the input changes | Yes | `ComputeStandingsPropertiesTest` |
| TC-STD-133 | Gives the same rows and the same inputs hash when computed twice | Yes | `ComputeStandingsPropertiesTest` |
| TC-STD-134 | Hands out exactly the points the event engine awards, never more or less | Yes | `ComputeStandingsPropertiesTest` |
| TC-STD-135 | Never lets a department that has more points rank below one that has fewer | Yes | `ComputeStandingsPropertiesTest` |
| TC-STD-136 | Applies each tie-break rule type as documented | Yes | `ComputeStandingsRulesTest` |
| TC-STD-137 | Ranks tied departments with competition ranking and flags them | Yes | `ComputeStandingsRulesTest` |
| TC-STD-138 | Applies the rules in the order of their position, not the order of the list |  | `ComputeStandingsRulesTest` |
| TC-STD-139 | Always orders by total points first, even when the rule list leaves total_points out |  | `ComputeStandingsRulesTest` |
| TC-STD-140 | Does not separate departments that no rule separates by id or by row order |  | `ComputeStandingsRulesTest` |
| TC-STD-141 | Counts every entry of a department in an event |  | `ComputeStandingsRulesTest` |
| TC-STD-142 | Counts forfeit, disqualification and no show as forfeits and pays nothing for them |  | `ComputeStandingsRulesTest` |
| TC-STD-143 | Lists an event in which nobody competed with no ranks |  | `ComputeStandingsRulesTest` |
| TC-STD-144 | Uses the tie and forfeit policy of each event |  | `ComputeStandingsRulesTest` |
| TC-STD-145 | Carries the previous ranks of a corrected event |  | `ComputeStandingsRulesTest` |
| TC-STD-146 | Lists the counted rankings most recently released first, unreleased ones after them by version |  | `ComputeStandingsRulesTest` |
| TC-STD-147 | Reports no rows and no events when there is nothing to rank |  | `ComputeStandingsRulesTest` |
| TC-STD-148 | Refuses input it cannot rank instead of guessing | Yes | `ComputeStandingsRulesTest` |
| TC-STD-149 | Leaves a tie alone when the rule list ends in manual and no decision is stored |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-150 | Orders a tied group as the stored decision says and ends the tie |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-151 | Applies a stored decision even when the rule list has no manual rule, because a tie that remains is always for COA to decide |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-152 | Gives a decided group the ranks it occupies and the next department the rank after them |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-153 | Ignores a decision that does not cover exactly the departments still tied | Yes | `ComputeStandingsTieDecisionTest` |
| TC-STD-154 | Lets the decision with the highest id win when two cover the same departments, whatever the order of the list |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-155 | Decides only the departments the other rules leave tied |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-156 | Ignores a decision for departments that are not tied at all |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-157 | Applies a decision at the position of the manual rule, before the rules listed after it |  | `ComputeStandingsTieDecisionTest` |
| TC-STD-158 | Lets the four staff roles view, COA and the system recompute, and COA alone decide a tie | Yes | `StandingsAccessTest` |
| TC-STD-159 | Answers the policy the same way for the actor data and for the user behind it | Yes | `StandingsAccessTest` |
| TC-STD-160 | Names the abilities the access matrix lists |  | `StandingsAccessTest` |
| TC-STD-161 | Writes points in tenths as decimal text without a float | Yes | `SmallSupportTest` |
| TC-STD-162 | Finds the groups of departments that share a rank and no rule separates |  | `SmallSupportTest` |
| TC-STD-163 | Finds no group when nothing is tied |  | `SmallSupportTest` |
| TC-STD-164 | Reads whole numbers out of a form value the way the repeater and the select send them | Yes | `SmallSupportTest` |
| TC-STD-165 | Builds the tie decision from the form state and turns a reason that is not text into an empty one |  | `SmallSupportTest` |
| TC-STD-166 | Hashes the same input to the same sha256 every time |  | `StandingsInputHasherTest` |
| TC-STD-167 | Hashes the same facts in any order to the same value |  | `StandingsInputHasherTest` |
| TC-STD-168 | Hashes the departments of a tie decision as a set but its decided order as a sequence |  | `StandingsInputHasherTest` |
| TC-STD-169 | Hashes a different value when anything the standings depend on changes | Yes | `StandingsInputHasherTest` |
| TC-STD-170 | Hashes accumulated points exactly as before the overall scoring method existed |  | `StandingsInputHasherTest` |
| TC-STD-171 | Hashes a different value when a category weight or its name changes |  | `StandingsInputHasherTest` |
| TC-STD-172 | Versions the hash so a change of the engine can invalidate stored snapshots |  | `StandingsInputHasherTest` |
| TC-STD-173 | Turns a result into a versioned payload and back without losing anything |  | `StandingsSnapshotCodecTest` |
| TC-STD-174 | Stores the payload as plain json values only |  | `StandingsSnapshotCodecTest` |
| TC-STD-175 | Reads a valid hand-written payload |  | `StandingsSnapshotCodecTest` |
| TC-STD-176 | Reads a version 1 payload as accumulated points |  | `StandingsSnapshotCodecTest` |
| TC-STD-177 | Turns a percentage-based result into a version 2 payload and back without losing anything |  | `StandingsSnapshotCodecTest` |
| TC-STD-178 | Refuses a version 2 payload without a scoring method |  | `StandingsSnapshotCodecTest` |
| TC-STD-179 | Refuses a payload of a schema version it does not know |  | `StandingsSnapshotCodecTest` |
| TC-STD-180 | Refuses a payload without a schema version |  | `StandingsSnapshotCodecTest` |
| TC-STD-181 | Names the damaged part of a payload | Yes | `StandingsSnapshotCodecTest` |

## PublicRanking

Tests for the public side: the release command that publishes only approved results past their release time, the snapshot file, the board and the public API, the public page route, and the identity-only republish after a department or category change. Rehearsal editions never publish.

Table: Test cases in the PublicRanking area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-PUB-001 | Marks the last snapshot as final once the edition is closed, without releasing anything new |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-002 | Does not finalize twice and does not release a result that became due after the edition was closed |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-003 | Repairs the file of a closed edition that is already final |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-004 | Leaves the snapshot of an edition that is still active alone |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-005 | Writes the final snapshot again when the file holds the document of another edition |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-006 | Removes a stray file when no closed edition has a snapshot |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-007 | Has nothing to finalize when a closed edition never released anything |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-008 | Never finalizes a snapshot of a rehearsal edition |  | `FinalizeClosedEditionActionTest` |
| TC-PUB-009 | Refuses everyone but the system | Yes | `FinalizeClosedEditionActionTest` |
| TC-PUB-010 | Publishes a due final ranking, recomputes the released standings and writes the snapshot |  | `ReleaseDueActionTest` |
| TC-PUB-011 | Publishes the overall score of a percentage-based edition next to the points |  | `ReleaseDueActionTest` |
| TC-PUB-012 | Records one audit row for the run next to the publication and the recomputation |  | `ReleaseDueActionTest` |
| TC-PUB-013 | Never releases a result early and releases it on time |  | `ReleaseDueActionTest` |
| TC-PUB-014 | Leaves a result that is not approved out of the release |  | `ReleaseDueActionTest` |
| TC-PUB-015 | Does nothing for a rehearsal edition |  | `ReleaseDueActionTest` |
| TC-PUB-016 | Keeps the results of a rehearsal edition away from the release of the active real edition |  | `ReleaseDueActionTest` |
| TC-PUB-017 | Does nothing for a closed real edition that was never released and for a draft one | Yes | `ReleaseDueActionTest` |
| TC-PUB-018 | Does nothing when nothing is due and the file is current |  | `ReleaseDueActionTest` |
| TC-PUB-019 | Counts versions up with every release and lists the newest ranking first |  | `ReleaseDueActionTest` |
| TC-PUB-020 | Releases several due rankings in one version |  | `ReleaseDueActionTest` |
| TC-PUB-021 | Shows a correction as corrected with the previous ranks, and only after the correction is released |  | `ReleaseDueActionTest` |
| TC-PUB-022 | Drops the previous ranks of a correction once the note window has passed but keeps the tag |  | `ReleaseDueActionTest` |
| TC-PUB-023 | Marks a tie and explains it |  | `ReleaseDueActionTest` |
| TC-PUB-024 | Carries no key outside the public allow list |  | `ReleaseDueActionTest` |
| TC-PUB-025 | Keeps the database and the previous file when the release fails half way |  | `ReleaseDueActionTest` |
| TC-PUB-026 | Keeps the committed snapshot and the old file when the file cannot be replaced, then repairs it on the next run |  | `ReleaseDueActionTest` |
| TC-PUB-027 | Does not announce a release when the file is only written again | Yes | `ReleaseDueActionTest` |
| TC-PUB-028 | Removes the file of the earlier edition when a new edition is active and has no snapshot yet |  | `ReleaseDueActionTest` |
| TC-PUB-029 | Has nothing left to remove on the next run |  | `ReleaseDueActionTest` |
| TC-PUB-030 | Releases the first result of the new edition after the file of the earlier edition was removed |  | `ReleaseDueActionTest` |
| TC-PUB-031 | Replaces the file of the earlier edition when the new edition releases before it was removed |  | `ReleaseDueActionTest` |
| TC-PUB-032 | Removes a damaged file when no snapshot belongs to the current edition |  | `ReleaseDueActionTest` |
| TC-PUB-033 | Removes a stray file when no edition has a snapshot at all |  | `ReleaseDueActionTest` |
| TC-PUB-034 | Removes the file left by an earlier edition while only a rehearsal is active |  | `ReleaseDueActionTest` |
| TC-PUB-035 | Writes the file again when it holds another edition with the same version and time |  | `ReleaseDueActionTest` |
| TC-PUB-036 | Writes the file again when it carries no edition at all |  | `ReleaseDueActionTest` |
| TC-PUB-037 | Keeps the file and fails the run when it cannot be removed, and removes it once it can |  | `ReleaseDueActionTest` |
| TC-PUB-038 | Writes the file again when it was removed or holds another version | Yes | `ReleaseDueActionTest` |
| TC-PUB-039 | Refuses everyone but the system and records the denied attempt | Yes | `ReleaseDueActionTest` |
| TC-PUB-040 | Republishes the public snapshot with the saved department colours and the same results |  | `RepublishSnapshotActionTest` |
| TC-PUB-041 | Never publishes a result whose release time has not come |  | `RepublishSnapshotActionTest` |
| TC-PUB-042 | Carries a new department code into the event ranks and a new category name into the recent results |  | `RepublishSnapshotActionTest` |
| TC-PUB-043 | Serves the republished snapshot on the board and the public API with a new ETag |  | `RepublishSnapshotActionTest` |
| TC-PUB-044 | Never publishes a rehearsal edition |  | `RepublishSnapshotActionTest` |
| TC-PUB-045 | Leaves the final snapshot of a closed edition alone |  | `RepublishSnapshotActionTest` |
| TC-PUB-046 | Does nothing before the first release of the edition |  | `RepublishSnapshotActionTest` |
| TC-PUB-047 | Lets only the system republish and audits a refused attempt |  | `RepublishSnapshotActionTest` |
| TC-PUB-048 | Keeps the saved colours when the file cannot be written and repairs the file at the next release run |  | `RepublishSnapshotActionTest` |
| TC-PUB-049 | Says there is nothing to release and succeeds |  | `ReleaseDueCommandTest` |
| TC-PUB-050 | Releases what is due and writes the snapshot |  | `ReleaseDueCommandTest` |
| TC-PUB-051 | Does the same on the second run without releasing again |  | `ReleaseDueCommandTest` |
| TC-PUB-052 | Fails with a message when the snapshot file cannot be written and repairs it next time |  | `ReleaseDueCommandTest` |
| TC-PUB-053 | Marks the snapshot as final after the edition closed |  | `ReleaseDueCommandTest` |
| TC-PUB-054 | Is registered with the console kernel |  | `ReleaseDueCommandTest` |
| TC-PUB-055 | Removes the file of an earlier edition and says so when a new edition has nothing released yet |  | `ReleaseDueCommandTest` |
| TC-PUB-056 | Fails with a message when the file of an earlier edition cannot be removed |  | `ReleaseDueCommandTest` |
| TC-PUB-057 | Lists an approved final ranking that waits for its release time | Yes | `ReleaseWidgetsTest` |
| TC-PUB-058 | Lists the earliest release first and says when one is already due |  | `ReleaseWidgetsTest` |
| TC-PUB-059 | Leaves out a final ranking that was already released |  | `ReleaseWidgetsTest` |
| TC-PUB-060 | Says so when nothing waits for release |  | `ReleaseWidgetsTest` |
| TC-PUB-061 | Says so when no edition is current |  | `ReleaseWidgetsTest` |
| TC-PUB-062 | Says a rehearsal edition is never published |  | `ReleaseWidgetsTest` |
| TC-PUB-063 | Loads once without polling |  | `ReleaseWidgetsTest` |
| TC-PUB-064 | Links to the public ranking page |  | `ReleaseWidgetsTest` |
| TC-PUB-065 | Shows the upcoming releases to the SSG officer and TVP staff only | Yes | `ReleaseWidgetsTest` |
| TC-PUB-066 | Refuses the upcoming releases to the other roles | Yes | `ReleaseWidgetsTest` |
| TC-PUB-067 | Refuses the upcoming releases to a guest |  | `ReleaseWidgetsTest` |
| TC-PUB-068 | Shows the release status after a release | Yes | `ReleaseWidgetsTest` |
| TC-PUB-069 | Warns when a due release has not gone out yet | Yes | `ReleaseWidgetsTest` |
| TC-PUB-070 | Says nothing was released yet before the first release |  | `ReleaseWidgetsTest` |
| TC-PUB-071 | Reports a rehearsal edition as not published |  | `ReleaseWidgetsTest` |
| TC-PUB-072 | Says so when no edition is current for the release status |  | `ReleaseWidgetsTest` |
| TC-PUB-073 | Refreshes the release status every thirty seconds |  | `ReleaseWidgetsTest` |
| TC-PUB-074 | Shows the release status to the JPG administrator and TVP staff only | Yes | `ReleaseWidgetsTest` |
| TC-PUB-075 | Refuses the release status to the other roles | Yes | `ReleaseWidgetsTest` |
| TC-PUB-076 | Puts the release widgets in the order of each dashboard |  | `ReleaseWidgetsTest` |
| TC-PUB-077 | Registers each widget in its own panels only | Yes | `ReleaseWidgetsTest` |
| TC-PUB-078 | Answers not found with the empty state message before the first release |  | `BoardStandingsTest` |
| TC-PUB-079 | Is served from the root of the board folder |  | `BoardStandingsTest` |
| TC-PUB-080 | Streams the file with an entity tag and the caching headers of docs/14 |  | `BoardStandingsTest` |
| TC-PUB-081 | Answers 304 without a body when the entity tag still matches |  | `BoardStandingsTest` |
| TC-PUB-082 | Answers the new document when the entity tag is stale |  | `BoardStandingsTest` |
| TC-PUB-083 | Answers 200 for an entity tag that is not the current one and for none | Yes | `BoardStandingsTest` |
| TC-PUB-084 | Falls back to the newest snapshot of the database when the file is missing |  | `BoardStandingsTest` |
| TC-PUB-085 | Falls back to the database when the file is damaged |  | `BoardStandingsTest` |
| TC-PUB-086 | Sets no cookie even when the request carries one |  | `BoardStandingsTest` |
| TC-PUB-087 | Carries only allow listed keys and no personal data |  | `BoardStandingsTest` |
| TC-PUB-088 | Never serves a snapshot of a rehearsal edition from the database |  | `BoardStandingsTest` |
| TC-PUB-089 | Accepts reads only |  | `BoardStandingsTest` |
| TC-PUB-090 | Does not serve the file of an earlier edition once a new edition is active |  | `BoardStandingsTest` |
| TC-PUB-091 | Serves the snapshot of the current edition when the file holds another edition |  | `BoardStandingsTest` |
| TC-PUB-092 | Does not serve a stray file while no edition has a snapshot |  | `BoardStandingsTest` |
| TC-PUB-093 | Does not serve a file that carries no edition |  | `BoardStandingsTest` |
| TC-PUB-094 | Carries the edition id only at the edition of the document |  | `BoardStandingsTest` |
| TC-PUB-095 | Is named and lives under the versioned api prefix |  | `PublicStandingsApiTest` |
| TC-PUB-096 | Answers a problem document before the first release |  | `PublicStandingsApiTest` |
| TC-PUB-097 | Returns the released document from the database with its entity tag |  | `PublicStandingsApiTest` |
| TC-PUB-098 | Answers from the database even when the file is missing |  | `PublicStandingsApiTest` |
| TC-PUB-099 | Answers 304 when the entity tag matches and the new document once it changed |  | `PublicStandingsApiTest` |
| TC-PUB-100 | Shows the final flag of a closed edition |  | `PublicStandingsApiTest` |
| TC-PUB-101 | Never shows a snapshot of a rehearsal edition |  | `PublicStandingsApiTest` |
| TC-PUB-102 | Throttles reads per address |  | `PublicStandingsApiTest` |
| TC-PUB-103 | Accepts reads only |  | `PublicStandingsApiTest` |
| TC-PUB-104 | Renders the ranking page without data before the first release |  | `RankingPageTest` |
| TC-PUB-105 | Hands the released document to the page |  | `RankingPageTest` |
| TC-PUB-106 | Shares no user and sets no cookie |  | `RankingPageTest` |
| TC-PUB-107 | Puts only allow listed keys in the props of the page |  | `RankingPageTest` |
| TC-PUB-108 | Can be cached by the proxy for a short time |  | `RankingPageTest` |
| TC-PUB-109 | Is served by the ranking controller on a route that starts no session |  | `RankingPageTest` |
| TC-PUB-110 | Shows the final snapshot of a closed edition with the final flag |  | `RankingPageTest` |
| TC-PUB-111 | Shows the empty state for a new active edition rather than the final page of an older one |  | `RankingPageTest` |
| TC-PUB-112 | Shows the newest closed edition when no edition is active |  | `RankingPageTest` |
| TC-PUB-113 | Never shows a snapshot of a rehearsal edition |  | `RankingPageTest` |
| TC-PUB-114 | Hands out the payload with the edition of the row, even when the stored payload has none |  | `PublicSnapshotLocatorTest` |
| TC-PUB-115 | Trusts the edition of the row over an id inside the stored payload |  | `PublicSnapshotLocatorTest` |
| TC-PUB-116 | Names the edition of an older version the same way |  | `PublicSnapshotLocatorTest` |
| TC-PUB-117 | Casts the version, the payload and the creation time |  | `PublishedSnapshotTest` |
| TC-PUB-118 | Refuses to change a snapshot |  | `PublishedSnapshotTest` |
| TC-PUB-119 | Refuses to delete a snapshot |  | `PublishedSnapshotTest` |
| TC-PUB-120 | Fills only the columns the fillable list names and refuses the rest |  | `PublishedSnapshotTest` |
| TC-PUB-121 | Stores one version of an edition only once |  | `PublishedSnapshotTest` |
| TC-PUB-122 | Lets two editions use the same version number |  | `PublishedSnapshotTest` |
| TC-PUB-123 | Needs an existing edition |  | `PublishedSnapshotTest` |
| TC-PUB-124 | Lets only the system release |  | `PublishedSnapshotPolicyTest` |
| TC-PUB-125 | Refuses every person and every judge | Yes | `PublishedSnapshotPolicyTest` |
| TC-PUB-126 | Refuses to create, change or delete a snapshot for anyone | Yes | `PublishedSnapshotPolicyTest` |
| TC-PUB-127 | Refuses a signed in user model as well as the data object |  | `PublishedSnapshotPolicyTest` |
| TC-PUB-128 | Reads the snapshot settings from the configuration |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-129 | Falls back to the documented defaults when the configuration is unusable |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-130 | Ships the configured defaults of the repository |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-131 | Gives the snapshot file the configured path |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-132 | Registers the policy of the published snapshot |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-133 | Registers the public routes with their names |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-134 | Throttles the api route with the read limiter and leaves the board route open for the proxy |  | `PublicRankingFeatureProviderTest` |
| TC-PUB-135 | Is the follow-up the application runs after a directory change |  | `RefreshAfterDirectoryChangeTest` |
| TC-PUB-136 | Recomputes the official and projected standings with the saved department colours | Yes | `RefreshAfterDirectoryChangeTest` |
| TC-PUB-137 | Recomputes a rehearsal edition and a draft edition that already have standings |  | `RefreshAfterDirectoryChangeTest` |
| TC-PUB-138 | Leaves a closed edition and an edition without standings untouched |  | `RefreshAfterDirectoryChangeTest` |
| TC-PUB-139 | Recomputes the standings when a category is renamed |  | `RefreshAfterDirectoryChangeTest` |
| TC-PUB-140 | Creates the directory and writes the document |  | `SnapshotFileTest` |
| TC-PUB-141 | Replaces the previous document in one step |  | `SnapshotFileTest` |
| TC-PUB-142 | Keeps the previous document and removes the temporary file when the replacement fails |  | `SnapshotFileTest` |
| TC-PUB-143 | Leaves nothing behind when the first write fails |  | `SnapshotFileTest` |
| TC-PUB-144 | Refuses a document that does not carry the version it is written for | Yes | `SnapshotFileTest` |
| TC-PUB-145 | Reports the edition, the version and the generation time of the file on disk |  | `SnapshotFileTest` |
| TC-PUB-146 | Does not match a document of another edition with the same version and time |  | `SnapshotFileTest` |
| TC-PUB-147 | Does not match a document that carries no edition |  | `SnapshotFileTest` |
| TC-PUB-148 | Treats a damaged file as having no version and no edition |  | `SnapshotFileTest` |
| TC-PUB-149 | Knows whether the file exists and removes it |  | `SnapshotFileTest` |
| TC-PUB-150 | Removes a damaged file as well |  | `SnapshotFileTest` |
| TC-PUB-151 | Has nothing to do when asked to remove a file that is not there |  | `SnapshotFileTest` |
| TC-PUB-152 | Leaves a folder at the path alone |  | `SnapshotFileTest` |
| TC-PUB-153 | Keeps the file and says so when it cannot be removed |  | `SnapshotFileTest` |
| TC-PUB-154 | Reports an error raised while removing as a write failure |  | `SnapshotFileTest` |
| TC-PUB-155 | Cannot write when the directory is a file |  | `SnapshotFileTest` |
| TC-PUB-156 | Replaces the identity of each known department and keeps every number |  | `RefreshDirectoryIdentityTest` |
| TC-PUB-157 | Renames the department in the event ranks and in the ranks before a correction |  | `RefreshDirectoryIdentityTest` |
| TC-PUB-158 | Returns the standings unchanged when no department or category is known |  | `RefreshDirectoryIdentityTest` |
| TC-PUB-159 | Builds the public document of docs/14 from released standings |  | `SnapshotBuilderTest` |
| TC-PUB-160 | Writes points as a one decimal number taken from integer tenths |  | `SnapshotBuilderTest` |
| TC-PUB-161 | Keeps the standing rows in the order the standings gave them |  | `SnapshotBuilderTest` |
| TC-PUB-162 | Lists at most the recent limit, the most recently released first |  | `SnapshotBuilderTest` |
| TC-PUB-163 | Lists nothing when the recent limit is zero |  | `SnapshotBuilderTest` |
| TC-PUB-164 | Leaves out a ranking without a release time or released after the generation time |  | `SnapshotBuilderTest` |
| TC-PUB-165 | Keeps the previous ranks of a correction only while it is less than the note window old | Yes | `SnapshotBuilderTest` |
| TC-PUB-166 | Honours a different note window |  | `SnapshotBuilderTest` |
| TC-PUB-167 | Does not show previous ranks for a ranking that is not a correction |  | `SnapshotBuilderTest` |
| TC-PUB-168 | Shows a correction without previous ranks as corrected with an empty note |  | `SnapshotBuilderTest` |
| TC-PUB-169 | Adds one note for each tied group and none when nothing is tied |  | `SnapshotBuilderTest` |
| TC-PUB-170 | Names three tied departments with a comma and an and |  | `SnapshotBuilderTest` |
| TC-PUB-171 | Marks tied rows in the standings |  | `SnapshotBuilderTest` |
| TC-PUB-172 | Builds an empty document before anything counts |  | `SnapshotBuilderTest` |
| TC-PUB-173 | Carries the final flag of a closed edition |  | `SnapshotBuilderTest` |
| TC-PUB-174 | Gives the same document for the same input |  | `SnapshotBuilderTest` |
| TC-PUB-175 | Puts only allow listed keys in the document |  | `SnapshotBuilderTest` |
| TC-PUB-176 | Leaves every internal id out of the document except the id of the edition |  | `SnapshotBuilderTest` |
| TC-PUB-177 | Does not touch the events it is given |  | `SnapshotBuilderTest` |
| TC-PUB-178 | Is a pure function: no clock, randomness, facade, container or database in its source |  | `SnapshotBuilderTest` |
| TC-PUB-179 | Adds the scoring method and each overall score for a percentage-based edition |  | `SnapshotBuilderTest` |
| TC-PUB-180 | Leaves the scoring method and overall scores out of an accumulated points document |  | `SnapshotBuilderTest` |
| TC-PUB-181 | Keeps the zero fraction and writes unicode and slashes as they are |  | `SnapshotJsonTest` |
| TC-PUB-182 | Decodes an object into a payload |  | `SnapshotJsonTest` |
| TC-PUB-183 | Refuses text that is not a json object | Yes | `SnapshotJsonTest` |
| TC-PUB-184 | Derives the entity tag from the version and the body |  | `SnapshotJsonTest` |

## Notifications

Tests for who is told what and how: recipients per event, the wording, delivery to the database and the realtime channels, who may listen on which channel, and that a rehearsal edition never reaches an outside channel.

Table: Test cases in the Notifications area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-NTF-001 | Registers one authorisation route that takes the web session and the sanctum token |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-002 | Has no second authorisation route under the api prefix |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-003 | Registers the six channel patterns of docs/12 through routes/channels.php |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-004 | Authorises a staff session for the private channel of the role and edition |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-005 | Answers the Echo handshake with a GET as well |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-006 | Refuses a staff session for the channel of another role | Yes | `BroadcastAuthEndpointsTest` |
| TC-NTF-007 | Refuses a guest |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-008 | Authorises a volunteer bearer token for the own user channel only |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-009 | Refuses a volunteer bearer token on every staff channel | Yes | `BroadcastAuthEndpointsTest` |
| TC-NTF-010 | Authorises a judge bearer token for the channel of the own seat of the event of the token |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-011 | Refuses a request without a token or with an unknown token |  | `BroadcastAuthEndpointsTest` |
| TC-NTF-012 | Admits only the role of the channel to its edition channel | Yes | `ChannelAuthorisationTest` |
| TC-NTF-013 | Admits only the jpg administrator to the global jpg channel |  | `ChannelAuthorisationTest` |
| TC-NTF-014 | Admits a user only to the own user channel |  | `ChannelAuthorisationTest` |
| TC-NTF-015 | Never admits a judge to a user channel even when the numeric ids are equal |  | `ChannelAuthorisationTest` |
| TC-NTF-016 | Admits a judge only to the channel of the own assignment with a token of the event of that assignment |  | `ChannelAuthorisationTest` |
| TC-NTF-017 | Refuses a judge whose token carries the ability of another event |  | `ChannelAuthorisationTest` |
| TC-NTF-018 | Refuses a judge token that holds the wildcard ability instead of the event ability |  | `ChannelAuthorisationTest` |
| TC-NTF-019 | Refuses a judge without any token |  | `ChannelAuthorisationTest` |
| TC-NTF-020 | Follows the real seats of Judging: an active seat with a token of its event is admitted |  | `ChannelAuthorisationTest` |
| TC-NTF-021 | Refuses a judge whose seat was removed |  | `ChannelAuthorisationTest` |
| TC-NTF-022 | Refuses an edition that does not exist |  | `ChannelAuthorisationTest` |
| TC-NTF-023 | Never throws on a malformed channel key and answers false | Yes | `ChannelAuthorisationTest` |
| TC-NTF-024 | Exposes the channel patterns and names of docs/12 |  | `ChannelAuthorisationTest` |
| TC-NTF-025 | Words a submitted result for staff and confirms it to the volunteer |  | `ComposerWordingTest` |
| TC-NTF-026 | Names the version when a result was submitted again |  | `ComposerWordingTest` |
| TC-NTF-027 | Shows the claimant to COA only when a result goes under review |  | `ComposerWordingTest` |
| TC-NTF-028 | Tells the volunteers assigned to the event only when the version has no owner |  | `ComposerWordingTest` |
| TC-NTF-029 | Falls back to COA when the claimant is unknown |  | `ComposerWordingTest` |
| TC-NTF-030 | Announces the public release time of a verified final ranking in Asia/Manila |  | `ComposerWordingTest` |
| TC-NTF-031 | Adds the release date when the release falls on another day |  | `ComposerWordingTest` |
| TC-NTF-032 | Mentions a correction and leaves the release out for a round result |  | `ComposerWordingTest` |
| TC-NTF-033 | Gives the volunteer the reason of a correction and keeps it out of the staff notices |  | `ComposerWordingTest` |
| TC-NTF-034 | Lists the change lines of a correction for the volunteer and keeps them out of the staff notices |  | `ComposerWordingTest` |
| TC-NTF-035 | Shows the first five change lines and counts the rest |  | `ComposerWordingTest` |
| TC-NTF-036 | Adds the overflow marker of the verification summary to the count of hidden lines |  | `ComposerWordingTest` |
| TC-NTF-037 | Gives the volunteer the reason of a rejection and keeps it out of the staff notices |  | `ComposerWordingTest` |
| TC-NTF-038 | Trims a long reason to the excerpt limit |  | `ComposerWordingTest` |
| TC-NTF-039 | Words the staff feed for a reopened and a locked result |  | `ComposerWordingTest` |
| TC-NTF-040 | Tells COA about late evidence |  | `ComposerWordingTest` |
| TC-NTF-041 | Names the department of a reported forfeit |  | `ComposerWordingTest` |
| TC-NTF-042 | Shows the lock progress to staff and only the own lock to the judge |  | `ComposerWordingTest` |
| TC-NTF-043 | Words a tabulated round, a tabulated final ranking and a blocked tabulation |  | `ComposerWordingTest` |
| TC-NTF-044 | Keeps an unknown tabulation block reason out of the notice |  | `ComposerWordingTest` |
| TC-NTF-045 | Tells the judge about an unlock without the reason |  | `ComposerWordingTest` |
| TC-NTF-046 | Words a changed schedule with the new and the old placement in Asia/Manila |  | `ComposerWordingTest` |
| TC-NTF-047 | Falls back to a plain notice when the new placement cannot be read |  | `ComposerWordingTest` |
| TC-NTF-048 | Words a public release and counts the results |  | `ComposerWordingTest` |
| TC-NTF-049 | Sends nothing for a release that released no result |  | `ComposerWordingTest` |
| TC-NTF-050 | Words the queue age alert for SSG and COA |  | `ComposerWordingTest` |
| TC-NTF-051 | Words a system alert for JPG with the severity as the status |  | `ComposerWordingTest` |
| TC-NTF-052 | Trims a long system alert to the limit |  | `ComposerWordingTest` |
| TC-NTF-053 | Stamps every notice with the clock time in Asia/Manila |  | `ComposerWordingTest` |
| TC-NTF-054 | Points every group to the page of its own surface | Yes | `ComposerWordingTest` |
| TC-NTF-055 | Names the subject of each notice for the delivery log | Yes | `ComposerWordingTest` |
| TC-NTF-056 | Stores the Filament database payload for every user of the role |  | `DatabaseDeliveryTest` |
| TC-NTF-057 | Links the notification to the page of the recipient surface |  | `DatabaseDeliveryTest` |
| TC-NTF-058 | Stores user text escaped so that markup in an event name is never rendered |  | `DatabaseDeliveryTest` |
| TC-NTF-059 | Stores a replayed delivery once and logs both attempts |  | `DatabaseDeliveryTest` |
| TC-NTF-060 | Logs one sent row per user and never the summary of the notice |  | `DatabaseDeliveryTest` |
| TC-NTF-061 | Stores nothing and logs the recipients as skipped when database notifications are switched off |  | `DatabaseDeliveryTest` |
| TC-NTF-062 | Logs a failed attempt and lets the queue retry when the user model is not configured |  | `DatabaseDeliveryTest` |
| TC-NTF-063 | Shows the notification in the bell of its recipient only |  | `DatabaseDeliveryTest` |
| TC-NTF-064 | Stores a database notification for each recipient and broadcasts on the role and user channels |  | `DeliveryPipelineTest` |
| TC-NTF-065 | Notifies the assigned volunteers and judges of a schedule change on their own channels |  | `DeliveryPipelineTest` |
| TC-NTF-066 | Tells a judge about an unlock on the judge channel only and never stores a database row for a judge |  | `DeliveryPipelineTest` |
| TC-NTF-067 | Delivers a system alert to JPG only |  | `DeliveryPipelineTest` |
| TC-NTF-068 | Delivers a late backup or a full disk to JPG like every other system alert | Yes | `DeliveryPipelineTest` |
| TC-NTF-069 | Tells nobody about a release that released no result |  | `DeliveryPipelineTest` |
| TC-NTF-070 | Logs every attempt of the pipeline with its channel, recipient and status |  | `DeliveryPipelineTest` |
| TC-NTF-071 | Stamps every log row with the edition and the subject of the event |  | `DeliveryPipelineTest` |
| TC-NTF-072 | Stamps the log rows of a forfeit with the forfeit report |  | `DeliveryPipelineTest` |
| TC-NTF-073 | Stamps the log rows of a judge lock with the assignment of the judge |  | `DeliveryPipelineTest` |
| TC-NTF-074 | Stamps a system alert with no edition and no subject |  | `DeliveryPipelineTest` |
| TC-NTF-075 | Never writes a summary, a reason, an event name or a link into the delivery log |  | `DeliveryPipelineTest` |
| TC-NTF-076 | Writes nothing and sends nothing when both channels are switched off but still logs the skipped attempts |  | `DeliveryPipelineTest` |
| TC-NTF-077 | Still stores the database notification when only realtime is switched off |  | `DeliveryPipelineTest` |
| TC-NTF-078 | Does not fail an event for a role that has no account |  | `DeliveryPipelineTest` |
| TC-NTF-079 | Hands the attempt number of the queue job to the delivery log |  | `DeliveryPipelineTest` |
| TC-NTF-080 | Lets the broadcast listener fail so that the queue retries while the database listener is unaffected |  | `DeliveryPipelineTest` |
| TC-NTF-081 | Returns how many audiences a domain event was prepared for |  | `DeliveryPipelineTest` |
| TC-NTF-082 | Prepares one planned notification per audience and dispatches it once |  | `DeliveryPipelineTest` |
| TC-NTF-083 | Names the refresh event like the listener of the Filament bell |  | `FilamentBellRefreshTest` |
| TC-NTF-084 | Goes to the private user channel of each recipient with an empty payload |  | `FilamentBellRefreshTest` |
| TC-NTF-085 | Uses the channel the bell of the panel listens on and that the user channel authorises |  | `FilamentBellRefreshTest` |
| TC-NTF-086 | Broadcasts the refresh on the user channel of the recipient once the rows are stored |  | `FilamentBellRefreshTest` |
| TC-NTF-087 | Opens for the jpg administrator |  | `NotificationLogPageTest` |
| TC-NTF-088 | Answers every other role with 403 at the panel door | Yes | `NotificationLogPageTest` |
| TC-NTF-089 | Sends a guest to the panel login |  | `NotificationLogPageTest` |
| TC-NTF-090 | Grants the page policy to the jpg administrator only | Yes | `NotificationLogPageTest` |
| TC-NTF-091 | Refuses a guest at the page policy |  | `NotificationLogPageTest` |
| TC-NTF-092 | Refuses to mount for a role outside the page policy | Yes | `NotificationLogPageTest` |
| TC-NTF-093 | Lists the delivery attempts newest first |  | `NotificationLogPageTest` |
| TC-NTF-094 | Filters by status, channel and type |  | `NotificationLogPageTest` |
| TC-NTF-095 | Shows the edition name and the subject and filters by edition |  | `NotificationLogPageTest` |
| TC-NTF-096 | Filters by the date range in Asia/Manila |  | `NotificationLogPageTest` |
| TC-NTF-097 | Paginates the list at 25 rows by default |  | `NotificationLogPageTest` |
| TC-NTF-098 | Shows the error of a failed attempt and none of the message body |  | `NotificationLogPageTest` |
| TC-NTF-099 | Has no create, edit or delete action |  | `NotificationLogPageTest` |
| TC-NTF-100 | Keeps the log append-only at the model level |  | `NotificationLogPageTest` |
| TC-NTF-101 | Puts the notification log in the System navigation group |  | `NotificationLogPresentationTest` |
| TC-NTF-102 | Gives every delivery status a label, a colour and an icon | Yes | `NotificationLogPresentationTest` |
| TC-NTF-103 | Gives every channel a label, a colour and an icon |  | `NotificationLogPresentationTest` |
| TC-NTF-104 | Colours internal and external channels apart |  | `NotificationLogPresentationTest` |
| TC-NTF-105 | Shows the channel and status badges with their labels |  | `NotificationLogPresentationTest` |
| TC-NTF-106 | Labels the edition of a rehearsal entry |  | `NotificationLogPresentationTest` |
| TC-NTF-107 | Does not label the edition of a real entry as a rehearsal |  | `NotificationLogPresentationTest` |
| TC-NTF-108 | Says what an empty log holds |  | `NotificationLogPresentationTest` |
| TC-NTF-109 | Hides the subject id column until it is switched on |  | `NotificationLogPresentationTest` |
| TC-NTF-110 | Is listed in the bootstrap providers |  | `NotificationsFeatureProviderTest` |
| TC-NTF-111 | Listens to the seventeen domain events of the other features |  | `NotificationsFeatureProviderTest` |
| TC-NTF-112 | Queues every listener after commit with three tries and a 5 then 15 second backoff | Yes | `NotificationsFeatureProviderTest` |
| TC-NTF-113 | Pushes the queue job of a domain event with the retry options of the listener |  | `NotificationsFeatureProviderTest` |
| TC-NTF-114 | Fans a prepared notification out to the database and the realtime listener |  | `NotificationsFeatureProviderTest` |
| TC-NTF-115 | Declares both wire events as broadcast events that dispatch after commit | Yes | `NotificationsFeatureProviderTest` |
| TC-NTF-116 | Registers the log policy so that only the jpg administrator may view the log |  | `NotificationsFeatureProviderTest` |
| TC-NTF-117 | Reads the judge seats from the contract that Judging binds |  | `NotificationsFeatureProviderTest` |
| TC-NTF-118 | Tags the log purger for the rehearsal reset with order 40 |  | `NotificationsFeatureProviderTest` |
| TC-NTF-119 | Deletes the log rows of the edition and keeps every other row |  | `PurgeNotificationLogActionTest` |
| TC-NTF-120 | Does nothing for an edition without log rows |  | `PurgeNotificationLogActionTest` |
| TC-NTF-121 | Is run by the rehearsal reset, which keeps the log of a real edition |  | `PurgeNotificationLogActionTest` |
| TC-NTF-122 | Leaves the rows of a real edition alone because the reset refuses to run against it |  | `PurgeNotificationLogActionTest` |
| TC-NTF-123 | Broadcasts a staff notice once on the private role channel of the edition |  | `RealtimeDeliveryTest` |
| TC-NTF-124 | Sends the documented payload fields and nothing else |  | `RealtimeDeliveryTest` |
| TC-NTF-125 | Sends text fields only, never a record id, a user id or a score value | Yes | `RealtimeDeliveryTest` |
| TC-NTF-126 | Tells a judge no count, no total and no other judge | Yes | `RealtimeDeliveryTest` |
| TC-NTF-127 | Addresses the owner and each assigned volunteer on the own private user channel |  | `RealtimeDeliveryTest` |
| TC-NTF-128 | Addresses a judge on the private channel of the assignment |  | `RealtimeDeliveryTest` |
| TC-NTF-129 | Addresses a system alert on the global JPG channel without an edition |  | `RealtimeDeliveryTest` |
| TC-NTF-130 | Logs one sent row per broadcast target |  | `RealtimeDeliveryTest` |
| TC-NTF-131 | Splits a large audience into calls of at most one hundred channels |  | `RealtimeDeliveryTest` |
| TC-NTF-132 | Skips the broadcast and logs why when realtime notifications are switched off |  | `RealtimeDeliveryTest` |
| TC-NTF-133 | Logs a failed attempt with a scrubbed error, rethrows, and logs the successful retry |  | `RealtimeDeliveryTest` |
| TC-NTF-134 | Keeps the stored database notification when the realtime attempt fails |  | `RealtimeDeliveryTest` |
| TC-NTF-135 | Asks the open bells of the recipients to refresh once the database rows are stored |  | `RealtimeDeliveryTest` |
| TC-NTF-136 | Queues the bell refresh with its own retries so that a Reverb outage cannot fail the database delivery |  | `RealtimeDeliveryTest` |
| TC-NTF-137 | Does not refresh bells when realtime notifications are switched off |  | `RealtimeDeliveryTest` |
| TC-NTF-138 | Addresses every event to the groups and users of the docs recipient matrix and nobody else | Yes | `RecipientMatrixTest` |
| TC-NTF-139 | Keeps a volunteer who is not assigned to the event out of every notification | Yes | `RecipientMatrixTest` |
| TC-NTF-140 | Gives a judge only notices about the work of that judge | Yes | `RecipientMatrixTest` |
| TC-NTF-141 | Sends no notification for an edition that no longer exists |  | `RecipientMatrixTest` |
| TC-NTF-142 | Leaves a deactivated volunteer out of the assigned and of the owner notices |  | `RecipientMatrixTest` |
| TC-NTF-143 | Treats an owner who is not a volunteer as no owner |  | `RecipientMatrixTest` |
| TC-NTF-144 | Ignores a domain event it does not know |  | `RecipientMatrixTest` |
| TC-NTF-145 | Marks the notifications of a rehearsal edition as rehearsal |  | `RehearsalEditionTest` |
| TC-NTF-146 | Marks the notifications of a real edition as real |  | `RehearsalEditionTest` |
| TC-NTF-147 | Delivers a rehearsal notification in app on the database and the private channels |  | `RehearsalEditionTest` |
| TC-NTF-148 | Logs no external channel attempt for a rehearsal edition |  | `RehearsalEditionTest` |
| TC-NTF-149 | Is empty when it names nobody |  | `AudienceAndTextTest` |
| TC-NTF-150 | Maps the staff groups to their role and nothing else |  | `AudienceAndTextTest` |
| TC-NTF-151 | Names the scope of a result |  | `AudienceAndTextTest` |
| TC-NTF-152 | Cuts an excerpt at a limit and marks the cut |  | `AudienceAndTextTest` |
| TC-NTF-153 | Counts with the right noun |  | `AudienceAndTextTest` |
| TC-NTF-154 | Builds the role channels of docs/12 for the staff groups |  | `ChannelNameTest` |
| TC-NTF-155 | Has no role channel for an edition that is not known or for a group that is not staff |  | `ChannelNameTest` |
| TC-NTF-156 | Reads a positive whole number and rejects everything else | Yes | `ChannelNameTest` |
| TC-NTF-157 | Lets every channel through for a real edition | Yes | `ChannelPolicyTest` |
| TC-NTF-158 | Lets the in-app channels through for a rehearsal edition | Yes | `ChannelPolicyTest` |
| TC-NTF-159 | Never lets an external channel through for a rehearsal edition | Yes | `ChannelPolicyTest` |
| TC-NTF-160 | Classifies exactly the documented MVP channels as in-app |  | `ChannelPolicyTest` |
| TC-NTF-161 | Starts with the short class name of the exception |  | `ErrorSummaryTest` |
| TC-NTF-162 | Replaces every link so that keys and signatures in a query string never reach the log |  | `ErrorSummaryTest` |
| TC-NTF-163 | Keeps the statement and the bound values of a database error out of the summary |  | `ErrorSummaryTest` |
| TC-NTF-164 | Collapses line breaks and runs of spaces |  | `ErrorSummaryTest` |
| TC-NTF-165 | Cuts the text to five hundred characters |  | `ErrorSummaryTest` |
| TC-NTF-166 | Exposes exactly the payload fields of docs/13 with an ISO 8601 time and offset |  | `NotificationMessageTest` |
| TC-NTF-167 | Keeps the edition id out of the payload |  | `NotificationMessageTest` |
| TC-NTF-168 | Has a unique dotted value, a label, a status and a tone for every type |  | `NotificationTypeTest` |
| TC-NTF-169 | Uses the documented type for an approved result |  | `NotificationTypeTest` |
| TC-NTF-170 | Labels an approved and a locked result as verified like the glossary says |  | `NotificationTypeTest` |
| TC-NTF-171 | Covers the seventeen notices of the feature map |  | `NotificationTypeTest` |

## Audit

Tests for the audit log: every action has an entry in the catalogue, rows are written with the change they describe, and only COA and JPG may read the log and filter it.

Table: Test cases in the Audit area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-AUD-001 | Opens the audit log for the role that owns the panel | Yes | `AuditLogAccessTest` |
| TC-AUD-002 | Refuses the audit log to a role that may not read it | Yes | `AuditLogAccessTest` |
| TC-AUD-003 | Refuses the audit log to a guest | Yes | `AuditLogAccessTest` |
| TC-AUD-004 | Serves the audit log page to the role that owns the panel | Yes | `AuditLogAccessTest` |
| TC-AUD-005 | Keeps every other role out of the audit log page of a panel | Yes | `AuditLogAccessTest` |
| TC-AUD-006 | Keeps a deactivated COA member out of the audit log page |  | `AuditLogAccessTest` |
| TC-AUD-007 | Sends a guest to the login of the panel instead of the audit log | Yes | `AuditLogAccessTest` |
| TC-AUD-008 | Registers the audit log resource in the COA and JPG panels only |  | `AuditLogAccessTest` |
| TC-AUD-009 | Registers the policy for the audit log entry |  | `AuditLogEntryPolicyTest` |
| TC-AUD-010 | Lets only COA members and JPG administrators read the audit log | Yes | `AuditLogEntryPolicyTest` |
| TC-AUD-011 | Denies a guest every read of the audit log |  | `AuditLogEntryPolicyTest` |
| TC-AUD-012 | Denies every role every write ability, including COA and JPG | Yes | `AuditLogEntryPolicyTest` |
| TC-AUD-013 | Denies a guest every write ability | Yes | `AuditLogEntryPolicyTest` |
| TC-AUD-014 | Reads the stored columns back as typed values |  | `AuditLogEntryTest` |
| TC-AUD-015 | Refuses to change a stored entry and leaves the row as it was |  | `AuditLogEntryTest` |
| TC-AUD-016 | Refuses to update a stored entry through the model helpers |  | `AuditLogEntryTest` |
| TC-AUD-017 | Refuses to delete a stored entry and keeps the row |  | `AuditLogEntryTest` |
| TC-AUD-018 | Narrows the list to one action | Yes | `AuditLogFiltersTest` |
| TC-AUD-019 | Narrows the list to one actor kind | Yes | `AuditLogFiltersTest` |
| TC-AUD-020 | Narrows the list to one subject type | Yes | `AuditLogFiltersTest` |
| TC-AUD-021 | Narrows the list to one edition | Yes | `AuditLogFiltersTest` |
| TC-AUD-022 | Narrows the list to entries that belong to no edition | Yes | `AuditLogFiltersTest` |
| TC-AUD-023 | Offers only the editions that appear in the audit log, plus no edition | Yes | `AuditLogFiltersTest` |
| TC-AUD-024 | Offers every audit action in the action filter, grouped by its prefix | Yes | `AuditLogFiltersTest` |
| TC-AUD-025 | Narrows the list to one subject id | Yes | `AuditLogFiltersTest` |
| TC-AUD-026 | Ignores a subject id that is not a positive whole number | Yes | `AuditLogFiltersTest` |
| TC-AUD-027 | Narrows the list to the days chosen in Asia/Manila | Yes | `AuditLogFiltersTest` |
| TC-AUD-028 | Accepts a date range with only one end | Yes | `AuditLogFiltersTest` |
| TC-AUD-029 | Ignores a date that is not a real calendar day | Yes | `AuditLogFiltersTest` |
| TC-AUD-030 | Combines the filters so that an entry must match all of them | Yes | `AuditLogFiltersTest` |
| TC-AUD-031 | Shows every entry again after the filters are reset | Yes | `AuditLogFiltersTest` |
| TC-AUD-032 | Puts the audit log in the System navigation group of both panels |  | `AuditLogPresentationTest` |
| TC-AUD-033 | Gives every audit action a readable label, a colour and an icon |  | `AuditLogPresentationTest` |
| TC-AUD-034 | Spells COA in capitals in an action label |  | `AuditLogPresentationTest` |
| TC-AUD-035 | Colours a decision by what it means |  | `AuditLogPresentationTest` |
| TC-AUD-036 | Labels each actor kind |  | `AuditLogPresentationTest` |
| TC-AUD-037 | Shows the action label under the raw action code and the actor kind badge in the list | Yes | `AuditLogPresentationTest` |
| TC-AUD-038 | Groups the filters under When and what, and Who and where | Yes | `AuditLogPresentationTest` |
| TC-AUD-039 | Says what an empty audit log holds | Yes | `AuditLogPresentationTest` |
| TC-AUD-040 | Opens an entry in titled sections with the action label and code | Yes | `AuditLogPresentationTest` |
| TC-AUD-041 | Lists the audit log newest first | Yes | `AuditLogViewerTest` |
| TC-AUD-042 | Puts the entry written last first when two entries share a second | Yes | `AuditLogViewerTest` |
| TC-AUD-043 | Shows the time of an entry in Asia/Manila | Yes | `AuditLogViewerTest` |
| TC-AUD-044 | Shows actor, action, subject, edition and address without resolving any name | Yes | `AuditLogViewerTest` |
| TC-AUD-045 | Shortens a long reason in the list | Yes | `AuditLogViewerTest` |
| TC-AUD-046 | Encodes markup in the reason of an entry in the list | Yes | `AuditLogViewerTest` |
| TC-AUD-047 | Opens an entry to show before and after as readable pairs | Yes | `AuditLogViewerTest` |
| TC-AUD-048 | Says so when an entry recorded no before or after values | Yes | `AuditLogViewerTest` |
| TC-AUD-049 | Shows the redacted marker instead of a secret in an opened entry | Yes | `AuditLogViewerTest` |
| TC-AUD-050 | Encodes markup in the user agent, reason and values of an opened entry | Yes | `AuditLogViewerTest` |
| TC-AUD-051 | Shows 25 entries per page by default | Yes | `AuditLogViewerTest` |
| TC-AUD-052 | Lets the reader choose a page size of 50 or 100 | Yes | `AuditLogViewerTest` |
| TC-AUD-053 | Caps a forged page size at 100 entries | Yes | `AuditLogViewerTest` |
| TC-AUD-054 | Falls back to 25 entries for a page size that is not a positive number | Yes | `AuditLogViewerTest` |
| TC-AUD-055 | Offers no way to create, change or delete an entry | Yes | `AuditLogViewerTest` |
| TC-AUD-056 | Shows the eight latest entries newest first |  | `RecentActivityWidgetTest` |
| TC-AUD-057 | Shows the action label, subject type, actor kind and time in Asia/Manila |  | `RecentActivityWidgetTest` |
| TC-AUD-058 | Says no subject for an entry without one |  | `RecentActivityWidgetTest` |
| TC-AUD-059 | Never shows an address, user agent, reason or recorded values |  | `RecentActivityWidgetTest` |
| TC-AUD-060 | Says so when nothing is recorded |  | `RecentActivityWidgetTest` |
| TC-AUD-061 | Links to the audit log |  | `RecentActivityWidgetTest` |
| TC-AUD-062 | Loads once without polling |  | `RecentActivityWidgetTest` |
| TC-AUD-063 | Shows the widget to the JPG administrator only | Yes | `RecentActivityWidgetTest` |
| TC-AUD-064 | Refuses the widget to every other role | Yes | `RecentActivityWidgetTest` |
| TC-AUD-065 | Is registered in the JPG panel only | Yes | `RecentActivityWidgetTest` |
| TC-AUD-066 | Resolves the audit recorder contract to the record audit action |  | `RecordAuditActionTest` |
| TC-AUD-067 | Stores every field of the entry together with the request address and user agent |  | `RecordAuditActionTest` |
| TC-AUD-068 | Never stores the name of the actor |  | `RecordAuditActionTest` |
| TC-AUD-069 | Records a system action without an actor id and leaves the optional fields empty |  | `RecordAuditActionTest` |
| TC-AUD-070 | Stores no address or user agent when the work does not come from a request |  | `RecordAuditActionTest` |
| TC-AUD-071 | Cuts a user agent longer than the column to 512 characters |  | `RecordAuditActionTest` |
| TC-AUD-072 | Stamps the entry with the time of the injected clock in UTC |  | `RecordAuditActionTest` |
| TC-AUD-073 | Replaces the value of secret keys with a marker and keeps the other values |  | `RecordAuditActionTest` |
| TC-AUD-074 | Redacts secret keys at every depth, including inside lists |  | `RecordAuditActionTest` |
| TC-AUD-075 | Keeps every secret out of the stored row |  | `RecordAuditActionTest` |
| TC-AUD-076 | Writes the audit row inside the transaction of the change it describes |  | `RecordAuditActionTest` |
| TC-AUD-077 | Removes the audit row when the transaction of the change rolls back |  | `RecordAuditActionTest` |
| TC-AUD-078 | Defines the audit action named in the specification catalogue | Yes | `AuditCatalogueTest` |
| TC-AUD-079 | Defines the audit subjects the specification names | Yes | `AuditCatalogueTest` |
| TC-AUD-080 | Names every audit action as a unique group and verb in snake case |  | `AuditCatalogueTest` |
| TC-AUD-081 | Names every audit subject in snake case without duplicates |  | `AuditCatalogueTest` |

## Settings

Tests for the system settings: which role may change which group of settings, that a list of changes is applied all at once or not at all, and that the privacy notice the apps show is served correctly.

Table: Test cases in the Settings area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-SET-001 | Applies every change at once, counts only the ones that changed and audits each of them |  | `ApplySettingChangesActionTest` |
| TC-SET-002 | Applies nothing and returns zero for an empty list |  | `ApplySettingChangesActionTest` |
| TC-SET-003 | Rolls back every change when a later one is invalid |  | `ApplySettingChangesActionTest` |
| TC-SET-004 | Refuses the whole list before any write when one key is outside the actor group |  | `ApplySettingChangesActionTest` |
| TC-SET-005 | Creates a global value, audits the change from the default and shows it to the reader at once |  | `UpdateSettingActionTest` |
| TC-SET-006 | Updates a stored value and audits the previous one |  | `UpdateSettingActionTest` |
| TC-SET-007 | Does nothing and writes no audit row when the value is already stored |  | `UpdateSettingActionTest` |
| TC-SET-008 | Stores an edition value without touching the global value |  | `UpdateSettingActionTest` |
| TC-SET-009 | Rejects a value of the wrong type or range without writing anything | Yes | `UpdateSettingActionTest` |
| TC-SET-010 | Names the setting in the problem document of an invalid value | Yes | `UpdateSettingActionTest` |
| TC-SET-011 | Accepts the limits of each type and keeps the stored type | Yes | `UpdateSettingActionTest` |
| TC-SET-012 | Rejects an edition id that is not a positive number | Yes | `UpdateSettingActionTest` |
| TC-SET-013 | Lets an actor change the groups it may edit | Yes | `UpdateSettingActionTest` |
| TC-SET-014 | Refuses an actor outside the group, audits the denial and writes nothing | Yes | `UpdateSettingActionTest` |
| TC-SET-015 | Keeps the stored value when a refused actor tries to overwrite it |  | `UpdateSettingActionTest` |
| TC-SET-016 | Reports a refusal as a forbidden problem |  | `UpdateSettingActionTest` |
| TC-SET-017 | Rolls the value back and drops what the reader saw meanwhile when the audit row cannot be written |  | `UpdateSettingActionTest` |
| TC-SET-018 | Returns an empty notice until one is written |  | `ShowPrivacyNoticeControllerTest` |
| TC-SET-019 | Returns the stored notice and nothing else |  | `ShowPrivacyNoticeControllerTest` |
| TC-SET-020 | Is served at a stable named route |  | `ShowPrivacyNoticeControllerTest` |
| TC-SET-021 | Answers guests and ignores a bearer token that means nothing |  | `ShowPrivacyNoticeControllerTest` |
| TC-SET-022 | Returns markup as plain json text that no browser will run |  | `ShowPrivacyNoticeControllerTest` |
| TC-SET-023 | Limits reads and answers with a rate-limited problem document |  | `ShowPrivacyNoticeControllerTest` |
| TC-SET-024 | Opens for the jpg administrator with both setting groups |  | `SystemSettingsPageTest` |
| TC-SET-025 | Answers every other role with 403 at the panel door | Yes | `SystemSettingsPageTest` |
| TC-SET-026 | Sends a guest to the panel login |  | `SystemSettingsPageTest` |
| TC-SET-027 | Grants the page policy to the jpg administrator only | Yes | `SystemSettingsPageTest` |
| TC-SET-028 | Refuses the page policy to a guest |  | `SystemSettingsPageTest` |
| TC-SET-029 | Refuses to mount for a role outside the page policy | Yes | `SystemSettingsPageTest` |
| TC-SET-030 | Opens with the documented defaults |  | `SystemSettingsPageTest` |
| TC-SET-031 | Shows the default of each number as its placeholder | Yes | `SystemSettingsPageTest` |
| TC-SET-032 | Shows a stored value in place of the default |  | `SystemSettingsPageTest` |
| TC-SET-033 | Saves only the changed values, audits each one and shows them to the reader |  | `SystemSettingsPageTest` |
| TC-SET-034 | Turns a flag off again and clears the banner text |  | `SystemSettingsPageTest` |
| TC-SET-035 | Says so and writes nothing when nothing changed |  | `SystemSettingsPageTest` |
| TC-SET-036 | Rejects a malformed or out-of-range number and saves nothing | Yes | `SystemSettingsPageTest` |
| TC-SET-037 | Ignores a value forged for a setting the page does not offer |  | `SystemSettingsPageTest` |
| TC-SET-038 | Refuses a forged save once the signed-in user has lost access |  | `SystemSettingsPageTest` |
| TC-SET-039 | Shows an error and audits the refusal when the action denies a save the page allowed |  | `SystemSettingsPageTest` |
| TC-SET-040 | Places both settings pages in the system group with their own sort |  | `SettingsPanelPolishTest` |
| TC-SET-041 | Shows the thresholds with a minutes suffix and the flags in their own section |  | `SettingsPanelPolishTest` |
| TC-SET-042 | Keeps the privacy notice editable by the ssg officer in its own section |  | `SettingsPanelPolishTest` |
| TC-SET-043 | Opens for the ssg officer |  | `PrivacyNoticePageTest` |
| TC-SET-044 | Answers every other role with 403 at the panel door | Yes | `PrivacyNoticePageTest` |
| TC-SET-045 | Sends a guest to the panel login |  | `PrivacyNoticePageTest` |
| TC-SET-046 | Grants the page policy to the ssg officer and the jpg administrator | Yes | `PrivacyNoticePageTest` |
| TC-SET-047 | Refuses to mount for a role outside the page policy | Yes | `PrivacyNoticePageTest` |
| TC-SET-048 | Opens with an empty notice until one is written |  | `PrivacyNoticePageTest` |
| TC-SET-049 | Shows the stored notice |  | `PrivacyNoticePageTest` |
| TC-SET-050 | Saves the notice, audits it and serves it through the public endpoint |  | `PrivacyNoticePageTest` |
| TC-SET-051 | Clears the notice when the text is emptied |  | `PrivacyNoticePageTest` |
| TC-SET-052 | Rejects a notice above the maximum length and keeps the stored one |  | `PrivacyNoticePageTest` |
| TC-SET-053 | Says so and writes nothing when the notice did not change |  | `PrivacyNoticePageTest` |
| TC-SET-054 | Ignores a value forged for a setting the page does not offer |  | `PrivacyNoticePageTest` |
| TC-SET-055 | Refuses a forged save once the signed-in user has lost access |  | `PrivacyNoticePageTest` |
| TC-SET-056 | Keeps markup in the notice as text and never renders it as html |  | `PrivacyNoticePageTest` |
| TC-SET-057 | Returns the documented default when nothing is stored | Yes | `DatabaseSettingsReaderTest` |
| TC-SET-058 | Returns the stored global value instead of the default |  | `DatabaseSettingsReaderTest` |
| TC-SET-059 | Keeps a stored false and an empty string instead of falling back to the default |  | `DatabaseSettingsReaderTest` |
| TC-SET-060 | Prefers the edition value over the global value and leaves other editions on the global value |  | `DatabaseSettingsReaderTest` |
| TC-SET-061 | Ignores edition values when no edition is asked for |  | `DatabaseSettingsReaderTest` |
| TC-SET-062 | Falls back to the default when the stored value has the wrong type |  | `DatabaseSettingsReaderTest` |
| TC-SET-063 | Refuses to read a key through the wrong type accessor | Yes | `DatabaseSettingsReaderTest` |
| TC-SET-064 | Serves the first read for the rest of the request until it is flushed |  | `DatabaseSettingsReaderTest` |
| TC-SET-065 | Shares one reader between the contract and the concrete class within a request |  | `DatabaseSettingsReaderTest` |
| TC-SET-066 | Refuses a second global row for the same key |  | `SettingTest` |
| TC-SET-067 | Refuses a second row for the same key and edition |  | `SettingTest` |
| TC-SET-068 | Allows one global row and one row per edition for the same key |  | `SettingTest` |
| TC-SET-069 | Derives the edition scope from the edition id |  | `SettingTest` |
| TC-SET-070 | Refuses a value for an edition that does not exist |  | `SettingTest` |
| TC-SET-071 | Keeps the type of a stored scalar value | Yes | `SettingTest` |
| TC-SET-072 | Lists every setting key in exactly one group |  | `SettingGroupTest` |
| TC-SET-073 | Places each key in the documented group | Yes | `SettingGroupTest` |
| TC-SET-074 | Names the roles that may edit each group | Yes | `SettingGroupTest` |
| TC-SET-075 | Gives every group a label and a description for the settings pages | Yes | `SettingGroupTest` |
| TC-SET-076 | Grants each actor exactly the groups it may edit | Yes | `SettingPolicyTest` |
| TC-SET-077 | Reads the role from an object that can describe itself as an actor |  | `SettingPolicyTest` |
| TC-SET-078 | Refuses a judge handle even when it claims an editing role |  | `SettingPolicyTest` |

## Health

Tests for the JPG health page and alerts: each card reports the right state at its thresholds, the scheduler heartbeat, backups and their refusal when unsafe, and retrying a failed job with an audit row.

Table: Test cases in the Health area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-HLT-001 | Queues a full backup, audits it and marks it pending |  | `BackupActionsTest` |
| TC-HLT-002 | Queues a database only backup when asked |  | `BackupActionsTest` |
| TC-HLT-003 | Refuses a second backup while one is queued and keeps only the first audit row |  | `BackupActionsTest` |
| TC-HLT-004 | Refuses everyone but the jpg administrator and audits the attempt | Yes | `BackupActionsTest` |
| TC-HLT-005 | Queues nothing and claims nothing when the audit row cannot be written |  | `BackupActionsTest` |
| TC-HLT-006 | Runs the backup command for the queued scope, isolated, and frees the marker | Yes | `BackupActionsTest` |
| TC-HLT-007 | Asks for the isolation lock with an exit code that the backup command never returns itself |  | `BackupActionsTest` |
| TC-HLT-008 | Skips the run without failing when another backup holds the isolation lock and records the skip |  | `BackupActionsTest` |
| TC-HLT-009 | Skips the run against the real backup command while another run holds its lock |  | `BackupActionsTest` |
| TC-HLT-010 | Fails the job and frees the marker when the backup command reports an error |  | `BackupActionsTest` |
| TC-HLT-011 | Frees the marker when the backup command crashes |  | `BackupActionsTest` |
| TC-HLT-012 | Refuses to run the backup command in production without an archive password and frees the marker |  | `BackupActionsTest` |
| TC-HLT-013 | Runs the backup command when the archive has a password or the environment is not production | Yes | `BackupActionsTest` |
| TC-HLT-014 | Refuses to queue a backup in production without an archive password and audits nothing | Yes | `BackupActionsTest` |
| TC-HLT-015 | Queues a backup in production once the archive has a password |  | `BackupActionsTest` |
| TC-HLT-016 | Queues a backup outside production without an archive password |  | `BackupActionsTest` |
| TC-HLT-017 | Still audits a denied attempt before it looks at the archive password |  | `BackupActionsTest` |
| TC-HLT-018 | Queues no scheduled backup in production without an archive password |  | `BackupActionsTest` |
| TC-HLT-019 | Gives the job one try and a ten minute limit |  | `BackupActionsTest` |
| TC-HLT-020 | Queues nothing on the schedule while the frequent backup flag is off |  | `BackupActionsTest` |
| TC-HLT-021 | Queues a database backup on the schedule while the frequent flag is on |  | `BackupActionsTest` |
| TC-HLT-022 | Skips the scheduled backup while another one is still queued |  | `BackupActionsTest` |
| TC-HLT-023 | Refuses everyone but the system to run the scheduled backup | Yes | `BackupActionsTest` |
| TC-HLT-024 | Queues the scheduled backup from the console command |  | `BackupActionsTest` |
| TC-HLT-025 | Says nothing was queued from the console command while the flag is off |  | `BackupActionsTest` |
| TC-HLT-026 | Records the current time as the scheduler tick |  | `HeartbeatAndAlertsTest` |
| TC-HLT-027 | Overwrites the previous tick |  | `HeartbeatAndAlertsTest` |
| TC-HLT-028 | Records the tick from the heartbeat command |  | `HeartbeatAndAlertsTest` |
| TC-HLT-029 | Raises nothing while every measure is healthy |  | `HeartbeatAndAlertsTest` |
| TC-HLT-030 | Raises a release lag alert when the lag is over the threshold |  | `HeartbeatAndAlertsTest` |
| TC-HLT-031 | Raises a failed jobs alert when the failures reach the threshold |  | `HeartbeatAndAlertsTest` |
| TC-HLT-032 | Raises a scheduler alert when the last tick is older than the stale limit |  | `HeartbeatAndAlertsTest` |
| TC-HLT-033 | Raises one alert per kind when all three measures are over their limits |  | `HeartbeatAndAlertsTest` |
| TC-HLT-034 | Stays quiet for a warning that is below the alert limit |  | `HeartbeatAndAlertsTest` |
| TC-HLT-035 | Stays quiet when no real edition is active |  | `HeartbeatAndAlertsTest` |
| TC-HLT-036 | Raises a backup alert when the newest backup is older than three nightly rhythms |  | `HeartbeatAndAlertsTest` |
| TC-HLT-037 | Raises a backup alert when no backup exists at all |  | `HeartbeatAndAlertsTest` |
| TC-HLT-038 | Raises a backup alert when the backup disk cannot be reached |  | `HeartbeatAndAlertsTest` |
| TC-HLT-039 | Raises the backup alert when the archive would be written without a password in production |  | `HeartbeatAndAlertsTest` |
| TC-HLT-040 | Stays quiet for a backup that is late but not yet critical | Yes | `HeartbeatAndAlertsTest` |
| TC-HLT-041 | Raises a disk alert when the fullest path reaches the critical limit |  | `HeartbeatAndAlertsTest` |
| TC-HLT-042 | Raises a disk alert when the disk space cannot be read |  | `HeartbeatAndAlertsTest` |
| TC-HLT-043 | Stays quiet for a disk that is only at the warning limit |  | `HeartbeatAndAlertsTest` |
| TC-HLT-044 | Does not repeat a backup or disk alert inside the cooldown and repeats it once the cooldown has passed |  | `HeartbeatAndAlertsTest` |
| TC-HLT-045 | Stops alerting once the backup and the disk have recovered |  | `HeartbeatAndAlertsTest` |
| TC-HLT-046 | Alerts for a late backup even while no real edition is active |  | `HeartbeatAndAlertsTest` |
| TC-HLT-047 | Repeats the same alert at most once every thirty minutes |  | `HeartbeatAndAlertsTest` |
| TC-HLT-048 | Throttles each kind on its own key |  | `HeartbeatAndAlertsTest` |
| TC-HLT-049 | Refuses everyone but the system to run the checks and audits the attempt | Yes | `HeartbeatAndAlertsTest` |
| TC-HLT-050 | Raises the alerts from the console command |  | `HeartbeatAndAlertsTest` |
| TC-HLT-051 | Probes Reverb, stores the reading and returns it |  | `RefreshReverbCheckActionTest` |
| TC-HLT-052 | Reports an unreachable Reverb and stores that reading |  | `RefreshReverbCheckActionTest` |
| TC-HLT-053 | Reuses a reading younger than thirty seconds and probes again after that |  | `RefreshReverbCheckActionTest` |
| TC-HLT-054 | Refuses everyone but the jpg administrator and audits the attempt | Yes | `RefreshReverbCheckActionTest` |
| TC-HLT-055 | Puts a failed job back on the queue, removes it from the failed list and audits it |  | `RetryFailedJobActionTest` |
| TC-HLT-056 | Keeps the payload data of the job out of the audit row |  | `RetryFailedJobActionTest` |
| TC-HLT-057 | Refuses everyone but the jpg administrator, audits the attempt and touches nothing | Yes | `RetryFailedJobActionTest` |
| TC-HLT-058 | Reports a forbidden problem for a refused retry |  | `RetryFailedJobActionTest` |
| TC-HLT-059 | Refuses a job that is not in the failed list and writes no retry audit row |  | `RetryFailedJobActionTest` |
| TC-HLT-060 | Refuses a second retry of the same job |  | `RetryFailedJobActionTest` |
| TC-HLT-061 | Rolls the retry back when the audit row cannot be written |  | `RetryFailedJobActionTest` |
| TC-HLT-062 | Stops when the command leaves the job in the failed list |  | `RetryFailedJobActionTest` |
| TC-HLT-063 | Answers ok with exactly one key when the database and the cache work |  | `ShowHealthControllerTest` |
| TC-HLT-064 | Is served at a stable named route |  | `ShowHealthControllerTest` |
| TC-HLT-065 | Is never cached |  | `ShowHealthControllerTest` |
| TC-HLT-066 | Answers guests and ignores a bearer token that means nothing |  | `ShowHealthControllerTest` |
| TC-HLT-067 | Answers degraded with 503 when the database does not answer |  | `ShowHealthControllerTest` |
| TC-HLT-068 | Answers degraded with 503 when the cache returns nothing it was given |  | `ShowHealthControllerTest` |
| TC-HLT-069 | Answers degraded with 503 when the cache raises an error |  | `ShowHealthControllerTest` |
| TC-HLT-070 | Never leaks versions, hosts, counts, errors or settings in either answer |  | `ShowHealthControllerTest` |
| TC-HLT-071 | Logs the failing part without the error message |  | `ShowHealthControllerTest` |
| TC-HLT-072 | Does not touch the cache when the database is already down |  | `ShowHealthControllerTest` |
| TC-HLT-073 | Probes the cache with a key of its own for every request and removes it again |  | `ShowHealthControllerTest` |
| TC-HLT-074 | Is not confused by another request probing the cache at the same moment |  | `ShowHealthControllerTest` |
| TC-HLT-075 | Only answers GET |  | `ShowHealthControllerTest` |
| TC-HLT-076 | Limits reads and answers with a rate-limited problem document |  | `ShowHealthControllerTest` |
| TC-HLT-077 | Reports the same answer the action gives |  | `ShowHealthControllerTest` |
| TC-HLT-078 | Registers the page in the JPG panel only |  | `BackupPageTest` |
| TC-HLT-079 | Serves the page to the JPG administrator only | Yes | `BackupPageTest` |
| TC-HLT-080 | Sends a guest to the login page |  | `BackupPageTest` |
| TC-HLT-081 | Refuses the Livewire page to every role but the JPG administrator | Yes | `BackupPageTest` |
| TC-HLT-082 | Shows the backup disk with its newest backup and the count kept |  | `BackupPageTest` |
| TC-HLT-083 | Shows a disk without any backup as reachable with none |  | `BackupPageTest` |
| TC-HLT-084 | Describes the nightly schedule while the frequent flag is off |  | `BackupPageTest` |
| TC-HLT-085 | Describes the frequent schedule while the flag is on |  | `BackupPageTest` |
| TC-HLT-086 | Queues a full backup from the run backup action and audits it |  | `BackupPageTest` |
| TC-HLT-087 | Queues a database only backup from its own action |  | `BackupPageTest` |
| TC-HLT-088 | Tells the administrator when a backup is already queued |  | `BackupPageTest` |
| TC-HLT-089 | Links to the system settings page where the frequent flag lives |  | `BackupPageTest` |
| TC-HLT-090 | Stops a forged backup once the user is no longer a JPG administrator |  | `BackupPageTest` |
| TC-HLT-091 | Refreshes itself every thirty seconds |  | `BackupPageTest` |
| TC-HLT-092 | Tells the administrator that production needs an archive password before it queues a backup |  | `BackupPageTest` |
| TC-HLT-093 | Registers the page in the JPG panel only |  | `FailedJobsPageTest` |
| TC-HLT-094 | Serves the page to the JPG administrator only | Yes | `FailedJobsPageTest` |
| TC-HLT-095 | Sends a guest to the login page |  | `FailedJobsPageTest` |
| TC-HLT-096 | Refuses the Livewire page to every role but the JPG administrator | Yes | `FailedJobsPageTest` |
| TC-HLT-097 | Says so when no job has failed |  | `FailedJobsPageTest` |
| TC-HLT-098 | Lists each failed job with its name, queue, time and first error line |  | `FailedJobsPageTest` |
| TC-HLT-099 | Never renders the payload data of a job |  | `FailedJobsPageTest` |
| TC-HLT-100 | Encodes the names and errors it prints |  | `FailedJobsPageTest` |
| TC-HLT-101 | Pages through the failures, 25 to a page, newest first |  | `FailedJobsPageTest` |
| TC-HLT-102 | Puts a failed job back on the queue from the retry action and audits it |  | `FailedJobsPageTest` |
| TC-HLT-103 | Does nothing for a forged retry of a job that is not in the list |  | `FailedJobsPageTest` |
| TC-HLT-104 | Stops a forged retry once the user is no longer a JPG administrator |  | `FailedJobsPageTest` |
| TC-HLT-105 | Refreshes itself every thirty seconds |  | `FailedJobsPageTest` |
| TC-HLT-106 | Registers the page in the JPG panel only |  | `HealthPageTest` |
| TC-HLT-107 | Serves the page to the JPG administrator only | Yes | `HealthPageTest` |
| TC-HLT-108 | Sends a guest to the login page |  | `HealthPageTest` |
| TC-HLT-109 | Refuses the Livewire page to every role but the JPG administrator | Yes | `HealthPageTest` |
| TC-HLT-110 | Grants the page policy to the JPG administrator only | Yes | `HealthPageTest` |
| TC-HLT-111 | Refuses the page policy to a guest |  | `HealthPageTest` |
| TC-HLT-112 | Shows the nine health cards with their values |  | `HealthPageTest` |
| TC-HLT-113 | Shows a critical badge and the failure count when a job has failed |  | `HealthPageTest` |
| TC-HLT-114 | Refreshes itself every thirty seconds without probing Reverb |  | `HealthPageTest` |
| TC-HLT-115 | Probes Reverb on the refresh action and shows the reading |  | `HealthPageTest` |
| TC-HLT-116 | Says so when the refresh action cannot reach Reverb |  | `HealthPageTest` |
| TC-HLT-117 | Links to the system settings page |  | `HealthPageTest` |
| TC-HLT-118 | Stops a forged refresh once the user is no longer a JPG administrator |  | `HealthPageTest` |
| TC-HLT-119 | Puts every health page in the System group with its own sort |  | `HealthPresentationTest` |
| TC-HLT-120 | Gives every health status a label, a colour and an icon | Yes | `HealthPresentationTest` |
| TC-HLT-121 | Shows the nine cards in a grid that divides evenly |  | `HealthPresentationTest` |
| TC-HLT-122 | Shows the failed job name with its error under it and hides the id by default |  | `HealthPresentationTest` |
| TC-HLT-123 | Shows the backup disk state as a badge and describes the table |  | `HealthPresentationTest` |
| TC-HLT-124 | Shows the queue, failed jobs, last backup and scheduler tiles |  | `HealthSummaryWidgetTest` |
| TC-HLT-125 | Shows the failure count and the latest failure time |  | `HealthSummaryWidgetTest` |
| TC-HLT-126 | Makes a critical reading loud and leaves a healthy one quiet |  | `HealthSummaryWidgetTest` |
| TC-HLT-127 | Leads the JPG dashboard |  | `HealthSummaryWidgetTest` |
| TC-HLT-128 | Shows the queue backlog |  | `HealthSummaryWidgetTest` |
| TC-HLT-129 | Says in plain words that a job has waited too long with nothing running |  | `HealthSummaryWidgetTest` |
| TC-HLT-130 | Gives a long queue wait in days |  | `HealthSummaryWidgetTest` |
| TC-HLT-131 | Shows the newest backup age once a backup exists |  | `HealthSummaryWidgetTest` |
| TC-HLT-132 | Links each tile to its health page |  | `HealthSummaryWidgetTest` |
| TC-HLT-133 | Refreshes itself every thirty seconds |  | `HealthSummaryWidgetTest` |
| TC-HLT-134 | Shows the tiles to the JPG administrator only | Yes | `HealthSummaryWidgetTest` |
| TC-HLT-135 | Refuses the widget to every role but the JPG administrator | Yes | `HealthSummaryWidgetTest` |
| TC-HLT-136 | Refuses the widget to a guest |  | `HealthSummaryWidgetTest` |
| TC-HLT-137 | Is registered in the JPG panel only | Yes | `HealthSummaryWidgetTest` |
| TC-HLT-138 | Stores the time of a completed release for its edition |  | `ReleaseListenersTest` |
| TC-HLT-139 | Keeps only the latest release time |  | `ReleaseListenersTest` |
| TC-HLT-140 | Stores the time of the latest standings recompute for its edition |  | `ReleaseListenersTest` |
| TC-HLT-141 | Records the recompute of every standing view | Yes | `ReleaseListenersTest` |
| TC-HLT-142 | Listens to both events and queues its work |  | `ReleaseListenersTest` |
| TC-HLT-143 | Builds the nine cards in the documented order from the real wiring |  | `HealthFeatureProviderTest` |
| TC-HLT-144 | Registers the policy that guards the health surface |  | `HealthFeatureProviderTest` |
| TC-HLT-145 | Answers the access matrix probes for every role | Yes | `HealthFeatureProviderTest` |
| TC-HLT-146 | Grants the scheduled ability to the system actor only |  | `HealthFeatureProviderTest` |
| TC-HLT-147 | Registers the three console commands |  | `HealthFeatureProviderTest` |
| TC-HLT-148 | Registers the public health route with the read throttle and no authentication |  | `HealthFeatureProviderTest` |
| TC-HLT-149 | Reads the queue table names from the configuration |  | `HealthFeatureProviderTest` |
| TC-HLT-150 | Falls back to the framework table names |  | `HealthFeatureProviderTest` |
| TC-HLT-151 | Points the Reverb check at the loopback address when the server binds to every address |  | `HealthFeatureProviderTest` |
| TC-HLT-152 | Keeps a specific Reverb host and notices another broadcast driver |  | `HealthFeatureProviderTest` |
| TC-HLT-153 | Falls back to the default Reverb port when the configured one is not a number |  | `HealthFeatureProviderTest` |
| TC-HLT-154 | Reads the backup name and disks from the backup configuration |  | `HealthFeatureProviderTest` |
| TC-HLT-155 | Uses the local backup disk when none is configured |  | `HealthFeatureProviderTest` |
| TC-HLT-156 | Measures the application and storage paths of this installation |  | `HealthFeatureProviderTest` |
| TC-HLT-157 | Reports the running versions |  | `HealthFeatureProviderTest` |
| TC-HLT-158 | Resolves the public check action from the container |  | `HealthFeatureProviderTest` |
| TC-HLT-159 | Knows that production without an archive password writes unencrypted archives |  | `HealthFeatureProviderTest` |
| TC-HLT-160 | Treats an empty archive password as no password |  | `HealthFeatureProviderTest` |
| TC-HLT-161 | Accepts production with an archive password |  | `HealthFeatureProviderTest` |
| TC-HLT-162 | Does not insist on an archive password outside production | Yes | `HealthFeatureProviderTest` |
| TC-HLT-163 | Lists the newest backup and the count of a disk |  | `BackupQueriesTest` |
| TC-HLT-164 | Reads the time of an archive that does not follow the naming format from the file itself |  | `BackupQueriesTest` |
| TC-HLT-165 | Finds archives kept in a sub folder of the backup name |  | `BackupQueriesTest` |
| TC-HLT-166 | Reports an empty disk as reachable with no backup |  | `BackupQueriesTest` |
| TC-HLT-167 | Ignores files that are not backup archives |  | `BackupQueriesTest` |
| TC-HLT-168 | Reports a disk that is not configured as unreachable |  | `BackupQueriesTest` |
| TC-HLT-169 | Lists every configured disk in order |  | `BackupQueriesTest` |
| TC-HLT-170 | Judges a nightly backup against a day and a half and three days | Yes | `BackupQueriesTest` |
| TC-HLT-171 | Judges a frequent backup against its fifteen minute rhythm | Yes | `BackupQueriesTest` |
| TC-HLT-172 | Shows how long ago the backup ran and what is kept |  | `BackupQueriesTest` |
| TC-HLT-173 | Sums up an overdue backup in plain words |  | `BackupQueriesTest` |
| TC-HLT-174 | Is critical when no backup exists |  | `BackupQueriesTest` |
| TC-HLT-175 | Is critical when a disk cannot be reached |  | `BackupQueriesTest` |
| TC-HLT-176 | Knows whether an off-server disk is configured |  | `BackupQueriesTest` |
| TC-HLT-177 | Is critical when no backup disk is configured |  | `BackupQueriesTest` |
| TC-HLT-178 | Judges the oldest newest backup across the local and the off-server disk |  | `BackupQueriesTest` |
| TC-HLT-179 | Is critical when the off-server disk has no backup although the local disk has |  | `BackupQueriesTest` |
| TC-HLT-180 | Says when only the local disk receives backups |  | `BackupQueriesTest` |
| TC-HLT-181 | Is critical and says so plainly when production would write archives without a password |  | `BackupQueriesTest` |
| TC-HLT-182 | Is critical for a missing password even when no backup exists yet |  | `BackupQueriesTest` |
| TC-HLT-183 | Does not flag the archive password outside production or once a password is set | Yes | `BackupQueriesTest` |
| TC-HLT-184 | Is empty when no job has failed |  | `FailedJobListTest` |
| TC-HLT-185 | Lists the newest failure first with its name, queue, time and first error line |  | `FailedJobListTest` |
| TC-HLT-186 | Pages through the failures and reports the full total |  | `FailedJobListTest` |
| TC-HLT-187 | Caps a page at one hundred rows and treats a page below one as the first |  | `FailedJobListTest` |
| TC-HLT-188 | Names a job whose payload cannot be read |  | `FailedJobListTest` |
| TC-HLT-189 | Cuts a long first error line and keeps only the first line |  | `FailedJobListTest` |
| TC-HLT-190 | Never carries the payload data into the list |  | `FailedJobListTest` |
| TC-HLT-191 | Is ok when no job has failed |  | `FailedJobsQueryTest` |
| TC-HLT-192 | Is critical at the default threshold of one failed job |  | `FailedJobsQueryTest` |
| TC-HLT-193 | Warns below the threshold and goes critical at it | Yes | `FailedJobsQueryTest` |
| TC-HLT-194 | Treats a threshold of zero as one so a single failure still alerts |  | `FailedJobsQueryTest` |
| TC-HLT-195 | Shows the time of the latest failure |  | `FailedJobsQueryTest` |
| TC-HLT-196 | Is ok and empty when nothing is queued |  | `QueueDepthQueryTest` |
| TC-HLT-197 | Counts waiting, running and delayed jobs apart |  | `QueueDepthQueryTest` |
| TC-HLT-198 | Judges the age of the oldest waiting job | Yes | `QueueDepthQueryTest` |
| TC-HLT-199 | Ignores a running job when it measures the waiting age |  | `QueueDepthQueryTest` |
| TC-HLT-200 | Ignores a delayed job that is not yet available |  | `QueueDepthQueryTest` |
| TC-HLT-201 | Sums up the oldest wait in plain words with nothing running | Yes | `QueueDepthQueryTest` |
| TC-HLT-202 | Uses the warning and critical ages it is given |  | `QueueDepthQueryTest` |
| TC-HLT-203 | Documents the default ages |  | `QueueDepthQueryTest` |
| TC-HLT-204 | Stores each status as its snake case word |  | `HealthStatusTest` |
| TC-HLT-205 | Labels each status for the administrator |  | `HealthStatusTest` |
| TC-HLT-206 | Orders the statuses from calm to alarming |  | `HealthStatusTest` |
| TC-HLT-207 | Picks the worse of two statuses whichever comes first | Yes | `HealthStatusTest` |
| TC-HLT-208 | Names the three alert kinds Notifications listens for |  | `HealthStatusTest` |
| TC-HLT-209 | Answers a degraded service with 503 and a healthy one with 200 |  | `HealthStatusTest` |
| TC-HLT-210 | Labels the backup scopes |  | `HealthStatusTest` |
| TC-HLT-211 | Lets only the jpg administrator see and use the operations pages | Yes | `HealthPolicyTest` |
| TC-HLT-212 | Lets only the system run the scheduled checks and backups | Yes | `HealthPolicyTest` |
| TC-HLT-213 | Names the abilities the access matrix tracks |  | `HealthPolicyTest` |
| TC-HLT-214 | Reads the free space of the configured paths and shows the fullest one |  | `DiskFreeQueryTest` |
| TC-HLT-215 | Judges the usage against the warning and critical thresholds | Yes | `DiskFreeQueryTest` |
| TC-HLT-216 | Uses the documented thresholds by default |  | `DiskFreeQueryTest` |
| TC-HLT-217 | Is critical when a path cannot be read |  | `DiskFreeQueryTest` |
| TC-HLT-218 | Is critical when no path is configured |  | `DiskFreeQueryTest` |
| TC-HLT-219 | Computes the used percentage from whole bytes | Yes | `DiskFreeQueryTest` |
| TC-HLT-220 | Says so when no real edition is active |  | `LastReleaseRunQueryTest` |
| TC-HLT-221 | Says no release has happened yet |  | `LastReleaseRunQueryTest` |
| TC-HLT-222 | Shows the last release and the last standings recompute |  | `LastReleaseRunQueryTest` |
| TC-HLT-223 | Reads only the timestamps of the active edition |  | `LastReleaseRunQueryTest` |
| TC-HLT-224 | Is ok and says so when no real edition is active |  | `ReleaseLagQueryTest` |
| TC-HLT-225 | Is on time when no approved result is waiting |  | `ReleaseLagQueryTest` |
| TC-HLT-226 | Asks the submissions contract about the active edition at the current time |  | `ReleaseLagQueryTest` |
| TC-HLT-227 | Reports the lag in minutes and judges it against the threshold | Yes | `ReleaseLagQueryTest` |
| TC-HLT-228 | Reads the threshold from the settings |  | `ReleaseLagQueryTest` |
| TC-HLT-229 | Treats a due time in the future as no lag |  | `ReleaseLagQueryTest` |
| TC-HLT-230 | Shows when the oldest waiting release was due |  | `ReleaseLagQueryTest` |
| TC-HLT-231 | Warns that Reverb is not the broadcast driver |  | `ReverbConnectionQueryTest` |
| TC-HLT-232 | Warns that the connection has not been checked yet and never probes by itself |  | `ReverbConnectionQueryTest` |
| TC-HLT-233 | Is ok when the last reading reached Reverb |  | `ReverbConnectionQueryTest` |
| TC-HLT-234 | Is critical when the last reading could not reach Reverb |  | `ReverbConnectionQueryTest` |
| TC-HLT-235 | Ignores a stored reading that has the wrong shape |  | `ReverbConnectionQueryTest` |
| TC-HLT-236 | Writes a reading with the one-day retention and reads it back |  | `ReverbConnectionQueryTest` |
| TC-HLT-237 | Warns that no tick has been recorded yet |  | `SchedulerHeartbeatQueryTest` |
| TC-HLT-238 | Is ok while the last tick is recent |  | `SchedulerHeartbeatQueryTest` |
| TC-HLT-239 | Sums up a stale scheduler in plain words |  | `SchedulerHeartbeatQueryTest` |
| TC-HLT-240 | Is ok at exactly the stale limit and critical one second after | Yes | `SchedulerHeartbeatQueryTest` |
| TC-HLT-241 | Reads the stale limit from the settings |  | `SchedulerHeartbeatQueryTest` |
| TC-HLT-242 | Ignores a cached value that is not a timestamp |  | `SchedulerHeartbeatQueryTest` |
| TC-HLT-243 | Shows the PHP version as the value and the rest as detail |  | `VersionsQueryTest` |
| TC-HLT-244 | Formats byte counts in the largest fitting unit | Yes | `ByteSizeTest` |
| TC-HLT-245 | Accepts a float count |  | `ByteSizeTest` |
| TC-HLT-246 | Shows a moment in the display timezone |  | `DisplayTimeTest` |
| TC-HLT-247 | Follows a configured timezone |  | `DisplayTimeTest` |
| TC-HLT-248 | Falls back to Manila when the timezone is missing or blank | Yes | `DisplayTimeTest` |
| TC-HLT-249 | Says how long ago a moment was | Yes | `DisplayTimeTest` |
| TC-HLT-250 | Keeps the release and recompute timestamps of each edition apart |  | `HealthCacheKeysTest` |
| TC-HLT-251 | Throttles each alert kind on its own key |  | `HealthCacheKeysTest` |
| TC-HLT-252 | Gives every service probe a key of its own |  | `HealthCacheKeysTest` |
| TC-HLT-253 | Uses distinct fixed keys for the heartbeat, the Reverb reading, the backup marker and the service probe |  | `HealthCacheKeysTest` |
| TC-HLT-254 | Reports a listening port as reachable |  | `ReverbProbeTest` |
| TC-HLT-255 | Reports a closed port as unreachable without raising a warning |  | `ReverbProbeTest` |
| TC-HLT-256 | Reports a host that does not resolve as unreachable |  | `ReverbProbeTest` |
| TC-HLT-257 | Limits the wait to one second |  | `ReverbProbeTest` |
| TC-HLT-258 | Writes the address of the target as host and port |  | `ReverbProbeTest` |
| TC-HLT-259 | Passes the result of a quiet call through and keeps the caller error handler |  | `ReverbProbeTest` |
| TC-HLT-260 | Restores the error handler when the quiet call throws |  | `ReverbProbeTest` |

## Architecture

Rules about the shape of the code rather than its behaviour. They fail when one feature reaches into another along an edge the feature map does not allow, when an engine uses the clock or the database, when a class breaks a naming or final rule, or when raw SQL uses a MySQL reserved word.

Table: Test cases in the Architecture area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-ARC-001 | (each case) only depends on the features the map allows |  | `FeatureIsolationTest` |
| TC-ARC-002 | Shared code never depends on a feature |  | `FeatureIsolationTest` |
| TC-ARC-003 | No debugging helpers are left in the application |  | `HygieneTest` |
| TC-ARC-004 | Environment values are only read inside config files |  | `HygieneTest` |
| TC-ARC-005 | Application code declares strict types |  | `HygieneTest` |
| TC-ARC-006 | Pure engines use no database, clock or randomness |  | `HygieneTest` |
| TC-ARC-007 | Recognises a MySQL reserved word used as an alias in raw SQL and accepts a safe one |  | `RawSqlTest` |
| TC-ARC-008 | Uses no MySQL reserved word as an alias in raw SQL, which SQLite accepts and MySQL refuses |  | `RawSqlTest` |
| TC-ARC-009 | Keeps every action final, named Action, with one public execute method |  | `StructureTest` |
| TC-ARC-010 | Keeps every pure engine final with one public execute method |  | `StructureTest` |
| TC-ARC-011 | Keeps every api controller final and invokable |  | `StructureTest` |
| TC-ARC-012 | Dispatches every domain event after commit |  | `StructureTest` |
| TC-ARC-013 | Queues every listener |  | `StructureTest` |
| TC-ARC-014 | Keeps every data transfer object final and readonly |  | `StructureTest` |
| TC-ARC-015 | Keeps concrete feature and shared classes final |  | `StructureTest` |
| TC-ARC-016 | Lists every feature provider in bootstrap providers |  | `StructureTest` |
| TC-ARC-017 | Keeps the horizontal layer folders empty |  | `StructureTest` |

## Access matrix

One dataset that runs every role against every protected ability and every authenticated API route and expects exactly the documented answer. A coverage test fails when a new protected action or route is added without a row in the matrix.

Table: Test cases in the Access matrix area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-ACM-001 | Grants or denies each ability exactly as the matrix says | Yes | `AbilityMatrixTest` |
| TC-ACM-002 | Lists every privileged action ability in the access matrix |  | `AccessMatrixCoverageTest` |
| TC-ACM-003 | Lists every authenticated api route in the access matrix |  | `AccessMatrixCoverageTest` |
| TC-ACM-004 | Only allows actors the matrix knows about |  | `AccessMatrixCoverageTest` |
| TC-ACM-005 | Finds a privileged action that is missing from the matrix |  | `AccessMatrixCoverageTest` |
| TC-ACM-006 | Finds an authenticated route that is missing from the matrix |  | `AccessMatrixCoverageTest` |
| TC-ACM-007 | Admits or refuses each role on each authenticated route exactly as the matrix says | Yes | `RouteMatrixTest` |
| TC-ACM-008 | Answers a guest with 401 on every authenticated route | Yes | `RouteMatrixTest` |

## End to end

Tests in tests/Feature that drive a whole flow through the real routes and commands: a result from the volunteer API to the public page, the judged path, a department colour change seen on the public board, and the seeders and demo commands. The folder Shared holds the tests of the shared kernel, such as the schedule, security headers, rate limits and the panel and app shells.

Table: Test cases in the End to end area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-E2E-001 | Approves the result under review first, then opens the oldest submitted result, one step per run |  | `DemoIntramuralsCommandsTest` |
| TC-E2E-002 | Finishes the judged round in progress before it starts a new event |  | `DemoIntramuralsCommandsTest` |
| TC-E2E-003 | Plays the rest of the intramurals to the end through the real Actions |  | `DemoIntramuralsCommandsTest` |
| TC-E2E-004 | Refuses to advance outside local and testing, or without an active demo edition |  | `DemoIntramuralsCommandsTest` |
| TC-E2E-005 | Purges the demo results, closes the edition, clears the demo notice and deactivates the demo accounts |  | `DemoIntramuralsCommandsTest` |
| TC-E2E-006 | Refuses to purge outside local and testing and changes nothing |  | `DemoIntramuralsCommandsTest` |
| TC-E2E-007 | Seeds one active real demo edition with the merged schedule, accounts and judges |  | `DemoIntramuralsSeederTest` |
| TC-E2E-008 | Covers every result state the demo promises through the real transitions |  | `DemoIntramuralsSeederTest` |
| TC-E2E-009 | Writes an audit row for every transition the demo uses |  | `DemoIntramuralsSeederTest` |
| TC-E2E-010 | Stores every backdated moment in UTC, so an approval and its audit row agree |  | `DemoIntramuralsSeederTest` |
| TC-E2E-011 | Releases only final rankings whose release time has passed, through the release command |  | `DemoIntramuralsSeederTest` |
| TC-E2E-012 | Keeps the standings equal to a fresh recompute |  | `DemoIntramuralsSeederTest` |
| TC-E2E-013 | Stores no clear-text password or PIN and lets a staff member, a volunteer and a judge sign in |  | `DemoIntramuralsSeederTest` |
| TC-E2E-014 | Seeds a demo privacy notice when the notice is empty |  | `DemoIntramuralsSeederTest` |
| TC-E2E-015 | Keeps a privacy notice that SSG already wrote |  | `DemoIntramuralsSeederTest` |
| TC-E2E-016 | Refuses a second run and changes nothing |  | `DemoIntramuralsSeederTest` |
| TC-E2E-017 | Refuses to seed outside local and testing and changes nothing |  | `DemoIntramuralsSeederTest` |
| TC-E2E-018 | Refuses to seed beside another real edition |  | `DemoIntramuralsSeederTest` |
| TC-E2E-019 | Keeps a rehearsal edition out of the public snapshot when both exist |  | `DemoIntramuralsSeederTest` |
| TC-E2E-020 | Renders every panel page with the demo data for the role that owns it | Yes | `DemoIntramuralsSeederTest` |
| TC-E2E-021 | Renders the review page of every demo result version and the event pages of the busiest events |  | `DemoIntramuralsSeederTest` |
| TC-E2E-022 | Seeds one rehearsal edition with its scenario, accounts, judges and no results |  | `DemoRehearsalSeederTest` |
| TC-E2E-023 | Stores no clear-text secret from the demo accounts or judges |  | `DemoRehearsalSeederTest` |
| TC-E2E-024 | Leaves the production reference data untouched and refuses to seed a second rehearsal edition |  | `DemoRehearsalSeederTest` |
| TC-E2E-025 | Lets the rehearsal reset clear the results and keep the scenario |  | `DemoRehearsalSeederTest` |
| TC-E2E-026 | Shows a department saved in blue on the SSG chart and the public board at once |  | `DepartmentIdentityRefreshTest` |
| TC-E2E-027 | Refuses a forged department edit from a role that may not manage the directory |  | `DepartmentIdentityRefreshTest` |
| TC-E2E-028 | Takes a result from the volunteer phone to the public page only after COA approval and the release delay |  | `EndToEndTest` |
| TC-E2E-029 | Keeps a result that nobody approved out of the public snapshot however long it waits |  | `EndToEndTest` |
| TC-E2E-030 | Returns a successful response |  | `ExampleTest` |
| TC-E2E-031 | Takes a judged event from PIN login through blind scoring and lock to a COA decision |  | `JudgedPathTest` |
| TC-E2E-032 | Keeps a judge token away from the volunteer and review surfaces and from other judges |  | `JudgedPathTest` |
| TC-E2E-033 | Answers a wrong PIN and an unknown handle with the same 401 and never reveals which one it was |  | `JudgedPathTest` |
| TC-E2E-034 | Stores no clear-text PIN anywhere after the judge is assigned |  | `JudgedPathTest` |
| TC-E2E-035 | Refuses scores outside the scale and writes nothing |  | `JudgedPathTest` |
| TC-E2E-036 | Creates the four staff accounts and the four volunteer accounts with the agreed logins |  | `LocalAccountsSeederTest` |
| TC-E2E-037 | Lets a seeded volunteer sign in to the volunteer api with the username and the password |  | `LocalAccountsSeederTest` |
| TC-E2E-038 | Does not duplicate or reset accounts when it runs a second time |  | `LocalAccountsSeederTest` |
| TC-E2E-039 | Creates nothing when no password is configured |  | `LocalAccountsSeederTest` |
| TC-E2E-040 | Creates nothing outside a local environment |  | `LocalAccountsSeederTest` |
| TC-E2E-041 | Keeps the path the apps authorise realtime channels on equal to the registered framework route |  | `BroadcastingAuthPathTest` |
| TC-E2E-042 | Lets an active staff account with its own password obtain a channel signature |  | `EnsureUsableStaffAccountTest` |
| TC-E2E-043 | Refuses a deactivated account that still holds a web session |  | `EnsureUsableStaffAccountTest` |
| TC-E2E-044 | Refuses an account that has not changed its issued password yet |  | `EnsureUsableStaffAccountTest` |
| TC-E2E-045 | Answers a guest with 401 on the authorisation route |  | `EnsureUsableStaffAccountTest` |
| TC-E2E-046 | Answers a guest on a protected api route with 401 even when the client does not ask for json |  | `GuestApiResponseTest` |
| TC-E2E-047 | Answers a guest on a protected api route with 401 for a form post as well |  | `GuestApiResponseTest` |
| TC-E2E-048 | Emits the light and the dark accent ink of each panel into its head | Yes | `PanelShellTest` |
| TC-E2E-049 | Keeps the accent ink readable on light and dark surfaces | Yes | `PanelShellTest` |
| TC-E2E-050 | Never sets the SSG yellow as text, only as a fill |  | `PanelShellTest` |
| TC-E2E-051 | Keeps the organisation bar colour distinct per panel in both modes |  | `PanelShellTest` |
| TC-E2E-052 | Gives every panel the NDDU green primary palette | Yes | `PanelShellTest` |
| TC-E2E-053 | Renders primary buttons on the real NDDU green with readable labels in light and dark mode |  | `PanelShellTest` |
| TC-E2E-054 | Removes the stock account widget from every panel | Yes | `PanelShellTest` |
| TC-E2E-055 | Opens the COA panel on the verification queue |  | `PanelShellTest` |
| TC-E2E-056 | Opens the TVP panel on the live feed |  | `PanelShellTest` |
| TC-E2E-057 | Keeps the dashboard as the home of the JPG and SSG panels | Yes | `PanelShellTest` |
| TC-E2E-058 | Keeps the dashboard reachable in the COA and TVP panels | Yes | `PanelShellTest` |
| TC-E2E-059 | Sends a COA member to the queue after signing in |  | `PanelShellTest` |
| TC-E2E-060 | Carries the SEMS lockup, the organisation and the edition in the green band | Yes | `PanelShellTest` |
| TC-E2E-061 | Names a rehearsal edition in the band and leaves the rehearsal marker to the rehearsal band |  | `PanelShellTest` |
| TC-E2E-062 | Shows the rehearsal band only while the current edition is a rehearsal edition |  | `PanelShellTest` |
| TC-E2E-063 | Sends a guest on a protected web route to the default panel login |  | `PanelShellTest` |
| TC-E2E-064 | Stores a jpeg re-encoded under a random name on the private disk |  | `PhotoStoreTest` |
| TC-E2E-065 | Stores a webp photo with the webp extension |  | `PhotoStoreTest` |
| TC-E2E-066 | Refuses bytes that are not a photo whatever the file would be called | Yes | `PhotoStoreTest` |
| TC-E2E-067 | Refuses a photo above the size limit before looking at it |  | `PhotoStoreTest` |
| TC-E2E-068 | Removes the exif block from the stored photo |  | `PhotoStoreTest` |
| TC-E2E-069 | Applies the exif orientation before the metadata is dropped | Yes | `PhotoStoreTest` |
| TC-E2E-070 | Deletes a stored photo |  | `PhotoStoreTest` |
| TC-E2E-071 | Answers an unauthenticated api request with a problem document |  | `ProblemJsonRendererTest` |
| TC-E2E-072 | Lists field errors for a validation failure |  | `ProblemJsonRendererTest` |
| TC-E2E-073 | Answers an unknown api route with a not-found problem |  | `ProblemJsonRendererTest` |
| TC-E2E-074 | Renders a domain problem exception with its own type and extensions |  | `ProblemJsonRendererTest` |
| TC-E2E-075 | Never leaks exception detail on an unexpected error and returns a request id |  | `ProblemJsonRendererTest` |
| TC-E2E-076 | Uses the configured base url for problem types |  | `ProblemJsonRendererTest` |
| TC-E2E-077 | Renders the public page without a session, cookies or a user |  | `PublicPageTest` |
| TC-E2E-078 | Serves the volunteer shell at /volunteer and at a deep link without index.html |  | `PwaShellTest` |
| TC-E2E-079 | Answers 404 when an app has not been built |  | `PwaShellTest` |
| TC-E2E-080 | Sets no cookie on the shell |  | `PwaShellTest` |
| TC-E2E-081 | Limits login attempts to five a minute and answers with a problem document |  | `RateLimitersTest` |
| TC-E2E-082 | Keeps counting a username across addresses |  | `RateLimitersTest` |
| TC-E2E-083 | Keys a public route by address so rotating bearer tokens cannot dodge the limit |  | `RateLimitersTest` |
| TC-E2E-084 | Counts writes and reads per bearer token |  | `RateLimitersTest` |
| TC-E2E-085 | Runs the nightly backup and its cleanup at night in Manila, not in UTC |  | `ScheduleTest` |
| TC-E2E-086 | Schedules the release and the claim expiry every minute and never lets a run overlap |  | `ScheduleTest` |
| TC-E2E-087 | Sets the baseline security headers on every response |  | `SecurityHeadersTest` |
| TC-E2E-088 | Sends a strict report-only policy for the public page |  | `SecurityHeadersTest` |
| TC-E2E-089 | Allows what the panels need in their own policy |  | `SecurityHeadersTest` |
| TC-E2E-090 | Denies everything for api responses |  | `SecurityHeadersTest` |
| TC-E2E-091 | Enforces the policy when report-only is switched off |  | `SecurityHeadersTest` |
| TC-E2E-092 | Adds strict transport security only over https |  | `SecurityHeadersTest` |
| TC-E2E-093 | Tags every response with a request id |  | `SecurityHeadersTest` |

## Unit

Tests in tests/Unit that need no database: the system clock, and the example test that came with the starter kit.

Table: Test cases in the Unit area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-UNT-001 | That true is true |  | `ExampleTest` |
| TC-UNT-002 | Returns an immutable instant that follows the test clock |  | `SystemClockTest` |

## Spikes

Three questions from the first phase, kept as tests so the answers stay true: Filament actions receive our Action classes from the container, each panel discovers only its own feature folders, and the schema builds the same way on SQLite and MySQL.

Table: Test cases in the Spikes area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-SPK-001 | Loads only the resources a feature keeps in the folder of that panel |  | `FeaturePanelDiscoveryTest` |
| TC-SPK-002 | Registers nothing for a panel that no feature serves |  | `FeaturePanelDiscoveryTest` |
| TC-SPK-003 | Boots every real panel on its own path | Yes | `FeaturePanelDiscoveryTest` |
| TC-SPK-004 | Keeps the panel behind its own login and sends guests there | Yes | `FeaturePanelDiscoveryTest` |
| TC-SPK-005 | Injects a container class into a Filament table action closure without app() |  | `FilamentActionInjectionTest` |
| TC-SPK-006 | Creates a stored generated column with a unique index that allows one active real edition |  | `SchemaPortabilityTest` |
| TC-SPK-007 | Adds the circular pointer foreign key after both tables exist and enforces it |  | `SchemaPortabilityTest` |
| TC-SPK-008 | Keeps a foreign key from a version to its event that blocks deleting the event |  | `SchemaPortabilityTest` |
| TC-SPK-009 | Stores one-decimal points and three-decimal scores exactly as integers when cast |  | `SchemaPortabilityTest` |

## Volunteer app

Tests for the volunteer phone app: sign-in and the token vault, the assigned events, the result form and its checks, photos, the edit window, forfeit reports, the outbox and history screens. They run in Node without a browser, so screens are rendered to text rather than clicked.

Table: Test cases in the Volunteer app area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-VOL-001 | Event and assignment reads (rehearsal flag and rounds): reads the event with its rounds and rehearsal flag |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-002 | Event and assignment reads (rehearsal flag and rounds): refuses an event answer without the rehearsal flag instead of hiding the banner |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-003 | Event and assignment reads (rehearsal flag and rounds): reads assignments with the rehearsal flag and the bucket |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-004 | Event and assignment reads (rehearsal flag and rounds): does not call the server without a token |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-005 | The gateway: serves the extended reads and the package calls from one object |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-006 | The 401 hook: reads the bearer token from the request headers |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-007 | The 401 hook: tells the app when a live token is refused |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-008 | The 401 hook: ignores a refused sign-in (no token was sent) |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-009 | The 401 hook: ignores a late answer for a token that is no longer current |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-010 | The 401 hook: leaves other statuses alone |  | `frontend/apps/volunteer/api/api` |
| TC-VOL-011 | Account screen: shows who is signed in and what is saved on the device |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-012 | Account screen: has a theme choice with text and the system option |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-013 | Account screen: offers the update when one is ready |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-014 | Account screen: is reachable from the bottom navigation with the current page marked |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-015 | Account screen: shows the number of waiting items on the Queue tab |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-016 | Session lifecycle: clears the token and the session on sign out |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-017 | Session lifecycle: clears the in-memory token and pauses when the session ends |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-018 | Session lifecycle: keeps the saved screens open after the session ends and shows the sign-in banner |  | `frontend/apps/volunteer/features/auth/account.view` |
| TC-VOL-019 | Login screen (SC-VOL-01): is where a signed-out person lands, with labelled fields and no tricks |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-020 | Login screen (SC-VOL-01): shows one generic message after a failed sign in, with no hint about the account |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-021 | Login screen (SC-VOL-01): disables the button and says how long to wait after too many attempts |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-022 | Login screen (SC-VOL-01): tells a person whose session ended that saved work is safe |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-023 | Login screen (SC-VOL-01): remembers the page a signed-out person wanted |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-024 | Login screen (SC-VOL-01): sends a signed-in person away from the login screen |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-025 | Forced password change (FR-ACC-008): is the only screen a person can reach |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-026 | Forced password change (FR-ACC-008): shows the password rules with text, not colour alone |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-027 | Forced password change (FR-ACC-008): has no way out of the forced screen |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-028 | Privacy notice on first login (FR-SET-007): is shown before anything else and cannot be skipped |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-029 | Privacy notice on first login (FR-SET-007): shows the notice as plain text, never as markup |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-030 | Privacy notice on first login (FR-SET-007): waits with a busy state until the text is here |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-031 | Privacy notice on first login (FR-SET-007): explains a failure and offers a retry |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-032 | Privacy notice on first login (FR-SET-007): never lets a person acknowledge a blank notice (each case) | Yes | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-033 | Privacy notice on first login (FR-SET-007): can be read again from the account screen |  | `frontend/apps/volunteer/features/auth/auth.view` |
| TC-VOL-034 | Signed out: sends (each case) to the login and remembers the page | Yes | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-035 | Signed out: lets the login screen open |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-036 | Signed out: treats a session that is still being restored as signed out |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-037 | Signed in: keeps a signed-in person off the login screen |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-038 | Signed in: lets (each case) open | Yes | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-039 | Forced password change (FR-ACC-008): is the only reachable screen |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-040 | Forced password change (FR-ACC-008): comes before the privacy notice |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-041 | Privacy notice on first login: is shown before anything else |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-042 | Privacy notice on first login: can be read |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-043 | Signed out by an expired token: keeps the saved screens reachable so work can continue offline |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-044 | Signed out by an expired token: lets the person sign in again |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-045 | Redirect targets: only follows paths inside the app |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-046 | Redirect targets: refuses (each case) | Yes | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-047 | Route names: knows the app routes only |  | `frontend/apps/volunteer/features/auth/guards` |
| TC-VOL-048 | Login messages never reveal whether the account exists: (each case) gives the same sentence | Yes | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-049 | Login messages never reveal whether the account exists: says the same for a wrong password and an unknown user |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-050 | Login messages never reveal whether the account exists: explains a lockout with the time to wait |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-051 | Login messages never reveal whether the account exists: explains a lockout without a time |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-052 | Login messages never reveal whether the account exists: explains being offline |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-053 | Login messages never reveal whether the account exists: asks for both fields when they are empty |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-054 | Login messages never reveal whether the account exists: is calm about a server problem |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-055 | Password change messages: puts server field errors next to their fields |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-056 | Password change messages: falls back to a general message |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-057 | Password hints: ticks each rule as it is met |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-058 | Password hints: shows what is missing |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-059 | Password hints: needs both cases |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-060 | Password hints: compares the confirmation |  | `frontend/apps/volunteer/features/auth/messages` |
| TC-VOL-061 | Sign in: keeps the token in memory and in the owner-bound vault |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-062 | Sign in: rejects empty fields before calling the server |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-063 | Sign in: stores nothing when the server refuses |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-064 | Sign in: refuses a profile without an id |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-065 | Sign in: notes a forced password change |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-066 | Restore: is signed out on a fresh device |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-067 | Restore: brings back the token after a restart |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-068 | Restore: treats a token past its expiry as signed out of the server but keeps the profile |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-069 | Restore: ignores a damaged vault record |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-070 | Expire and sign out: expiring clears the token but keeps who it was, so the same person can sign back in |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-071 | Expire and sign out: signing out revokes the token and forgets the person |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-072 | Expire and sign out: signs out locally even when the server cannot be reached |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-073 | Profile and password: refreshes the profile |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-074 | Profile and password: expires the session when the server says 401 |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-075 | Profile and password: keeps working offline when the profile cannot be refreshed |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-076 | Profile and password: clears the forced change even if the profile cannot be refreshed afterwards |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-077 | Profile and password: keeps the forced change when the server refuses the new password |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-078 | IsSessionExpired: is expired without a token or after the expiry time |  | `frontend/apps/volunteer/features/auth/session` |
| TC-VOL-079 | Session vault: keeps the token under the owner, never in a global slot |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-080 | Session vault: forgets the person on clear but leaves their other cached data |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-081 | Session vault: treats a record of the wrong shape as signed out, and removes it |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-082 | Session vault: removes a record that names another owner than the slot it sits in |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-083 | Session vault: follows the last person who signed in |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-084 | Privacy notice (FR-SET-007): reads the notice and saves a copy |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-085 | Privacy notice (FR-SET-007): shows the saved copy when the server cannot be reached |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-086 | Privacy notice (FR-SET-007): ignores a saved copy of the wrong shape and removes it |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-087 | Privacy notice (FR-SET-007): fails when there is no copy and no connection |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-088 | Privacy notice (FR-SET-007): remembers the acknowledgement per person |  | `frontend/apps/volunteer/features/auth/vault` |
| TC-VOL-089 | Schedule tracking (FR-VOL-019): does not flag an event the first time it is seen |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-090 | Schedule tracking (FR-VOL-019): flags an event whose time changed, until it is opened |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-091 | Schedule tracking (FR-VOL-019): flags a venue change and ignores an unchanged list |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-092 | Schedule tracking (FR-VOL-019): notices a change even when the event moves to another list |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-093 | Schedule tracking (FR-VOL-019): builds a signature from time and venue |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-094 | Schedule tracking (FR-VOL-019): keeps one person's flags away from another |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-095 | Status sync: seeds the cache on the first run without announcing old results |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-096 | Status sync: then asks only for what changed since the saved cursor (RT-04) |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-097 | Status sync: does not repeat a change that did not change the state |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-098 | Notifications for a status change: says when COA opens a result |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-099 | Notifications for a status change: celebrates an approval and a correction differently |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-100 | Notifications for a status change: shows the rejection reason |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-101 | Notifications for a status change: stays quiet about your own submission and about history states |  | `frontend/apps/volunteer/features/events/events` |
| TC-VOL-102 | Home (SC-VOL-02): lists today's events with venue, time and badges |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-103 | Home (SC-VOL-02): has the three tabs |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-104 | Home (SC-VOL-02): says plainly when there is nothing today |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-105 | Home (SC-VOL-02): shows one rehearsal banner and no extra chip when the edition is a rehearsal |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-106 | Home (SC-VOL-02): marks a locked event |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-107 | Home (SC-VOL-02): flags an event whose schedule changed until it is opened (FR-VOL-019) |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-108 | Home (SC-VOL-02): explains an error and offers to try again |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-109 | Home (SC-VOL-02): works offline from the saved lists (FR-VOL-014) |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-110 | Event detail (SC-VOL-03): shows when and where, the entries and the read-only points table |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-111 | Event detail (SC-VOL-03): offers the final ranking and one form per round |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-112 | Event detail (SC-VOL-03): leaves a judged round to the judges |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-113 | Event detail (SC-VOL-03): shows COA's reason when a result was rejected, and offers a new version |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-114 | Event detail (SC-VOL-03): offers an edit with the time left inside the window (FR-VOL-012) |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-115 | Event detail (SC-VOL-03): offers no edit after the window |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-116 | Event detail (SC-VOL-03): tells the volunteer when someone else already sent the result (FR-VOL-018) |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-117 | Event detail (SC-VOL-03): does not offer entry on a locked event |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-118 | Event detail (SC-VOL-03): announces a rehearsal event |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-119 | Event detail (SC-VOL-03): links to the forfeit report |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-120 | Event detail (SC-VOL-03): has a back link and one h1 |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-121 | Event detail (SC-VOL-03): says when the event is no longer available to the volunteer |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-122 | Event detail (SC-VOL-03): shows the saved copy when offline |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-123 | The fake gateway guards unexpected calls: rejects calls a test did not expect |  | `frontend/apps/volunteer/features/events/events.view` |
| TC-VOL-124 | The Home lists when the person changes while a refresh is running: applies a normal response and clears the refreshing flag |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-125 | The Home lists when the person changes while a refresh is running: drops the late answer and does not block the new refresh when (each case) | Yes | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-126 | The Home lists when the person changes while a refresh is running: does not turn the new list into an error when the late answer fails |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-127 | The Home lists when the person changes while a refresh is running: does not write the schedule marks of the first person after they left |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-128 | The event detail when the person changes while it loads: applies a normal response |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-129 | The event detail when the person changes while it loads: drops the late answer and lets the new person load when (each case) | Yes | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-130 | The event detail when the person changes while it loads: does not show an error of the first person to the next one |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-131 | The history when the person changes while it loads: applies a normal response and keeps what it stored |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-132 | The history when the person changes while it loads: drops the late page and stores nothing for the first person when (each case) | Yes | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-133 | The history when the person changes while it loads: does not show the failure of the first person to the next one |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-134 | The history when the person changes while it loads: drops an older page that arrives after the person changed, and does not block the next one |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-135 | The status refresh when the person changes while it runs: applies a normal response: toast, versions and the refresh time |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-136 | The status refresh when the person changes while it runs: builds no toast for the first person and does not block the new refresh when (each case) | Yes | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-137 | The status refresh when the person changes while it runs: does not mark the new refresh as failed when the late one fails |  | `frontend/apps/volunteer/features/events/ownerSwitch` |
| TC-VOL-138 | Scope keys: round-trips the final ranking and rounds |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-139 | Scope keys: rejects (each case) | Yes | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-140 | Scope keys: names a round from the event and falls back to its number |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-141 | StatusForVersion (volunteer-facing mapping): (each case) (corrected (each case)) shows (each case) | Yes | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-142 | ComputeScopeState: offers to enter a result when nothing exists |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-143 | ComputeScopeState: does not offer entry on a locked event |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-144 | ComputeScopeState: leaves judged rounds to the judges |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-145 | ComputeScopeState: shows what is waiting on the device before anything the server knows |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-146 | ComputeScopeState: maps a (each case) item to (each case) | Yes | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-147 | ComputeScopeState: keeps the reason of an item that needs a fix |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-148 | ComputeScopeState: only looks at items of its own event and round |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-149 | ComputeScopeState: shows COA rejection with the reason and allows a new version |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-150 | ComputeScopeState: reads Corrected from the cached version |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-151 | ComputeScopeState: allows an edit while the submission is inside the window |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-152 | ComputeScopeState: stops offering the edit once the window is over |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-153 | ComputeScopeState: does not offer an edit once COA has opened the result |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-154 | ComputeScopeState: offers an edit from a result that was just sent from this device |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-155 | ComputeScopeState: tells the volunteer when someone else already sent the result |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-156 | ComputeScopeState: does not guess before the history has loaded |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-157 | ComputeScopeState: does not call my own result someone else's |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-158 | ComputeScopeState: blocks new versions and edits on a locked event |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-159 | ScopesForEvent: lists the rounds in order, then the final ranking |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-160 | Uuid use: does not mix up two queued results of different rounds |  | `frontend/apps/volunteer/features/events/scope` |
| TC-VOL-161 | Scope card: writes the version line without a space before the comma |  | `frontend/apps/volunteer/features/events/scopeCard.view` |
| TC-VOL-162 | Scope card: shows the result path with COA verification in progress once sent |  | `frontend/apps/volunteer/features/events/scopeCard.view` |
| TC-VOL-163 | Scope card: leaves every checkpoint ahead for a result not sent yet |  | `frontend/apps/volunteer/features/events/scopeCard.view` |
| TC-VOL-164 | Scope card: shows no path for a rejected result and quotes the reason in a box |  | `frontend/apps/volunteer/features/events/scopeCard.view` |
| TC-VOL-165 | Home states: lists events as lanes with the time of the next session |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-166 | Home states: tells a person what to do when a day has no events |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-167 | Home states: says plainly that the list failed and offers to try again |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-168 | Home states: does not offer an install prompt before the browser allows it |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-169 | Event and history states: shows a skeleton and not a spinner while the event loads |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-170 | Event and history states: says the event is not on the phone when offline with no saved copy |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-171 | Event and history states: shows the empty history with a next step |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-172 | Event and history states: says the history failed in words |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-173 | Queue states: tells the person they are caught up when nothing waits |  | `frontend/apps/volunteer/features/events/states.view` |
| TC-VOL-174 | Finished tasks (SC-VOL-08): lists what was sent, with event, status and ranks |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-175 | Finished tasks (SC-VOL-08): is read-only: no form controls at all |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-176 | Finished tasks (SC-VOL-08): has an empty state |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-177 | Finished tasks (SC-VOL-08): offers older results when there are more pages |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-178 | Finished tasks (SC-VOL-08): explains an error with a retry |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-179 | Finished tasks (SC-VOL-08): works offline from the saved copy (FR-VOL-014) |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-180 | Finished tasks (SC-VOL-08): shows Corrected for a corrected result |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-181 | Finished tasks (SC-VOL-08): never shows other versions of history as separate tasks |  | `frontend/apps/volunteer/features/history/history.view` |
| TC-VOL-182 | BuildHistoryRows: describes each result with names, status and summary |  | `frontend/apps/volunteer/features/history/rows` |
| TC-VOL-183 | BuildHistoryRows: hides versions the volunteer never sees |  | `frontend/apps/volunteer/features/history/rows` |
| TC-VOL-184 | BuildHistoryRows: shows Corrected for a corrected approval |  | `frontend/apps/volunteer/features/history/rows` |
| TC-VOL-185 | BuildHistoryRows: lists the newest first and names rounds |  | `frontend/apps/volunteer/features/history/rows` |
| TC-VOL-186 | BuildHistoryRows: falls back to the event number when the event is not cached |  | `frontend/apps/volunteer/features/history/rows` |
| TC-VOL-187 | BuildHistoryRows: flags photos that have not arrived |  | `frontend/apps/volunteer/features/history/rows` |
| TC-VOL-188 | Outbox screen (SC-VOL-07): says nothing is waiting when the queue is empty |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-189 | Outbox screen (SC-VOL-07): shows a queued result with the Queued badge, what it contains and its age (FR-VOL-008) |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-190 | Outbox screen (SC-VOL-07): lets a result that never left the device be edited before it is sent |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-191 | Outbox screen (SC-VOL-07): shows Needs fix with the server's reason and a way to fix it |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-192 | Outbox screen (SC-VOL-07): explains a conflict and does not offer a fix that cannot work |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-193 | Outbox screen (SC-VOL-07): shows a closed edit window with the reason |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-194 | Outbox screen (SC-VOL-07): shows Failed (retrying) with the next attempt time |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-195 | Outbox screen (SC-VOL-07): shows Sending without a Discard button |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-196 | Outbox screen (SC-VOL-07): counts photos with the result and shows photo progress |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-197 | Outbox screen (SC-VOL-07): describes a forfeit report |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-198 | Outbox screen (SC-VOL-07): keeps sent work in its own section |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-199 | Outbox screen (SC-VOL-07): does not show another person's queue |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-200 | Outbox screen (SC-VOL-07): has a Sync now button that waits for a connection |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-201 | Outbox screen (SC-VOL-07): makes Sync now the main action only while work is waiting |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-202 | Outbox screen (SC-VOL-07): warns when nothing was sent for 24 hours and work is waiting (FR-VOL-015) |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-203 | Outbox screen (SC-VOL-07): says sending is paused after the session ended |  | `frontend/apps/volunteer/features/outbox/outbox.view` |
| TC-VOL-204 | BuildQueueRows: shows a result with its photo progress and no separate photo rows |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-205 | BuildQueueRows: lets a queued result that never left the device be edited |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-206 | BuildQueueRows: does not offer an edit once an attempt was made |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-207 | BuildQueueRows: offers a fix for a validation problem and keeps the server reason |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-208 | BuildQueueRows: does not offer a fix for a (each case) | Yes | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-209 | BuildQueueRows: cannot discard what is being sent right now |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-210 | BuildQueueRows: shows a sent result with a photo that needs a fix, and lets the photo be retried |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-211 | BuildQueueRows: shows a fully sent result as sent |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-212 | BuildQueueRows: describes a forfeit report |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-213 | BuildQueueRows: lists unsent work oldest first and sent work after it, newest first |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-214 | BuildQueueRows: survives a payload it cannot read |  | `frontend/apps/volunteer/features/outbox/queueRows` |
| TC-VOL-215 | Sending a queued result: posts the result with the item uuid as idempotency key and client_uuid |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-216 | Sending a queued result: puts an edit with the expected version number |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-217 | Sending a queued result: needs a fix when the saved payload is damaged |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-218 | Sending a queued result: refuses items that belong to the judge app |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-219 | Sending photos and forfeit reports: attaches a photo to the version the parent returned |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-220 | Sending photos and forfeit reports: needs a fix when there is no sent parent to attach to |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-221 | Sending photos and forfeit reports: reports a forfeit with the item uuid as key, then attaches its photo |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-222 | Mapping failures to outcomes: 401 pauses the queue |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-223 | Mapping failures to outcomes: (each case) is retried | Yes | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-224 | Mapping failures to outcomes: keeps the Retry-After seconds |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-225 | Mapping failures to outcomes: a network failure is retried |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-226 | Mapping failures to outcomes: a 409 that is still being processed is retried |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-227 | Mapping failures to outcomes: any other 409 needs a fix and keeps the current version |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-228 | Mapping failures to outcomes: 422 needs a fix with the field errors |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-229 | Mapping failures to outcomes: a closed edit window needs a fix and says why |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-230 | Mapping failures to outcomes: (each case) needs a fix | Yes | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-231 | Mapping failures to outcomes: a request the client could not build needs a fix |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-232 | Mapping failures to outcomes: something unknown is retried, never lost |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-233 | Mapping failures to outcomes: turns a thrown API failure into an outcome through the transport |  | `frontend/apps/volunteer/features/outbox/transport` |
| TC-VOL-234 | The Echo connector: listens to the private user channel and passes messages on |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-235 | The Echo connector: reports state changes and reconnects |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-236 | The Echo connector: ignores a message that is not an object |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-237 | The Echo connector: leaves the channel when stopped |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-238 | The Echo connector: stays unavailable, without sockets, when Reverb is not configured |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-239 | The Echo connector: maps the connection states |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-240 | The status feed (RT-04, polling fallback): polls every minute while the socket is not connected |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-241 | The status feed (RT-04, polling fallback): stops polling while the socket is connected |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-242 | The status feed (RT-04, polling fallback): turns messages and reconnects into refresh signals |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-243 | The status feed (RT-04, polling fallback): passes the link state on |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-244 | The status feed (RT-04, polling fallback): goes quiet when stopped |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-245 | The status feed (RT-04, polling fallback): recognises schedule messages |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-246 | The lazy connector (keeps the sockets out of the first load): loads the real connector only when a link is started |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-247 | The lazy connector (keeps the sockets out of the first load): does not start a link that was stopped before it finished loading |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-248 | The lazy connector (keeps the sockets out of the first load): stops the real link when stopped later |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-249 | The lazy connector (keeps the sockets out of the first load): falls back to polling when the sockets cannot be loaded |  | `frontend/apps/volunteer/features/realtime/realtime` |
| TC-VOL-250 | Delivery on the sent screen: says Sent to COA only once the outbox row was delivered |  | `frontend/apps/volunteer/features/results/delivery` |
| TC-VOL-251 | Delivery on the sent screen: says plainly that the result waits on the phone while offline |  | `frontend/apps/volunteer/features/results/delivery` |
| TC-VOL-252 | Delivery on the sent screen: names a failed or blocked send instead of hedging |  | `frontend/apps/volunteer/features/results/delivery` |
| TC-VOL-253 | Delivery on the sent screen: reads the newest row for the same event, kind and scope |  | `frontend/apps/volunteer/features/results/delivery` |
| TC-VOL-254 | ReconcileDraft: keeps what was typed for entries that still exist and drops the rest |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-255 | ReconcileDraft: adds entries the event gained since the draft was saved |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-256 | Server field messages: maps entries.N.field errors to the entry at position N |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-257 | Server field messages: is empty for anything else |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-258 | Server field messages: lists codes by entry |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-259 | Draft store: saves and restores a result draft with its save time |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-260 | Draft store: removes a draft |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-261 | Draft store: saves a forfeit draft per event |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-262 | Draft store: ignores a damaged draft |  | `frontend/apps/volunteer/features/results/draftTools` |
| TC-VOL-263 | Edit window (default 10 minutes): closes ten minutes after the server stamped the submission |  | `frontend/apps/volunteer/features/results/editWindow` |
| TC-VOL-264 | Edit window (default 10 minutes): is open one second before the end and closed at the end |  | `frontend/apps/volunteer/features/results/editWindow` |
| TC-VOL-265 | Edit window (default 10 minutes): is closed when the submission time is unknown |  | `frontend/apps/volunteer/features/results/editWindow` |
| TC-VOL-266 | Edit window (default 10 minutes): never reports negative time |  | `frontend/apps/volunteer/features/results/editWindow` |
| TC-VOL-267 | Edit window (default 10 minutes): can use another length |  | `frontend/apps/volunteer/features/results/editWindow` |
| TC-VOL-268 | Edit window (default 10 minutes): describes the time left, and says nothing once it is closed |  | `frontend/apps/volunteer/features/results/editWindow` |
| TC-VOL-269 | Forfeit report (SC-VOL-09, FR-VOL-013): asks for the department, a reason and an optional photo |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-270 | Forfeit report (SC-VOL-09, FR-VOL-013): marks what is missing after a failed attempt, in words |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-271 | Forfeit report (SC-VOL-09, FR-VOL-013): queues the report and says Sent to COA once the outbox delivered it |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-272 | Forfeit report (SC-VOL-09, FR-VOL-013): says the report waits on the phone when there is no signal |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-273 | Forfeit report (SC-VOL-09, FR-VOL-013): attaches the optional photo as a second item |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-274 | Forfeit report (SC-VOL-09, FR-VOL-013): keeps a half-written report for next time |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-275 | Forfeit report (SC-VOL-09, FR-VOL-013): says when the event cannot be opened |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-276 | Forfeit report (SC-VOL-09, FR-VOL-013): has a submit button that is usable and a back link |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-277 | ValidateForfeit: accepts a department and a reason of 3 to 1000 characters |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-278 | ValidateForfeit: counts the reason after trimming and by characters |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-279 | ValidateForfeit: needs a department |  | `frontend/apps/volunteer/features/results/forfeit.view` |
| TC-VOL-280 | Result form (SC-VOL-04): adapts to the event: ranking first, one place pick per entry, statuses folded |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-281 | Result form (SC-VOL-04): has no bottom navigation, a back link and one h1 |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-282 | Result form (SC-VOL-04): offers camera and gallery pickers with a keyboard-reachable fallback |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-283 | Result form (SC-VOL-04): uses the round when the URL names one |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-284 | Result form (SC-VOL-04): marks every problem after a failed review, in words |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-285 | Result form (SC-VOL-04): marks a gap that nothing explains |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-286 | Result form (SC-VOL-04): accepts ties written 1, 2, 2 |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-287 | Result form (SC-VOL-04): moves an entry that did not compete out of the ranking |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-288 | Result form (SC-VOL-04): offers dragging with arrow buttons and a tie box in reorder mode |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-289 | Result form (SC-VOL-04): shows a tie as the same rank on both rows |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-290 | Result form (SC-VOL-04): offers to rank in the shown order while entries have no rank |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-291 | Result form (SC-VOL-04): keeps optional scores inside a disclosure |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-292 | Result form (SC-VOL-04): shows photos that were added, with their size |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-293 | Result form (SC-VOL-04): stops at three photos |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-294 | Review before sending (SC-VOL-06, FR-VOL-007): lists what will be sent and needs the confirmation before Send |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-295 | Review before sending (SC-VOL-06, FR-VOL-007): enables Send once the box is ticked |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-296 | Review before sending (SC-VOL-06, FR-VOL-007): refuses to send without the confirmation |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-297 | Review before sending (SC-VOL-06, FR-VOL-007): says the work is saved when offline |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-298 | Review before sending (SC-VOL-06, FR-VOL-007): queues the result and shows it as saved (FR-VOL-008) |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-299 | Review before sending (SC-VOL-06, FR-VOL-007): shows the saved screen after sending |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-300 | Review before sending (SC-VOL-06, FR-VOL-007): says the result waits on the phone, not that it was sent, when offline |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-301 | Review before sending (SC-VOL-06, FR-VOL-007): keeps the work and says why when queuing fails |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-302 | Never losing work (UX-02): restores an unsent form when it is opened again |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-303 | Opening the form from other places: refuses to start a second result for something already on its way |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-304 | Opening the form from other places: does not open a judged round |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-305 | Opening the form from other places: does not open a round of another event or an unknown scope |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-306 | Opening the form from other places: starts a new version from a rejected result, with COA's reason |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-307 | Opening the form from other places: will not resend something that was not sent back |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-308 | Opening the form from other places: edits a result that is still inside the edit window |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-309 | Opening the form from other places: says the edit window has closed once it has |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-310 | Opening the form from other places: opens an item that needs a fix with the server's words next to the entry |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-311 | Opening the form from other places: says when the queued item is gone |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-312 | Opening the form from other places: shows a loading state before the event is here |  | `frontend/apps/volunteer/features/results/form.view` |
| TC-VOL-313 | Queued result payloads: builds a create payload that matches the API shape |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-314 | Queued result payloads: turns a stored create into the API request with the item uuid |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-315 | Queued result payloads: builds an edit that carries the version and the expected number |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-316 | Queued result payloads: refuses a draft whose score cannot be sent |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-317 | Queued result payloads: does not trust a damaged stored payload |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-318 | Forfeit and photo payloads: round-trips a forfeit report |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-319 | Forfeit and photo payloads: rejects a too short reason |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-320 | Forfeit and photo payloads: stores where a photo belongs |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-321 | Sent version response: can be read back from the stored response |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-322 | Sent version response: is null for something that is not a version |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-323 | SummarizeEntries: lists ranks first, then the entries that did not compete |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-324 | SummarizeEntries: falls back to the entry number |  | `frontend/apps/volunteer/features/results/payload` |
| TC-VOL-325 | EncodeWithinLimit: keeps the first quality that fits |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-326 | EncodeWithinLimit: lowers the quality until the photo fits in 1.5 MB |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-327 | EncodeWithinLimit: gives up with a clear error when nothing fits |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-328 | EncodeWithinLimit: fails when the browser cannot encode |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-329 | EncodeWithinLimit: starts at JPEG quality 0.7 |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-330 | The 1600 px resize plan: shrinks the longest edge to 1600 and keeps the ratio |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-331 | The 1600 px resize plan: does not enlarge a small photo |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-332 | Draft photos: shrinks a photo, stores it under the owner and reads it back |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-333 | Draft photos: refuses a result the processor returned that is not a JPEG or WebP |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-334 | Draft photos: passes on a processor failure |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-335 | Draft photos: removes a stored photo and then reports it missing |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-336 | Draft photos: does not let another owner read the photo |  | `frontend/apps/volunteer/features/results/photos` |
| TC-VOL-337 | Place board (place-first entry, SC-VOL-04): offers one place per competing entry and starts at 1st |  | `frontend/apps/volunteer/features/results/places` |
| TC-VOL-338 | Place board (place-first entry, SC-VOL-04): moves on to the next empty place as teams are placed |  | `frontend/apps/volunteer/features/results/places` |
| TC-VOL-339 | Place board (place-first entry, SC-VOL-04): skips the place after a tie (1, 2, 2, 4) |  | `frontend/apps/volunteer/features/results/places` |
| TC-VOL-340 | Place board (place-first entry, SC-VOL-04): has no next place once every team is placed |  | `frontend/apps/volunteer/features/results/places` |
| TC-VOL-341 | Place board (place-first entry, SC-VOL-04): keeps a place that is out of range visible so it can be fixed |  | `frontend/apps/volunteer/features/results/places` |
| TC-VOL-342 | SortedByRank: orders competing entries by rank and keeps unranked ones last |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-343 | SortedByRank: keeps the original order for equal ranks |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-344 | Ties: finds the entries that share the rank of the one above |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-345 | Ties: never treats unranked entries as tied |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-346 | Ties: turns a tie on and off while keeping competition ranks |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-347 | Reorder: assigns ranks by position |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-348 | Reorder: lets a tie travel with its entry |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-349 | Reorder: ignores an order that does not match the competing entries |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-350 | Reorder: leaves entries that did not compete without a rank |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-351 | Reorder: ranks everything in the shown order, ties kept |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-352 | Reorder: applyOrder honours the tie set |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-353 | RankingViolations: (each case) | Yes | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-354 | RankingViolations: lists the rank options 1 to n |  | `frontend/apps/volunteer/features/results/ranking` |
| TC-VOL-355 | DescribeRanking: asks for a rank for every entry before anything is picked |  | `frontend/apps/volunteer/features/results/rankSummary` |
| TC-VOL-356 | DescribeRanking: counts the entries ranked so far |  | `frontend/apps/volunteer/features/results/rankSummary` |
| TC-VOL-357 | DescribeRanking: says every entry has a rank |  | `frontend/apps/volunteer/features/results/rankSummary` |
| TC-VOL-358 | DescribeRanking: explains a shared rank as a tie |  | `frontend/apps/volunteer/features/results/rankSummary` |
| TC-VOL-359 | DescribeRanking: warns about a gap and says how ties are written |  | `frontend/apps/volunteer/features/results/rankSummary` |
| TC-VOL-360 | Result path for a volunteer (Sent, Verified, Released): leaves every checkpoint ahead for a result not entered yet |  | `frontend/apps/volunteer/features/results/resultPath` |
| TC-VOL-361 | Result path for a volunteer (Sent, Verified, Released): puts a result waiting to send at the first checkpoint |  | `frontend/apps/volunteer/features/results/resultPath` |
| TC-VOL-362 | Result path for a volunteer (Sent, Verified, Released): shows COA verification in progress once the result is sent |  | `frontend/apps/volunteer/features/results/resultPath` |
| TC-VOL-363 | Result path for a volunteer (Sent, Verified, Released): never claims a release the volunteer cannot see |  | `frontend/apps/volunteer/features/results/resultPath` |
| TC-VOL-364 | Result path for a volunteer (Sent, Verified, Released): shows no path where the result left it |  | `frontend/apps/volunteer/features/results/resultPath` |
| TC-VOL-365 | Result entry presentation: reads place by place like the sheet, with a large team button per place |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-366 | Result entry presentation: marks the chosen team on its place and moves on to the next place |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-367 | Result entry presentation: shows a tie on one place and explains the skipped place |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-368 | Result entry presentation: says in words when a rank is shared |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-369 | Result entry presentation: shows which step the person is on |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-370 | Result entry presentation: states the edit window on the review step |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-371 | Result entry presentation: shows the size of each photo against the limit |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-372 | Result entry presentation: says when no photo slot is left |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-373 | Result entry presentation: lets the person confirm only after ticking the box |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-374 | Result entry presentation: drops the reason line once the box is ticked and states the edit window once |  | `frontend/apps/volunteer/features/results/states.view` |
| TC-VOL-375 | SubmitResult: queues the result and one photo item per photo |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-376 | SubmitResult: gives the result the uuid that will be its idempotency key |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-377 | SubmitResult: queues an edit of a sent version |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-378 | SubmitResult: corrects the same item when fixing, counting photos already queued |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-379 | SubmitResult: queues nothing when a photo is missing from the device |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-380 | SubmitResult: removes the result again when a photo cannot be queued |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-381 | SubmitForfeit: queues the report with its optional photo |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-382 | SubmitForfeit: queues a report without a photo |  | `frontend/apps/volunteer/features/results/submit` |
| TC-VOL-383 | ValidateDraft: accepts a complete ranking and warns about a missing photo |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-384 | ValidateDraft: asks for a rank on every competing entry |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-385 | ValidateDraft: accepts ties written 1, 2, 2 |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-386 | ValidateDraft: marks a gap that nothing explains |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-387 | ValidateDraft: lets an entry that did not compete explain a gap |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-388 | ValidateDraft: clears the rank and the score when an entry stops competing |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-389 | ValidateDraft: rejects a score with too many decimals or a bad shape |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-390 | ValidateDraft: limits remarks and photos |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-391 | ValidateDraft: counts remarks by characters, not bytes |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-392 | ValidateDraft: warns when nobody competed |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-393 | ParseRawScore: (each case) | Yes | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-394 | DraftFromResultEntries: prefills from a sent result and ignores ranks on non-competing entries |  | `frontend/apps/volunteer/features/results/validation` |
| TC-VOL-395 | Sending (OFF-06, OFF-08): creates the result with the item uuid as key, then uploads the photo to the new version |  | `frontend/apps/volunteer/flow` |
| TC-VOL-396 | Sending (OFF-06, OFF-08): keeps the same idempotency key when a send is retried after a network failure |  | `frontend/apps/volunteer/flow` |
| TC-VOL-397 | Sending (OFF-06, OFF-08): stops at Needs fix on a 409 and keeps the reason and the current version |  | `frontend/apps/volunteer/flow` |
| TC-VOL-398 | Sending (OFF-06, OFF-08): pauses the queue on a 401 and keeps the item, with its key valid (OFF-11) |  | `frontend/apps/volunteer/flow` |
| TC-VOL-399 | Sending (OFF-06, OFF-08): does not send while offline, and sends when the connection returns (FR-VOL-009) |  | `frontend/apps/volunteer/flow` |
| TC-VOL-400 | Sending (OFF-06, OFF-08): resumes sending when the same person signs in again after the session ended |  | `frontend/apps/volunteer/flow` |
| TC-VOL-401 | Live updates (RT-04): shows a toast when COA acts, after a socket message |  | `frontend/apps/volunteer/flow` |
| TC-VOL-402 | Live updates (RT-04): does not announce old results the first time the app loads |  | `frontend/apps/volunteer/flow` |
| TC-VOL-403 | Live updates (RT-04): catches up after a reconnect |  | `frontend/apps/volunteer/flow` |
| TC-VOL-404 | Live updates (RT-04): polls every 60 seconds while the socket is down, and not while it is up |  | `frontend/apps/volunteer/flow` |
| TC-VOL-405 | Live updates (RT-04): shows the connection state with words |  | `frontend/apps/volunteer/flow` |
| TC-VOL-406 | App chrome: shows the brand, the app label and one sync indicator |  | `frontend/apps/volunteer/shared/chrome/chrome.view` |
| TC-VOL-407 | App chrome: says saved work waits on the phone while offline |  | `frontend/apps/volunteer/shared/chrome/chrome.view` |
| TC-VOL-408 | App chrome: links the sync indicator to the queue |  | `frontend/apps/volunteer/shared/chrome/chrome.view` |
| TC-VOL-409 | App chrome: gives an unknown page a branded error with a way home |  | `frontend/apps/volunteer/shared/chrome/chrome.view` |
| TC-VOL-410 | App chrome: tells a signed-out person that signing in needs a connection |  | `frontend/apps/volunteer/shared/chrome/chrome.view` |
| TC-VOL-411 | App chrome: sets the volunteer accent on the document |  | `frontend/apps/volunteer/shared/chrome/chrome.view` |
| TC-VOL-412 | DescribeSyncStatus: says everything is sent when nothing waits |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-413 | DescribeSyncStatus: counts what waits while online |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-414 | DescribeSyncStatus: says saved work is on the phone while offline |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-415 | DescribeSyncStatus: shows sending while the engine runs |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-416 | DescribeSyncStatus: does not claim to be sending when nothing waits |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-417 | DescribeSyncStatus: shows a retry that happens by itself |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-418 | DescribeSyncStatus: puts items that need a fix ahead of waiting work |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-419 | DescribeSyncStatus: asks for a decision when someone else already sent a result |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-420 | DescribeSyncStatus: says sending is paused after the session ended |  | `frontend/apps/volunteer/shared/chrome/syncStatus` |
| TC-VOL-421 | Install prompt: cannot install until the browser offers it |  | `frontend/apps/volunteer/shared/installPrompt` |
| TC-VOL-422 | Install prompt: can install once the browser offers it, and asks the browser when told to |  | `frontend/apps/volunteer/shared/installPrompt` |
| TC-VOL-423 | Install prompt: stays hidden after the person says not now |  | `frontend/apps/volunteer/shared/installPrompt` |
| TC-VOL-424 | Install prompt: forgets the offer once the app is installed |  | `frontend/apps/volunteer/shared/installPrompt` |
| TC-VOL-425 | Install prompt: works when storage is blocked |  | `frontend/apps/volunteer/shared/installPrompt` |
| TC-VOL-426 | LazyView: returns the screen when its chunk loads |  | `frontend/apps/volunteer/shared/lazyView` |
| TC-VOL-427 | LazyView: falls back to the offline screen when the chunk cannot load |  | `frontend/apps/volunteer/shared/lazyView` |
| TC-VOL-428 | Repository reads: reads from the network and saves a copy for offline use (FR-VOL-014) |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-429 | Repository reads: does not call the server while offline |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-430 | Repository reads: says plainly when nothing is saved yet |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-431 | Repository reads: treats a saved copy of an older shape as nothing saved, and removes it |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-432 | Repository reads: lists only the saved copies that still match their shape, and removes the others |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-433 | Repository reads: falls back to the saved copy when the network fails |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-434 | Repository reads: also falls back when the session ended, so saved screens keep working |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-435 | Repository reads: does not hide a 404 behind a saved copy |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-436 | Repository reads: keeps each bucket and event apart |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-437 | Repository reads: never mixes two people's caches |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-438 | Repository reads: stores result versions one by one and reads them back with their dates |  | `frontend/apps/volunteer/shared/repository` |
| TC-VOL-439 | DescribeFailure: classifies (each case) | Yes | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-440 | DescribeFailure: never shows an internal error message |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-441 | DescribeFailure: carries the retry time of a rate limit |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-442 | DescribeFailure: uses the first validation message |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-443 | DescribeFailure: trims long server text |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-444 | Formatting: formats sizes |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-445 | Formatting: formats points and ordinals |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-446 | Formatting: pluralises |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-447 | Formatting: formats durations |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-448 | Formatting: formats ages |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-449 | Formatting: formats a session in Manila time |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-450 | BuildBanners: is quiet when all is well |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-451 | BuildBanners: says when the device is offline |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-452 | BuildBanners: offers Sync now only when online |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-453 | BuildBanners: asks to sign in again and stops talking about syncing |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-454 | BuildBanners: announces an update, the rehearsal edition and items needing a fix |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-455 | BuildBanners: warns about a large or old queue (FR-VOL-015) |  | `frontend/apps/volunteer/shared/shared` |
| TC-VOL-456 | The volunteer offline database name: is explicit and differs from the judge app and from the package default |  | `frontend/apps/volunteer/shared/storage` |
| TC-VOL-457 | The volunteer offline database name: opens the storage under exactly that name |  | `frontend/apps/volunteer/shared/storage` |
| TC-VOL-458 | The volunteer offline database name: refuses a missing name (each case) instead of defaulting | Yes | `frontend/apps/volunteer/shared/storage` |
| TC-VOL-459 | The volunteer offline database name: refuses the package default name that both apps would share |  | `frontend/apps/volunteer/shared/storage` |
| TC-VOL-460 | The broadcast authorisation path: comes from the api-client, the only route that takes the bearer token |  | `frontend/apps/volunteer/shared/storage` |
| TC-VOL-461 | Shell cache: is named after the content, so a new build gets a new cache |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-462 | Shell cache: resolves the precache list against the scope without repeats |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-463 | Shell cache: removes only older shell caches, never other caches |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-464 | What the service worker answers: serves precached files from the cache |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-465 | What the service worker answers: serves the app shell for any page inside the scope |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-466 | What the service worker answers: never touches the API, sockets or other pages |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-467 | What the service worker answers: never answers writes |  | `frontend/apps/volunteer/sw-logic` |
| TC-VOL-468 | What the service worker answers: does not guess for files it did not precache |  | `frontend/apps/volunteer/sw-logic` |

## Judge app

Tests for the judge phone app: PIN sign-in, the rule that a judge sees only their own scores, weighted scoring inside the scale, the lock flow, unsent scores and realtime updates. They run in Node without a browser.

Table: Test cases in the Judge app area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-JUD-001 | The bearer token of a request: is read from the Authorization header |  | `frontend/apps/judge/api/api` |
| TC-JUD-002 | The 401 hook: fires once for a 401 on the token that is in use |  | `frontend/apps/judge/api/api` |
| TC-JUD-003 | The 401 hook: stays quiet for other statuses, for an old token and for a login that has no token |  | `frontend/apps/judge/api/api` |
| TC-JUD-004 | The judge gateway: calls the generated routes, with the token on every judge call and none on login |  | `frontend/apps/judge/api/api` |
| TC-JUD-005 | The judge gateway: sends no cookies and no idempotency key on the judge calls |  | `frontend/apps/judge/api/api` |
| TC-JUD-006 | The judge gateway: does not call the server without a token |  | `frontend/apps/judge/api/api` |
| TC-JUD-007 | The judge gateway: refuses to build a request from bad scores before sending anything |  | `frontend/apps/judge/api/api` |
| TC-JUD-008 | The judge gateway: reads the handle, the name and the assignment id from the login |  | `frontend/apps/judge/api/api` |
| TC-JUD-009 | The judge gateway: refuses a login without a usable assignment id |  | `frontend/apps/judge/api/api` |
| TC-JUD-010 | The judge gateway: refuses a login that carries anything beyond the handle and the assignment id |  | `frontend/apps/judge/api/api` |
| TC-JUD-011 | The judge gateway: reads the assignment id from the assignments too |  | `frontend/apps/judge/api/api` |
| TC-JUD-012 | The judge gateway: turns a lock-out into a rate-limit problem with the wait |  | `frontend/apps/judge/api/api` |
| TC-JUD-013 | The judge gateway: carries the revision of a locked round on the 409 |  | `frontend/apps/judge/api/api` |
| TC-JUD-014 | The judge gateway: builds from a plain fetch too |  | `frontend/apps/judge/api/api` |
| TC-JUD-015 | The forbidden keys: cover ranks, totals, other judges, progress and verification state |  | `frontend/apps/judge/blind` |
| TC-JUD-016 | A judge response that carries a forbidden key: is refused for (each case), for every forbidden key | Yes | `frontend/apps/judge/blind` |
| TC-JUD-017 | A judge response that carries a forbidden key: answers normally without the forbidden key, so the guard is not vacuous |  | `frontend/apps/judge/blind` |
| TC-JUD-018 | What reaches the stores, the device and the screen: is nothing from a leaking server, whichever store asks |  | `frontend/apps/judge/blind` |
| TC-JUD-019 | What reaches the stores, the device and the screen: is nothing on the screen either |  | `frontend/apps/judge/blind` |
| TC-JUD-020 | What reaches the stores, the device and the screen: is nothing from a damaged copy on the device |  | `frontend/apps/judge/blind` |
| TC-JUD-021 | What reaches the stores, the device and the screen: is nothing from a draft that was tampered with |  | `frontend/apps/judge/blind` |
| TC-JUD-022 | What reaches the stores, the device and the screen: keeps no rank, total or other judge in the cache or the queue of a normal session |  | `frontend/apps/judge/blind` |
| TC-JUD-023 | Login screen (SC-JDG-01): is where a signed-out judge lands, with labelled fields built for a numeric keypad |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-024 | Login screen (SC-JDG-01): shows one generic message after a failed sign in, whatever was wrong |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-025 | Login screen (SC-JDG-01): tells the judge to fill both fields without calling the server |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-026 | Login screen (SC-JDG-01): says how long to wait after the lock-out and disables the button |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-027 | Login screen (SC-JDG-01): gives the same lock-out text for a handle that does not exist |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-028 | Login screen (SC-JDG-01): welcomes a judge whose session ended back with the handle filled in and the work kept |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-029 | Login screen (SC-JDG-01): sends a signed-in judge away from the login screen |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-030 | Privacy notice (FR-SET-007): comes first on the first sign in and nothing else can be opened before it is read |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-031 | Privacy notice (FR-SET-007): shows the text from the server and accepts it once |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-032 | Privacy notice (FR-SET-007): falls back to the copy saved on the device |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-033 | Privacy notice (FR-SET-007): shows an error and a way to retry when no copy exists |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-034 | Privacy notice (FR-SET-007): cannot be acknowledged while the notice is blank |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-035 | Privacy notice (FR-SET-007): is remembered per judge and event |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-036 | Account screen: shows only the judge own identity and the event, with a sign out button |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-037 | Unknown pages: say so and lead back to the rounds |  | `frontend/apps/judge/features/auth/auth.view` |
| TC-JUD-038 | Route guards: let a signed-out judge see the login screen only |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-039 | Route guards: send a signed-in judge away from the login screen |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-040 | Route guards: let an expired judge sign in again, and read and score what is saved on the device |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-041 | Route guards: show the privacy notice before anything else on the first sign-in |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-042 | Route guards: let an acknowledged judge reach every screen |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-043 | Route guards: recognise only the route names of this app |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-044 | The redirect after sign-in: only follows paths inside the app |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-045 | The PIN and handle fields: keep digits only and stop at six |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-046 | The PIN and handle fields: know when the PIN is complete |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-047 | The PIN and handle fields: show the handle in capitals without spaces |  | `frontend/apps/judge/features/auth/guards` |
| TC-JUD-048 | The event of a judge token: is read from the judge:event ability |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-049 | The event of a judge token: is missing when the ability is anything else |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-050 | Session expiry: is expired without a token or after the expiry time |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-051 | Signing in: binds the session to the handle and the event, and keeps the token in memory and the owner store |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-052 | Signing in: sends the handle trimmed and the PIN as typed, and never keeps the PIN |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-053 | Signing in: keeps the assignment id of the login with the session |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-054 | Signing in: remembers a new assignment id when the server names another |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-055 | Signing in: refuses a token that names no event |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-056 | Failed sign-ins: say the same thing for a wrong PIN and for a handle that does not exist |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-057 | Failed sign-ins: lock out after five failures with the same answer for a real and an unknown handle |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-058 | Failed sign-ins: asks for six digits before anything is sent |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-059 | The sign-in store: keeps the lock-out time and shows no error text that hints at the handle |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-060 | The sign-in store: goes to expired, not signed out, when the server ends the session |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-061 | Restoring a session: signs a judge back in from the owner store while the token is valid |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-062 | Restoring a session: marks it expired, with the drafts left alone, once the token has run out |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-063 | Restoring a session: starts signed out when nothing is stored |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-064 | Signing out: revokes the token, clears the memory and the stored session, and leaves the queue alone |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-065 | Signing out: still signs out on this device when the server cannot be reached |  | `frontend/apps/judge/features/auth/session` |
| TC-JUD-066 | Session vault: keeps a valid session and reads it back |  | `frontend/apps/judge/features/auth/vault` |
| TC-JUD-067 | Session vault: treats a session saved before the assignment id was required as signed out, and removes it |  | `frontend/apps/judge/features/auth/vault` |
| TC-JUD-068 | Session vault: removes a session record that is not an object of the right shape |  | `frontend/apps/judge/features/auth/vault` |
| TC-JUD-069 | Session vault: removes a session that names a different owner than the slot it sits in |  | `frontend/apps/judge/features/auth/vault` |
| TC-JUD-070 | Session vault: does not touch the data of other judges |  | `frontend/apps/judge/features/auth/vault` |
| TC-JUD-071 | Queue screen (SC-JDG, OFF): says nothing is waiting when everything was sent |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-072 | Queue screen (SC-JDG, OFF): makes Send now the main action while scores are waiting |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-073 | Queue screen (SC-JDG, OFF): lists queued scores with a Queued badge while the device is offline |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-074 | Queue screen (SC-JDG, OFF): disables Send now while offline |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-075 | Queue screen (SC-JDG, OFF): shows a rejected batch as Needs fix with the server reason |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-076 | Queue screen (SC-JDG, OFF): shows an item that failed and will be tried again |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-077 | Queue screen (SC-JDG, OFF): moves sent work to its own list |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-078 | Queue screen (SC-JDG, OFF): explains that sending is paused once the session ended |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-079 | Queue screen (SC-JDG, OFF): does not nag a signed-out judge on the login screen |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-080 | Queue screen (SC-JDG, OFF): can discard or retry through the outbox of the signed-in judge only |  | `frontend/apps/judge/features/outbox/outbox.view` |
| TC-JUD-081 | Queue rows: describe a score batch and a lock in plain words |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-082 | Queue rows: put unsent work first, oldest first, and sent work last, newest first |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-083 | Queue rows: show the reason and the category of an item that needs a fix |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-084 | Queue rows: let a transient failure be retried, but never a refused one |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-085 | Queue rows: keep the retry time of an item that failed and will be tried again |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-086 | Queue rows: do not allow discarding what is being sent or was sent |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-087 | Queue rows: survive a payload that cannot be read |  | `frontend/apps/judge/features/outbox/queueRows` |
| TC-JUD-088 | Row pill: maps (each case) to (each case) | Yes | `frontend/apps/judge/features/outbox/rowPill` |
| TC-JUD-089 | Sending scores: puts the scores of the revision with exact numbers, without an idempotency key |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-090 | Sending scores: needs a fix when the saved batch cannot be read, without calling the server |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-091 | Sending a lock: posts the lock for the round and reports the revision it locked |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-092 | Sending a lock: does not send anything that belongs to the other app |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-093 | What a failure means for the queue: pauses on 401 and keeps the item |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-094 | What a failure means for the queue: stops on 409 round-locked with the revision that is locked, and says why |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-095 | What a failure means for the queue: stops on 422 with the server reason and the fields |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-096 | What a failure means for the queue: stops on 403 and 404 and names the category |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-097 | What a failure means for the queue: retries on 429 and 5xx, keeping the wait the server asked for |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-098 | What a failure means for the queue: retries when there is no connection, the request was cancelled or the answer is not understood |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-099 | What a failure means for the queue: needs a fix when the payload itself is wrong |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-100 | What a failure means for the queue: turns every thrown failure into a result instead of throwing |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-101 | What a failure means for the queue: reads the category back from the stored details |  | `frontend/apps/judge/features/outbox/transport` |
| TC-JUD-102 | The judge channel in the app: subscribes to the assignment named by the login |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-103 | The judge channel in the app: follows the assignment id of the assignments when it changes, and remembers it |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-104 | The judge channel in the app: keeps one subscription while the assignment id stays the same |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-105 | The judge channel in the app: does not move on a copy of the assignments saved on the device |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-106 | The judge channel in the app: catches up after a reconnect |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-107 | The judge channel in the app: closes the channel when the judge signs out |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-108 | The judge channel in the app: stops listening when the session ends and listens again after signing in |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-109 | The judge channel in the app: does not subscribe without a session |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-110 | The judge channel in the app: refreshes the rounds when COA reopens a round |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-111 | Live unlock notices through Echo: opens the private channel of the assignment from the login |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-112 | Live unlock notices through Echo: authorises the channel on the broadcasting path with the judge token |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-113 | Live unlock notices through Echo: shows the connection and refreshes at once when COA unlocks the judge |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-114 | Live unlock notices through Echo: catches up after the socket drops and comes back |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-115 | Live unlock notices through Echo: leaves the channel when the judge signs out |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-116 | Live unlock notices through Echo: moves to the new assignment channel when the server names another |  | `frontend/apps/judge/features/realtime/realtime.app` |
| TC-JUD-117 | The Echo connector for a judge: listens to the private channel of the judge assignment and passes any message on |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-118 | The Echo connector for a judge: reports state changes and reconnects |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-119 | The Echo connector for a judge: leaves the channel when stopped |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-120 | The Echo connector for a judge: says live updates are unavailable when Reverb is not configured |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-121 | The Echo connector for a judge: maps the Echo states to the four the app shows |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-122 | The lazy connector: connects once the code has loaded |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-123 | The lazy connector: never connects when it was stopped before the code loaded, and stops the link after |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-124 | The lazy connector: reports live updates as unavailable when the code cannot be loaded |  | `frontend/apps/judge/features/realtime/realtime` |
| TC-JUD-125 | Locking a round: walks editing, ready, confirming, locking and locked |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-126 | Locking a round: sends the last scores before the lock, in that order |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-127 | Locking a round: refuses to change scores once the lock is queued or confirmed |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-128 | Locking a round: locks while offline and sends the lock when the connection returns |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-129 | Locking a round: drops the local draft after the lock is confirmed |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-130 | A refused lock: reports the missing scores and lets the judge lock again once they are in |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-131 | A refused lock: sends the whole draft again when the lock is confirmed, so a discarded batch cannot leave a gap |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-132 | When someone else locks the round: marks the unsent scores as needing a fix and shows the round as locked |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-133 | A COA unlock: is noticed by the poll: a new revision opens with a copy of the old scores |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-134 | A COA unlock: sends later edits as the new revision and the second lock is revision two |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-135 | A COA unlock: carries only what differs from the reopened scores when a draft is older than the revision |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-136 | A COA unlock: drops unsent batches of the older revision so they cannot fail later |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-137 | Losing the sign-in: pauses sending, keeps the scores and resumes after signing in again |  | `frontend/apps/judge/features/rounds/lock.flow` |
| TC-JUD-138 | Lock flow state machine: starts editing and becomes ready when every score is in |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-139 | Lock flow state machine: goes ready, confirming, locking, locked on the happy path |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-140 | Lock flow state machine: refuses to review while scores are missing |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-141 | Lock flow state machine: keeps the confirmation open while scores stay complete and drops it when they do not |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-142 | Lock flow state machine: shows a queued lock as locking, with no way to review again |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-143 | Lock flow state machine: reports a refused lock as failed and lets the judge review it again |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-144 | Lock flow state machine: cannot review a failed lock until the missing scores are in |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-145 | Lock flow state machine: reopens for editing after a COA unlock |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-146 | Lock flow state machine: is not moved by a review request once locked |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-147 | Lock flow state machine: derives the flow from the evidence and the review flag |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-148 | Lock phase from the evidence on this device: is open with no lock and an unlocked server |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-149 | Lock phase from the evidence on this device: is locked when the server says so |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-150 | Lock phase from the evidence on this device: is locking while the lock waits to be sent, whatever the retry state |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-151 | Lock phase from the evidence on this device: is a failed lock when the server refused it |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-152 | Lock phase from the evidence on this device: trusts a lock that was sent after the last server read |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-153 | Lock phase from the evidence on this device: trusts a server read made after the lock was sent, so a COA unlock shows |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-154 | Lock phase from the evidence on this device: allows editing only while open or after a refused lock |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-155 | Queue evidence for a round: picks the latest lock item of the round and ignores other rounds |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-156 | Queue evidence for a round: counts the unsent score batches of a round |  | `frontend/apps/judge/features/rounds/lockFlow` |
| TC-JUD-157 | The round model: puts entries in order of performance and keeps exact integers |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-158 | The round model: carries the lock time as a Manila ISO string |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-159 | The round model: refuses a scale or a weight that is not exact |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-160 | The saved scores model: reads values as thousandths keyed by entry and criterion |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-161 | The saved scores model: refuses a value that is not a whole number of thousandths |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-162 | The rounds model: orders rounds by sequence |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-163 | Progress through a round: counts what is scored per entry and in the round, from the judge own values only |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-164 | Progress through a round: is complete only when every entry has every criterion |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-165 | Progress through a round: is never complete for a round without entries or criteria |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-166 | Progress through a round: ignores values of entries and criteria that are not in the round |  | `frontend/apps/judge/features/rounds/model` |
| TC-JUD-167 | The rounds list when the judge changes while it loads: applies a normal response |  | `frontend/apps/judge/features/rounds/ownerSwitch` |
| TC-JUD-168 | The rounds list when the judge changes while it loads: drops the late answer and keeps the new judge list when (each case) | Yes | `frontend/apps/judge/features/rounds/ownerSwitch` |
| TC-JUD-169 | The rounds list when the judge changes while it loads: does not announce a reopened round to the new judge because of a late answer |  | `frontend/apps/judge/features/rounds/ownerSwitch` |
| TC-JUD-170 | The rounds list when the judge changes while it loads: does not show the failure of the first judge to the next one |  | `frontend/apps/judge/features/rounds/ownerSwitch` |
| TC-JUD-171 | The rounds list when the judge changes while it loads: does not turn the new judge list into an error when nothing had loaded yet |  | `frontend/apps/judge/features/rounds/ownerSwitch` |
| TC-JUD-172 | Rounds screen (SC-JDG-02): lists the judged rounds of the one event with their lock state |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-173 | Rounds screen (SC-JDG-02): shows the connection and the sync state in the header |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-174 | Rounds screen (SC-JDG-02): opens on the one round when only one exists, unless the list was asked for |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-175 | Rounds screen (SC-JDG-02): says when the list is the copy saved on the device |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-176 | Rounds screen (SC-JDG-02): explains an empty event |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-177 | Rounds screen (SC-JDG-02): explains a failure and offers another try |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-178 | Entry list of a round (SC-JDG-03): shows the entries in order of performance with the judge own progress only |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-179 | Entry list of a round (SC-JDG-03): starts every entry as not started |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-180 | Entry list of a round (SC-JDG-03): says when the round is the copy saved on the device |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-181 | Entry list of a round (SC-JDG-03): shows a loading card until the round is there |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-182 | Entry list of a round (SC-JDG-03): shows an error when the round cannot be loaded |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-183 | Entry list of a round (SC-JDG-03): shows the locked state and the way to the locked scores |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-184 | Entry list of a round (SC-JDG-03): names the queued lock when the device is offline |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-185 | Score entry (SC-JDG-04): shows the position, the criteria with weights, a stepper each and the running total |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-186 | Score entry (SC-JDG-04): shows a running total while criteria are missing |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-187 | Score entry (SC-JDG-04): links to the neighbours and ends with the review |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-188 | Score entry (SC-JDG-04): disables every stepper once the round is locked |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-189 | Score entry (SC-JDG-04): leaves the steppers on while the round is open |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-190 | Score entry (SC-JDG-04): says when the entry is not part of the round |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-191 | Score entry (SC-JDG-04): works at 360 px: one column and no fixed pixel widths |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-192 | The real maximum of a round: scores against 100 with no notice when the weights add up to 100 |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-193 | The real maximum of a round: scores against 90 and says so when the weights add up to 90 |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-194 | The real maximum of a round: scores against 110 and says so when the weights add up to 110 |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-195 | Score entry for screen readers: names each score once, from its visible label |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-196 | Score entry for screen readers: announces only the total value politely |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-197 | Score entry for screen readers: keeps one save line by the total and no waiting banner while online |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-198 | Score entry for screen readers: leaves a failing send to the header pill alone on the score sheet |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-199 | Score entry for screen readers: keeps the failing-send banner with Send now off the score sheet only |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-200 | Score entry for screen readers: heads the sheet with the bib and team name, then the position |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-201 | Score entry for screen readers: keeps the saved-copy notice off the score sheet |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-202 | Score entry for screen readers: sets each criterion as one row with its weight beside the name |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-203 | Review and lock (SC-JDG-05, SC-JDG-06): lists every score, the totals and what is missing, and keeps the lock button off |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-204 | Review and lock (SC-JDG-05, SC-JDG-06): says there is nothing to lock when the round has no entries |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-205 | Review and lock (SC-JDG-05, SC-JDG-06): turns the lock button on when every score is in |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-206 | Review and lock (SC-JDG-05, SC-JDG-06): opens a confirmation that spells out what a lock means |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-207 | Review and lock (SC-JDG-05, SC-JDG-06): keeps the confirmation closed until the judge asks for it |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-208 | Review and lock (SC-JDG-05, SC-JDG-06): shows the locked scores read-only |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-209 | Review and lock (SC-JDG-05, SC-JDG-06): shows a refused lock with the reason and a way to lock again |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-210 | Review and lock (SC-JDG-05, SC-JDG-06): names the heading after the flow |  | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-211 | Every judge screen: has one h1, a main landmark, a skip link and a labelled nav (each case) | Yes | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-212 | Every judge screen: never shows a rank, a standing or another judge (each case) | Yes | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-213 | Every judge screen: keeps tap targets and text sizes fit for a phone (each case) | Yes | `frontend/apps/judge/features/rounds/rounds.view` |
| TC-JUD-214 | Opening a round: reads entries in performance order, criteria in hundredths and the scale in thousandths |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-215 | Opening a round: fails with a plain message when the scoring setup is unusable |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-216 | Entering scores: saves a draft on this device at once and sends it after a short pause |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-217 | Entering scores: sends one request for a burst of changes |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-218 | Entering scores: computes the running weighted total from the judge own scores only |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-219 | Entering scores: refuses a score that is off the step, out of range or unknown, and sends nothing |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-220 | Entering scores: keeps the draft when the device is offline and sends it when the connection returns |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-221 | Entering scores: resumes an unsent draft after a restart of the app |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-222 | Who the scores belong to: keeps the queue of one judge and event away from another owner |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-223 | Who the scores belong to: does not carry the session of one judge to the next |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-224 | Opening the same round again: refreshes from the server at most once every ten seconds |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-225 | Opening the same round again: keeps a score typed while the server answer was on its way |  | `frontend/apps/judge/features/rounds/scoring.flow` |
| TC-JUD-226 | Queued score batches: are sorted by entry and criterion and carry thousandths |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-227 | Queued score batches: are split below the server limit of 500 scores |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-228 | Queued score batches: ignore keys that are not an entry and a criterion |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-229 | Queued score batches: become the exact request body |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-230 | Queued score batches: are refused when the stored payload has an unexpected shape |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-231 | Queued locks: name the round and the revision, and nothing else |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-232 | Coalescing: keeps one open batch per round, revision and chunk, and one lock per round |  | `frontend/apps/judge/features/scoring/payload` |
| TC-JUD-233 | Exact thousandths: reads decimals without float drift |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-234 | Exact thousandths: refuses what is not a whole number of thousandths |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-235 | Scale: is built from the server numbers in integer thousandths |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-236 | Scale: is refused when it cannot be used |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-237 | Score text: parses (each case) as (each case) thousandths | Yes | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-238 | Score text: refuses (each case) as (each case) | Yes | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-239 | Score validation matrix: (each case) | Yes | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-240 | Score validation matrix: checks range before step, like the server |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-241 | Score validation matrix: counts steps from the minimum with integers only |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-242 | Formatting: shows as many decimals as the scale needs |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-243 | Formatting: describes the scale and each issue in plain words |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-244 | Formatting: hands the stepper exact rules |  | `frontend/apps/judge/features/scoring/scale` |
| TC-JUD-245 | Weights: are read as exact hundredths |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-246 | Weights: are refused when they are not |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-247 | Weighted total: reproduces the wireframe example: 9.0, 8.5 and 8.5 give 86.5 |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-248 | Weighted total: is 100 for the top mark everywhere and 0 for the bottom mark |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-249 | Weighted total: is a running total while criteria are still missing |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-250 | Weighted total: is zero when nothing is scored and never complete without criteria |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-251 | Weighted total: rounds half up on one decimal, exactly |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-252 | Weighted total: never drifts with weights that do not divide evenly |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-253 | Weighted total: divides by the scale maximum, not by a fixed ten |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-254 | The real maximum: is what full marks reach when the weights are (each case) | Yes | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-255 | The real maximum: keeps a tenth when the weights do not end in a whole point |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-256 | The real maximum: does not warn about a round with no criteria |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-257 | Rounding helpers: rounds half up for non-negative integers |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-258 | Rounding helpers: formats tenths |  | `frontend/apps/judge/features/scoring/weighted` |
| TC-JUD-259 | Judge chrome states: shows one sync pill with a link to the queue and the live state |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-260 | Judge chrome states: says the scores are saved while offline with items waiting |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-261 | Judge chrome states: marks the wordmark with the judge app label on top level screens |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-262 | Judge chrome states: shows a progress dot per PIN digit on the sign-in screen |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-263 | Judge chrome states: keeps the lock-out wording generic |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-264 | Judge chrome states: states the scale once and the weight of every criterion once |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-265 | Judge chrome states: shows the saved on this device state once a score is entered |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-266 | Judge chrome states: states what a lock does and who can undo it |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-267 | Judge chrome states: shows a locked round as read-only rows with a locked notice |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-268 | Judge chrome states: shows a designed empty state on the queue |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-269 | Judge chrome states: shows a designed empty state for a judge without rounds |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-270 | Judge chrome states: lists open and locked rounds as lane rows |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-271 | Judge chrome states: uses a branded not found screen |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-272 | Install prompt: stays hidden until the browser offers an install |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-273 | Install prompt: captures the browser event and installs on request |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-274 | Install prompt: offers the install as a compact row on Account only |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-275 | Install prompt: stays hidden after the judge says not now |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-276 | Install prompt: links the judge icons through the app base path |  | `frontend/apps/judge/shared/chrome/states.view` |
| TC-JUD-277 | Reading through the cache: reads from the network and keeps a copy for the next time |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-278 | Reading through the cache: falls back to the copy on the device when offline |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-279 | Reading through the cache: says nothing is saved when offline with no copy |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-280 | Reading through the cache: treats a copy saved by an older build as nothing saved, and removes it |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-281 | Reading through the cache: removes an older copy of the assignments when the server cannot be reached either |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-282 | Reading through the cache: drops scores and round copies that no longer match their shape |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-283 | Reading through the cache: uses the copy when the server is down, but not when the round is gone or forbidden |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-284 | Reading through the cache: keeps the cache of one judge apart from another |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-285 | Reading through the cache: reads the saved scores as exact thousandths |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-286 | The draft store: keeps a draft per round and judge |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-287 | The draft store: drops a stored draft that does not look like one |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-288 | The draft store: starts an empty draft at the revision the server names |  | `frontend/apps/judge/shared/repository` |
| TC-JUD-289 | Formatting: writes plurals, sizes, durations and ages in plain words |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-290 | Failure messages: are fixed words, never the server text |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-291 | Failure messages: show the first field error of a validation problem, trimmed and capped |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-292 | Failure messages: say how long to wait after a rate limit |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-293 | Failure messages: keep the work safe in the wording of a server fault |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-294 | Banners: show nothing when all is well |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-295 | Banners: tell a signed-out judge the scores are safe and offer to sign in |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-296 | Banners: say when offline and when items wait or need a fix |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-297 | Banners: leave waiting scores to the sync pill while online and sending works |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-298 | Banners: explain waiting scores again once sending fails, with Send now |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-299 | Banners: warn about a large or stale queue and about a new version |  | `frontend/apps/judge/shared/shared` |
| TC-JUD-300 | Sync status: says all sent when nothing waits |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-301 | Sync status: says queued with a count while scores wait |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-302 | Sync status: says the scores are saved when offline with items waiting |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-303 | Sync status: says all sent when offline with nothing waiting |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-304 | Sync status: says sending while the engine runs |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-305 | Sync status: says failed with a retry note |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-306 | Sync status: says signed out when sending is paused |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-307 | Sync status: puts items that need a fix first |  | `frontend/apps/judge/shared/syncStatus` |
| TC-JUD-308 | Route failure: remembers the screen that could not load and retries it |  | `frontend/apps/judge/shared/useRouteFailure` |
| TC-JUD-309 | Route failure: clears the failure after a later successful navigation |  | `frontend/apps/judge/shared/useRouteFailure` |
| TC-JUD-310 | The service worker shell: precaches each file once, under the judge scope |  | `frontend/apps/judge/sw-logic` |
| TC-JUD-311 | The service worker shell: names the cache after the files and their revisions, apart from the volunteer app |  | `frontend/apps/judge/sw-logic` |
| TC-JUD-312 | The service worker shell: serves precached files and navigations inside the scope from the shell |  | `frontend/apps/judge/sw-logic` |
| TC-JUD-313 | The service worker shell: leaves the API, other apps, other origins and writes alone |  | `frontend/apps/judge/sw-logic` |
| TC-JUD-314 | The service worker shell: removes only the stale caches of this app |  | `frontend/apps/judge/sw-logic` |

## API client package

Tests for the shared code both apps use to talk to the server: the endpoints, the response schemas, the error documents, idempotency keys, pagination and time formats.

Table: Test cases in the API client package area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-APC-001 | Assignment_id at the two paths that carry it: is read from the login response as judge.assignment_id |  | `frontend/packages/api-client/assignmentId` |
| TC-APC-002 | Assignment_id at the two paths that carry it: is read from the assignments as a top-level field |  | `frontend/packages/api-client/assignmentId` |
| TC-APC-003 | Assignment_id at the two paths that carry it: is required on both |  | `frontend/packages/api-client/assignmentId` |
| TC-APC-004 | Assignment_id at the two paths that carry it: must be a positive integer |  | `frontend/packages/api-client/assignmentId` |
| TC-APC-005 | Assignment_id anywhere else is a leak: rejects assignment_id on (each case) | Yes | `frontend/packages/api-client/assignmentId` |
| TC-APC-006 | Assignment_id anywhere else is a leak: rejects it through the client on each judge read and write |  | `frontend/packages/api-client/assignmentId` |
| TC-APC-007 | Assignment_id anywhere else is a leak: keeps the other login-response paths guarded as before |  | `frontend/packages/api-client/assignmentId` |
| TC-APC-008 | The broadcasting auth path: is an absolute path on the same origin |  | `frontend/packages/api-client/broadcasting` |
| TC-APC-009 | The broadcasting auth path: has no query, fragment or trailing slash, so it matches the framework route exactly |  | `frontend/packages/api-client/broadcasting` |
| TC-APC-010 | Raw score conversion: (each case) -> (each case) | Yes | `frontend/packages/api-client/builders` |
| TC-APC-011 | Raw score conversion: treats (each case) as no score | Yes | `frontend/packages/api-client/builders` |
| TC-APC-012 | Raw score conversion: rejects (each case) | Yes | `frontend/packages/api-client/builders` |
| TC-APC-013 | Raw score conversion: converts exactly to thousandths and back |  | `frontend/packages/api-client/builders` |
| TC-APC-014 | Raw score conversion: requires a value for a judge score |  | `frontend/packages/api-client/builders` |
| TC-APC-015 | NormalizeRemarks: trims and turns blank into null |  | `frontend/packages/api-client/builders` |
| TC-APC-016 | BuildNewResultPayload: builds the documented create body |  | `frontend/packages/api-client/builders` |
| TC-APC-017 | BuildNewResultPayload: serialises raw scores as exact JSON numbers |  | `frontend/packages/api-client/builders` |
| TC-APC-018 | BuildNewResultPayload: sends a round result with its round id and no client time |  | `frontend/packages/api-client/builders` |
| TC-APC-019 | BuildNewResultPayload: sends null remarks for blank remarks |  | `frontend/packages/api-client/builders` |
| TC-APC-020 | BuildNewResultPayload: rejects (each case) | Yes | `frontend/packages/api-client/builders` |
| TC-APC-021 | BuildNewResultPayload: accepts 2000 characters counted as code points |  | `frontend/packages/api-client/builders` |
| TC-APC-022 | BuildNewResultPayload: accepts the 500 entry limit and refuses 501 |  | `frontend/packages/api-client/builders` |
| TC-APC-023 | BuildEditResultPayload: adds the expected version number and has no round id |  | `frontend/packages/api-client/builders` |
| TC-APC-024 | BuildEditResultPayload: requires an expected version of at least 1 |  | `frontend/packages/api-client/builders` |
| TC-APC-025 | BuildForfeitPayload: trims the reason |  | `frontend/packages/api-client/builders` |
| TC-APC-026 | BuildForfeitPayload: rejects a reason that is (each case) | Yes | `frontend/packages/api-client/builders` |
| TC-APC-027 | BuildJudgeScoresPayload: builds the documented body with numeric values |  | `frontend/packages/api-client/builders` |
| TC-APC-028 | BuildJudgeScoresPayload: rejects (each case) | Yes | `frontend/packages/api-client/builders` |
| TC-APC-029 | Login and password builders: trims the username and handle but never the secrets |  | `frontend/packages/api-client/builders` |
| TC-APC-030 | Login and password builders: refuses the PIN "(each case)" before it can count as a failed attempt | Yes | `frontend/packages/api-client/builders` |
| TC-APC-031 | Login and password builders: refuses empty credentials |  | `frontend/packages/api-client/builders` |
| TC-APC-032 | SubmitResult: defaults the Idempotency-Key to the client uuid so a retry reuses it |  | `frontend/packages/api-client/client` |
| TC-APC-033 | SubmitResult: lets the caller pick another key |  | `frontend/packages/api-client/client` |
| TC-APC-034 | SubmitResult: sends the documented body |  | `frontend/packages/api-client/client` |
| TC-APC-035 | SubmitResult: strips fields the schema does not know before sending an outbox payload |  | `frontend/packages/api-client/client` |
| TC-APC-036 | SubmitResult: refuses a corrupt outbox payload without a request |  | `frontend/packages/api-client/client` |
| TC-APC-037 | SubmitResult: refuses an event id that is not a positive integer |  | `frontend/packages/api-client/client` |
| TC-APC-038 | Forfeit reports: generates a fresh key per call when none is given and keeps a given one |  | `frontend/packages/api-client/client` |
| TC-APC-039 | Photos: accepts exactly the largest allowed photo |  | `frontend/packages/api-client/client` |
| TC-APC-040 | Photos: accepts a jpeg type with a charset suffix |  | `frontend/packages/api-client/client` |
| TC-APC-041 | History: encodes the since moment with the +08:00 offset |  | `frontend/packages/api-client/client` |
| TC-APC-042 | History: passes the limit and the cursor |  | `frontend/packages/api-client/client` |
| TC-APC-043 | History: sends no query for no filter |  | `frontend/packages/api-client/client` |
| TC-APC-044 | History: refuses a limit or cursor that is (each case) before any request | Yes | `frontend/packages/api-client/client` |
| TC-APC-045 | History: follows the cursor through every page |  | `frontend/packages/api-client/client` |
| TC-APC-046 | ChangesSince: walks the pages with since and the cursor and dedupes by id |  | `frontend/packages/api-client/client` |
| TC-APC-047 | ChangesSince: reports an incomplete catch-up when the page limit is reached |  | `frontend/packages/api-client/client` |
| TC-APC-048 | ChangesSince: has no latest moment when nothing changed |  | `frontend/packages/api-client/client` |
| TC-APC-049 | Assignments: asks for the (each case) bucket | Yes | `frontend/packages/api-client/client` |
| TC-APC-050 | Assignments: sends no query without a bucket and returns an empty list |  | `frontend/packages/api-client/client` |
| TC-APC-051 | Judge calls: sends no Idempotency-Key unless the caller gives one, and then sends it |  | `frontend/packages/api-client/client` |
| TC-APC-052 | Judge calls: sends the scores as exact JSON numbers and returns the own scores of the revision |  | `frontend/packages/api-client/client` |
| TC-APC-053 | Judge calls: returns the lock with its revision and Manila time |  | `frontend/packages/api-client/client` |
| TC-APC-054 | Judge calls: treats an empty body from a score save or a lock as a shape error |  | `frontend/packages/api-client/client` |
| TC-APC-055 | Judge calls: exposes the revision of a round that is locked for the judge |  | `frontend/packages/api-client/client` |
| TC-APC-056 | Judge calls: names the missing scores when a lock is refused with a 422 |  | `frontend/packages/api-client/client` |
| TC-APC-057 | Judge calls: names the score that is off the scale |  | `frontend/packages/api-client/client` |
| TC-APC-058 | Judge calls: accepts 500 scores in one request and refuses 501 before any request |  | `frontend/packages/api-client/client` |
| TC-APC-059 | Judge calls: refuses a score payload the scale could not allow |  | `frontend/packages/api-client/client` |
| TC-APC-060 | Judge calls: turns a lockout at login into a rate limit with the seconds to wait |  | `frontend/packages/api-client/client` |
| TC-APC-061 | Judge calls: turns a wrong PIN and an unknown handle into the same 401 |  | `frontend/packages/api-client/client` |
| TC-APC-062 | Judge calls: rejects a (each case) response that carries a forbidden field | Yes | `frontend/packages/api-client/client` |
| TC-APC-063 | Judge calls: strips a harmless unknown field from a round |  | `frontend/packages/api-client/client` |
| TC-APC-064 | Judge calls: refuses a round id that is not a positive integer |  | `frontend/packages/api-client/client` |
| TC-APC-065 | Public calls: sends no Authorization header on the public routes even when a token is held |  | `frontend/packages/api-client/client` |
| TC-APC-066 | The profile of a judge: reads /me for a judge token |  | `frontend/packages/api-client/client` |
| TC-APC-067 | Calls the route with the right method, path and credentials |  | `frontend/packages/api-client/endpoints` |
| TC-APC-068 | Sends the body kind the API expects |  | `frontend/packages/api-client/endpoints` |
| TC-APC-069 | Uses the key it is given and reuses it on a retry |  | `frontend/packages/api-client/endpoints` |
| TC-APC-070 | Accepts the replayed 200 as the same result |  | `frontend/packages/api-client/endpoints` |
| TC-APC-071 | Refuses a key that is not a UUID v4 before any request |  | `frontend/packages/api-client/endpoints` |
| TC-APC-072 | Failures: turns a 422 into a validation failure with its field errors |  | `frontend/packages/api-client/endpoints` |
| TC-APC-073 | Failures: turns a 401 into an unauthenticated error |  | `frontend/packages/api-client/endpoints` |
| TC-APC-074 | Failures: turns a 403 into a forbidden error |  | `frontend/packages/api-client/endpoints` |
| TC-APC-075 | Failures: turns a 404 into a not-found error |  | `frontend/packages/api-client/endpoints` |
| TC-APC-076 | Failures: turns a 409 into a version conflict that carries the current state |  | `frontend/packages/api-client/endpoints` |
| TC-APC-077 | Failures: retries a 409 only when the server says the request is still being processed |  | `frontend/packages/api-client/endpoints` |
| TC-APC-078 | Failures: turns a 409 round-locked into a round-locked error with its revision |  | `frontend/packages/api-client/endpoints` |
| TC-APC-079 | Failures: turns a 413 into a payload-too-large error |  | `frontend/packages/api-client/endpoints` |
| TC-APC-080 | Failures: turns a 415 into an unsupported-media-type error |  | `frontend/packages/api-client/endpoints` |
| TC-APC-081 | Failures: turns a 422 key reuse into its own error, not a validation failure |  | `frontend/packages/api-client/endpoints` |
| TC-APC-082 | Failures: turns a 429 into a rate-limited error with the Retry-After seconds |  | `frontend/packages/api-client/endpoints` |
| TC-APC-083 | Failures: turns a 500 into a retryable server error with its request id |  | `frontend/packages/api-client/endpoints` |
| TC-APC-084 | Failures: turns a lost connection into a NetworkError |  | `frontend/packages/api-client/endpoints` |
| TC-APC-085 | Failures: turns malformed JSON into a shape error |  | `frontend/packages/api-client/endpoints` |
| TC-APC-086 | Failures: turns an abort into RequestAbortedError |  | `frontend/packages/api-client/endpoints` |
| TC-APC-087 | ProblemError: carries the problem document members |  | `frontend/packages/api-client/errors` |
| TC-APC-088 | ProblemError: falls back to the title for the message when the detail is empty |  | `frontend/packages/api-client/errors` |
| TC-APC-089 | ProblemError: defaults errors, extensions and retry-after |  | `frontend/packages/api-client/errors` |
| TC-APC-090 | ProblemError: derives the slug from the status for a document without a known type |  | `frontend/packages/api-client/errors` |
| TC-APC-091 | ProblemError: reads the slug whatever the base URL of the type is |  | `frontend/packages/api-client/errors` |
| TC-APC-092 | ProblemError: serialises to plain data |  | `frontend/packages/api-client/errors` |
| TC-APC-093 | Classification helpers: recognises each problem type by status and slug |  | `frontend/packages/api-client/errors` |
| TC-APC-094 | Classification helpers: keeps the two 409 and the two 422 problems apart |  | `frontend/packages/api-client/errors` |
| TC-APC-095 | Classification helpers: never matches a value that is not a ProblemError |  | `frontend/packages/api-client/errors` |
| TC-APC-096 | Classification helpers: recognises the documented 403 reasons |  | `frontend/packages/api-client/errors` |
| TC-APC-097 | Classification helpers: lists the four failure classes as api failures |  | `frontend/packages/api-client/errors` |
| TC-APC-098 | IsRetryable: status (each case) -> (each case) | Yes | `frontend/packages/api-client/errors` |
| TC-APC-099 | IsRetryable: retries a network failure and a timeout |  | `frontend/packages/api-client/errors` |
| TC-APC-100 | IsRetryable: does not retry an abort, a bad shape, a bad payload or a foreign error |  | `frontend/packages/api-client/errors` |
| TC-APC-101 | The retryable flag: honours retryable=(each case) on a 409 | Yes | `frontend/packages/api-client/errors` |
| TC-APC-102 | The retryable flag: does not retry a 409 without the flag or with a flag that is not a boolean |  | `frontend/packages/api-client/errors` |
| TC-APC-103 | The retryable flag: leaves the other statuses to the status table |  | `frontend/packages/api-client/errors` |
| TC-APC-104 | The retryable flag: is part of the JSON form |  | `frontend/packages/api-client/errors` |
| TC-APC-105 | VersionConflictCurrent: reads the current version and state of a 409 |  | `frontend/packages/api-client/errors` |
| TC-APC-106 | VersionConflictCurrent: returns null when current is (each case) | Yes | `frontend/packages/api-client/errors` |
| TC-APC-107 | RoundLockedRevision: reads the revision of a locked round |  | `frontend/packages/api-client/errors` |
| TC-APC-108 | RoundLockedRevision: is null without a revision and for other errors |  | `frontend/packages/api-client/errors` |
| TC-APC-109 | The other error classes: names the endpoint and the reason of a shape error without any value |  | `frontend/packages/api-client/errors` |
| TC-APC-110 | The other error classes: describes a shape error without issues by its reason |  | `frontend/packages/api-client/errors` |
| TC-APC-111 | The other error classes: carries the kind of a network error |  | `frontend/packages/api-client/errors` |
| TC-APC-112 | The other error classes: prefixes the field of a payload error |  | `frontend/packages/api-client/errors` |
| TC-APC-113 | Request building: sends the bearer token and the fixed request options on a read |  | `frontend/packages/api-client/http` |
| TC-APC-114 | Request building: sends JSON bodies with a JSON content type |  | `frontend/packages/api-client/http` |
| TC-APC-115 | Request building: sends photos as multipart without setting the content type |  | `frontend/packages/api-client/http` |
| TC-APC-116 | Request building: names a webp photo accordingly |  | `frontend/packages/api-client/http` |
| TC-APC-117 | Request building: prefixes the base URL |  | `frontend/packages/api-client/http` |
| TC-APC-118 | Request building: sends no bearer token to the login routes even when one is held |  | `frontend/packages/api-client/http` |
| TC-APC-119 | Request building: keeps the held token when a login fails |  | `frontend/packages/api-client/http` |
| TC-APC-120 | The session: fails locally with a 401 and sends nothing when the token is (each case) | Yes | `frontend/packages/api-client/http` |
| TC-APC-121 | The session: clears the token on a 401 from the server |  | `frontend/packages/api-client/http` |
| TC-APC-122 | The session: keeps a newer token when a late 401 answers an older request |  | `frontend/packages/api-client/http` |
| TC-APC-123 | The session: keeps the token on every other failure |  | `frontend/packages/api-client/http` |
| TC-APC-124 | The session: clears the token on a 401 that is not a problem document |  | `frontend/packages/api-client/http` |
| TC-APC-125 | Failures: turns a network failure into a retryable NetworkError |  | `frontend/packages/api-client/http` |
| TC-APC-126 | Failures: turns a non-JSON gateway page into a generic ProblemError without its body |  | `frontend/packages/api-client/http` |
| TC-APC-127 | Failures: reads Retry-After from a 503 maintenance response |  | `frontend/packages/api-client/http` |
| TC-APC-128 | Failures: reads an HTTP-date Retry-After against the injected clock |  | `frontend/packages/api-client/http` |
| TC-APC-129 | Failures: survives a problem content type with a body that is not JSON |  | `frontend/packages/api-client/http` |
| TC-APC-130 | Failures: reports malformed JSON on a success status as a shape error |  | `frontend/packages/api-client/http` |
| TC-APC-131 | Failures: reports an HTML success page, such as a captive portal, as a shape error |  | `frontend/packages/api-client/http` |
| TC-APC-132 | Failures: reports an empty success body where JSON is required |  | `frontend/packages/api-client/http` |
| TC-APC-133 | Failures: reports a body that does not match the schema with the failing path |  | `frontend/packages/api-client/http` |
| TC-APC-134 | Failures: accepts a 204 and a bodied 200 on the empty endpoints |  | `frontend/packages/api-client/http` |
| TC-APC-135 | Failures: refuses a photo download that is not an image |  | `frontend/packages/api-client/http` |
| TC-APC-136 | Failures: returns a photo download as a blob |  | `frontend/packages/api-client/http` |
| TC-APC-137 | Timeouts and aborts: times out a JSON call after the default timeout |  | `frontend/packages/api-client/http` |
| TC-APC-138 | Timeouts and aborts: allows an upload a longer timeout |  | `frontend/packages/api-client/http` |
| TC-APC-139 | Timeouts and aborts: takes a per-call timeout |  | `frontend/packages/api-client/http` |
| TC-APC-140 | Timeouts and aborts: takes the timeouts from the client options |  | `frontend/packages/api-client/http` |
| TC-APC-141 | Timeouts and aborts: clears the timer when the call finishes |  | `frontend/packages/api-client/http` |
| TC-APC-142 | Timeouts and aborts: clears the timer when the call fails |  | `frontend/packages/api-client/http` |
| TC-APC-143 | Timeouts and aborts: turns a caller abort into RequestAbortedError, not a network error |  | `frontend/packages/api-client/http` |
| TC-APC-144 | Timeouts and aborts: does not call fetch when the signal is already aborted |  | `frontend/packages/api-client/http` |
| TC-APC-145 | Timeouts and aborts: aborts the underlying request when the caller aborts |  | `frontend/packages/api-client/http` |
| TC-APC-146 | Timeouts and aborts: stops listening to the caller signal once the call is done |  | `frontend/packages/api-client/http` |
| TC-APC-147 | What an error may reveal: never carries the bearer token in its message, stack or JSON |  | `frontend/packages/api-client/http` |
| TC-APC-148 | What an error may reveal: never carries a submitted password or PIN |  | `frontend/packages/api-client/http` |
| TC-APC-149 | What an error may reveal: never puts the idempotency key or the result payload in an error |  | `frontend/packages/api-client/http` |
| TC-APC-150 | What an error may reveal: does not echo the server body of an unexpected success |  | `frontend/packages/api-client/http` |
| TC-APC-151 | NewIdempotencyKey: makes a UUID version 4 |  | `frontend/packages/api-client/idempotency` |
| TC-APC-152 | NewIdempotencyKey: does not repeat |  | `frontend/packages/api-client/idempotency` |
| TC-APC-153 | NewIdempotencyKey: sets the version and variant bits on any random input |  | `frontend/packages/api-client/idempotency` |
| TC-APC-154 | NewIdempotencyKey: does not mutate the bytes the random source returned |  | `frontend/packages/api-client/idempotency` |
| TC-APC-155 | IsUuidV4: (each case) -> (each case) | Yes | `frontend/packages/api-client/idempotency` |
| TC-APC-156 | IteratePages: follows the cursor until it is null |  | `frontend/packages/api-client/pagination` |
| TC-APC-157 | IteratePages: stops after max pages |  | `frontend/packages/api-client/pagination` |
| TC-APC-158 | IteratePages: stops when the server repeats a cursor |  | `frontend/packages/api-client/pagination` |
| TC-APC-159 | IteratePages: does not fetch when the signal is already aborted |  | `frontend/packages/api-client/pagination` |
| TC-APC-160 | IteratePages: stops between pages when the signal aborts |  | `frontend/packages/api-client/pagination` |
| TC-APC-161 | IteratePages: passes a fetch failure to the consumer |  | `frontend/packages/api-client/pagination` |
| TC-APC-162 | CollectPages: gathers every item and says it is complete |  | `frontend/packages/api-client/pagination` |
| TC-APC-163 | CollectPages: says it is incomplete when the page limit is hit |  | `frontend/packages/api-client/pagination` |
| TC-APC-164 | CollectPages: says it is incomplete when nothing was fetched |  | `frontend/packages/api-client/pagination` |
| TC-APC-165 | DedupeById: keeps the last occurrence in its latest position |  | `frontend/packages/api-client/pagination` |
| TC-APC-166 | DedupeById: returns an empty list for no input |  | `frontend/packages/api-client/pagination` |
| TC-APC-167 | ParseRetryAfter: reads delta seconds |  | `frontend/packages/api-client/problem` |
| TC-APC-168 | ParseRetryAfter: reads an HTTP date relative to now |  | `frontend/packages/api-client/problem` |
| TC-APC-169 | ParseRetryAfter: never returns a negative wait |  | `frontend/packages/api-client/problem` |
| TC-APC-170 | ParseRetryAfter: caps the wait at one day |  | `frontend/packages/api-client/problem` |
| TC-APC-171 | ParseRetryAfter: returns null for (each case) | Yes | `frontend/packages/api-client/problem` |
| TC-APC-172 | ProblemFromResponse: keeps the members of a problem document and the extra ones |  | `frontend/packages/api-client/problem` |
| TC-APC-173 | ProblemFromResponse: trusts the HTTP status over the status in the body |  | `frontend/packages/api-client/problem` |
| TC-APC-174 | ProblemFromResponse: prefers the Retry-After header and falls back to the retry_after member |  | `frontend/packages/api-client/problem` |
| TC-APC-175 | ProblemFromResponse: keeps the retryable flag of a conflict as a member |  | `frontend/packages/api-client/problem` |
| TC-APC-176 | ProblemFromResponse: keeps the field errors of a validation failure |  | `frontend/packages/api-client/problem` |
| TC-APC-177 | ProblemFromResponse: drops malformed field errors instead of failing |  | `frontend/packages/api-client/problem` |
| TC-APC-178 | ProblemFromResponse: builds a generic problem from a body that is (each case) | Yes | `frontend/packages/api-client/problem` |
| TC-APC-179 | ProblemFromResponse: titles a generic (each case) response as (each case) | Yes | `frontend/packages/api-client/problem` |
| TC-APC-180 | LocalUnauthenticated: is a 401 problem for the endpoint |  | `frontend/packages/api-client/problem` |
| TC-APC-181 | The exported routes: gives the apps the URLs of the generated routes |  | `frontend/packages/api-client/public` |
| TC-APC-182 | The exported routes: names the methods of the generated routes |  | `frontend/packages/api-client/public` |
| TC-APC-183 | The exported routes: keeps the unnamed broadcasting route as one constant |  | `frontend/packages/api-client/public` |
| TC-APC-184 | The exported routes: sends the channel authorisation to the constant with the bearer token |  | `frontend/packages/api-client/public` |
| TC-APC-185 | Health: reads ok |  | `frontend/packages/api-client/public` |
| TC-APC-186 | Health: reads degraded from a 503 that carries the same body |  | `frontend/packages/api-client/public` |
| TC-APC-187 | Health: treats a 503 maintenance problem as an error with its Retry-After |  | `frontend/packages/api-client/public` |
| TC-APC-188 | Health: treats a 503 gateway page as an error |  | `frontend/packages/api-client/public` |
| TC-APC-189 | Health: treats a 500 as an error even if it carries a status body |  | `frontend/packages/api-client/public` |
| TC-APC-190 | Health: refuses the status "(each case)" that the endpoint does not send | Yes | `frontend/packages/api-client/public` |
| TC-APC-191 | Health: sends no Authorization header |  | `frontend/packages/api-client/public` |
| TC-APC-192 | Public standings: reads the released payload with its final flag, notes and previous ranks |  | `frontend/packages/api-client/public` |
| TC-APC-193 | Public standings: reads points sent as a fraction of a tenth |  | `frontend/packages/api-client/public` |
| TC-APC-194 | Public standings: refuses a payload without the final flag |  | `frontend/packages/api-client/public` |
| TC-APC-195 | Public standings: tells that nothing was released yet as a not-found problem |  | `frontend/packages/api-client/public` |
| TC-APC-196 | Public standings: strips keys the page must not receive |  | `frontend/packages/api-client/public` |
| TC-APC-197 | Timestamps and decimals: parses a timestamp into a Date |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-198 | Timestamps and decimals: rejects text that is not a timestamp |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-199 | Timestamps and decimals: accepts numbers and decimal strings and yields a number |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-200 | Response schemas strip unknown keys: strips an unknown key from a result version |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-201 | Response schemas strip unknown keys: strips an unknown key from nested objects |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-202 | Response schemas strip unknown keys: strips the unknown keys of the login response |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-203 | Response schemas reject missing or wrong keys: a result version with a bad (each case) | Yes | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-204 | Response schemas reject missing or wrong keys: a result version that lacks a key |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-205 | Response schemas reject missing or wrong keys: a profile without abilities |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-206 | Response schemas reject missing or wrong keys: a public snapshot without a version |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-207 | Shapes that the API sends: unwraps the assignment collection |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-208 | Shapes that the API sends: unwraps the history envelope and reads the paging meta |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-209 | Shapes that the API sends: reads raw scores as numbers and keeps null |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-210 | Shapes that the API sends: reads the points table as numbers |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-211 | The judge schemas: reads the round with its scale and lock |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-212 | The judge schemas: reads decimals sent as strings |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-213 | The judge schemas: reads the own scores |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-214 | The judge schemas: strips unknown but harmless keys |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-215 | The judge schemas: rejects (each case) | Yes | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-216 | The judge schemas: names the offending path and no value |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-217 | The judge schemas: rejects a round that carries the key "(each case)" | Yes | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-218 | The judge schemas: reads the assignments with the sequence and lock state of each round |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-219 | The judge schemas: rejects a round summary without its sequence or lock state |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-220 | The judge schemas: reads the saved scores in the shape of the own scores |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-221 | The judge schemas: reads the lock with its time as a Date |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-222 | The judge schemas: rejects a lock with (each case) | Yes | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-223 | The judge schemas: rejects own scores with a revision of zero or without the lock flag |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-224 | The judge schemas: finds forbidden keys at any depth and in arrays |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-225 | The judge schemas: ignores nesting beyond the scan depth rather than recursing forever |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-226 | The judge schemas: lists the keys the docs forbid |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-227 | The Submissions additions: reads the rehearsal flag and the rounds of a volunteer event |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-228 | The Submissions additions: accepts an event without rounds |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-229 | The Submissions additions: rejects a volunteer event with (each case) | Yes | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-230 | The Submissions additions: reads the rehearsal flag of an assignment |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-231 | The Submissions additions: rejects an assignment without the rehearsal flag |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-232 | The public snapshot: reads the documented snapshot |  | `frontend/packages/api-client/schemas/schemas` |
| TC-APC-233 | ParseApiTimestamp: reads the +08:00 offset the API sends |  | `frontend/packages/api-client/time` |
| TC-APC-234 | ParseApiTimestamp: reads Z, negative offsets and fractions |  | `frontend/packages/api-client/time` |
| TC-APC-235 | ParseApiTimestamp: rejects (each case) | Yes | `frontend/packages/api-client/time` |
| TC-APC-236 | ToManilaIso: keeps the +08:00 offset for any instant |  | `frontend/packages/api-client/time` |
| TC-APC-237 | ToManilaIso: round-trips what the API sends |  | `frontend/packages/api-client/time` |
| TC-APC-238 | ToManilaIso: refuses an invalid date |  | `frontend/packages/api-client/time` |
| TC-APC-239 | FormatManila: formats the display styles in Manila time |  | `frontend/packages/api-client/time` |
| TC-APC-240 | FormatManila: crosses midnight correctly |  | `frontend/packages/api-client/time` |
| TC-APC-241 | FormatManila: does not throw on an invalid date |  | `frontend/packages/api-client/time` |

## Offline queue package

Tests for the outbox that keeps results and scores on the phone until they are sent. They check that each item is sent once and in order, that failures back off and retry, and that nothing is lost on an error. They use in-memory stores, not the phone's real storage.

Table: Test cases in the Offline queue package area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-OFQ-001 | BackoffSeconds: follows 2, 5, 15, 30, 60 and then stays at 60 |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-002 | BackoffSeconds: treats zero and negative attempts as the first attempt |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-003 | BackoffSeconds: returns zero for an empty schedule |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-004 | RetryDelayMs: converts the schedule to milliseconds |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-005 | RetryDelayMs: uses Retry-After when it is longer than the backoff and ignores it when shorter |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-006 | RetryDelayMs: caps Retry-After at fifteen minutes and ignores invalid values |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-007 | RetryDelayMs: applies jitter to the schedule |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-008 | RandomJitter: stays within plus or minus twenty percent |  | `frontend/packages/offline-queue/backoff` |
| TC-OFQ-009 | ClassifyFailure (conflict matrix of docs/12): retries when there was no answer from the server |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-010 | ClassifyFailure (conflict matrix of docs/12): pauses the queue on a 401 |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-011 | ClassifyFailure (conflict matrix of docs/12): retries server errors and maintenance |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-012 | ClassifyFailure (conflict matrix of docs/12): retries rate limits and passes Retry-After on |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-013 | ClassifyFailure (conflict matrix of docs/12): keeps the item for the volunteer to fix on 403, 404, 409, 413, 415 and 422 |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-014 | ClassifyFailure (conflict matrix of docs/12): uses the server detail, then the title, then a fallback as the reason |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-015 | ClassifyFailure (conflict matrix of docs/12): limits the length of a reason taken from the server |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-016 | ClassifyFailure (conflict matrix of docs/12): keeps the structured details, such as the current server version, for the conflict screen |  | `frontend/packages/offline-queue/classify` |
| TC-OFQ-017 | Dexie schema (OFF-03): declares the five tables with the versioned schema |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-018 | Dexie schema (OFF-03): indexes the outbox by sequence, uuid, owner, owner and state, owner and event |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-019 | Dexie schema (OFF-03): keys cache tables by owner and key so owners never overlap |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-020 | Dexie schema (OFF-03): uses a package default name that apps override so both PWAs on one origin stay apart |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-021 | Dexie error mapping: recognises a quota error by name, inner error or cause |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-022 | Dexie error mapping: turns a quota failure into StorageQuotaError with the cause attached |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-023 | Dexie error mapping: turns any other storage failure into StorageUnavailableError |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-024 | Dexie error mapping: lets our own errors through untouched and passes values through |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-025 | Stored outbox rows: accepts a complete row |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-026 | Stored outbox rows: rejects rows with a wrong kind, state or shape |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-027 | CreateOfflineStorage: opens a database under the given name with the three Dexie stores |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-028 | CreateOfflineStorage: uses the package default name when none is given |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-029 | CreateOfflineStorage: reports a database that cannot be used as a storage error, not a raw Dexie error |  | `frontend/packages/offline-queue/dexie` |
| TC-OFQ-030 | ObserveOutbox: delivers the current state straight away |  | `frontend/packages/offline-queue/observe` |
| TC-OFQ-031 | ObserveOutbox: delivers a new snapshot when an item is added, changes state or is removed |  | `frontend/packages/offline-queue/observe` |
| TC-OFQ-032 | ObserveOutbox: shows the paused state after a 401 |  | `frontend/packages/offline-queue/observe` |
| TC-OFQ-033 | ObserveOutbox: stops delivering after unsubscribe |  | `frontend/packages/offline-queue/observe` |
| TC-OFQ-034 | ObserveOutbox: reports a storage failure instead of swallowing it |  | `frontend/packages/offline-queue/observe` |
| TC-OFQ-035 | ObserveOutbox: coalesces a burst of changes into few reads |  | `frontend/packages/offline-queue/observe` |
| TC-OFQ-036 | Outbox: enqueue: creates a queued item with a generated uuid, the owner and the clock time |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-037 | Outbox: enqueue: keeps a uuid supplied by the caller and rejects one that is not a v4 uuid |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-038 | Outbox: enqueue: rejects a payload that is not plain JSON |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-039 | Outbox: enqueue: requires a positive event id for items that are not photos |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-040 | Outbox: enqueue: rejects a file or a dependency on items that are not photos |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-041 | Outbox: enqueue: does not keep a file when the item is rejected |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-042 | Outbox: photos: stores the photo in the blob store, inherits the event and points to the result |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-043 | Outbox: photos: requires a file and a parent |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-044 | Outbox: photos: rejects a photo that is not JPEG or WebP, is empty or is over 1.5 MB |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-045 | Outbox: photos: rejects a photo that belongs to the wrong kind of parent |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-046 | Outbox: photos: allows at most three photos per result |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-047 | Outbox: photos: does not accept a photo for a result that belongs to another owner |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-048 | Outbox: correct and requeue: replaces the payload of an item that needs a fix and queues it again with the same uuid |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-049 | Outbox: correct and requeue: lets the owner edit a queued item that was never sent |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-050 | Outbox: correct and requeue: refuses to change an item whose outcome on the server is unknown or final |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-051 | Outbox: correct and requeue: replaces the file of a photo that needed a fix |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-052 | Outbox: correct and requeue: requires something to change and valid data |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-053 | Outbox: correct and requeue: requeues an item that needs a fix without changing its payload |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-054 | Outbox: correct and requeue: refuses to requeue an item that is not waiting for a fix |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-055 | Outbox: discard: removes an item with its file and its photos |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-056 | Outbox: discard: refuses while the item or one of its photos is being sent |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-057 | Outbox: discard: refuses to drop a sent result whose photos are still waiting |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-058 | Outbox: discard: reports an unknown item |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-059 | Outbox: recovery, pruning and summary: recovers items left sending and counts that as an attempt |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-060 | Outbox: recovery, pruning and summary: prunes only sent items older than the retention and keeps those with waiting photos |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-061 | Outbox: recovery, pruning and summary: summarises counts by state and the oldest unsent item |  | `frontend/packages/offline-queue/outbox` |
| TC-OFQ-062 | PlanResize: leaves a small image alone |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-063 | PlanResize: leaves an image exactly at the limit alone |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-064 | PlanResize: scales a landscape image so the longest edge is 1600 |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-065 | PlanResize: scales a portrait image so the longest edge is 1600 |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-066 | PlanResize: keeps a square image square |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-067 | PlanResize: never produces a zero-pixel edge for an extreme aspect ratio |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-068 | PlanResize: accepts a custom maximum edge |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-069 | PlanResize: rejects dimensions that are not positive whole numbers |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-070 | CheckPhoto: accepts JPEG and WebP up to 1.5 MB |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-071 | CheckPhoto: rejects other types, empty files and files over the limit |  | `frontend/packages/offline-queue/photos` |
| TC-OFQ-072 | Uuid: generates a valid v4 uuid and a different one each time |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-073 | Uuid: builds a valid v4 uuid from random bytes when randomUUID is unavailable |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-074 | Uuid: recognises only v4 uuids |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-075 | Owner keys (OFF-10): binds a volunteer to the user id |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-076 | Owner keys (OFF-10): binds a judge to the handle and the event, ignoring case and spaces |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-077 | Owner keys (OFF-10): never gives a volunteer and a judge the same key |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-078 | Owner keys (OFF-10): rejects invalid ids and an empty handle |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-079 | Json guards: accepts plain JSON values |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-080 | Json guards: rejects values JSON cannot represent |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-081 | Json guards: rejects absurdly deep structures |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-082 | ReadServerId: reads an integer id from an object response |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-083 | ReadServerId: returns null when there is no usable id |  | `frontend/packages/offline-queue/primitives` |
| TC-OFQ-084 | ReadThrough: returns fresh data from the network and stores it for offline use |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-085 | ReadThrough: falls back to the stored copy when the network fails |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-086 | ReadThrough: rethrows the network error when nothing is stored |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-087 | ReadThrough: does not hide an error the caller says must not fall back, such as a 401 |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-088 | ReadThrough: rethrows the network error when the stored copy is corrupt |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-089 | ReadThrough: removes a stored copy that no longer parses instead of keeping it |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-090 | ReadThrough: treats a stored copy of an older shape as a cache miss while offline, and removes it |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-091 | ReadThrough: still serves a stored copy that parses while offline |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-092 | ReadThrough: still reports a cache miss when the broken copy cannot be removed |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-093 | ReadThrough: reads the stored copy without calling the network while offline |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-094 | ReadThrough: reports a cache miss while offline with nothing stored |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-095 | ReadThrough: still returns the data when the cache cannot be written |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-096 | ReadThrough: keeps each owner apart |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-097 | ListCached: parses every stored record and counts the ones that no longer parse |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-098 | ReadValid: returns a stored record that parses, with its time |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-099 | ReadValid: is a miss when nothing is stored |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-100 | ReadValid: is a miss and removes the record when it does not parse |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-101 | Meta accessor: stores numbers and strings under the owner |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-102 | Meta accessor: returns null for missing or wrongly typed values and does not leak between owners |  | `frontend/packages/offline-queue/read-through` |
| TC-OFQ-103 | Online and visibility sources: reads the current value and notifies on online and offline events |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-104 | Online and visibility sources: notifies on visibilitychange and stops after unsubscribe |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-105 | System scheduler: runs a one-shot task once and can cancel it |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-106 | System scheduler: repeats an interval task until cancelled |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-107 | In-process locks: runs the task and returns its value |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-108 | In-process locks: refuses a second holder of the same name and allows another name |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-109 | In-process locks: frees the lock when the task throws |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-110 | Web locks: requests the lock with ifAvailable and runs the task when granted |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-111 | Web locks: reports not acquired and skips the task when another tab holds the lock |  | `frontend/packages/offline-queue/runtime` |
| TC-OFQ-112 | Storage guard: persistence (FR-VOL-016): requests persistent storage and reports granted |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-113 | Storage guard: persistence (FR-VOL-016): does not ask again when storage is already persistent |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-114 | Storage guard: persistence (FR-VOL-016): reports denied when the browser refuses |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-115 | Storage guard: persistence (FR-VOL-016): reports unsupported without the storage API or without persist |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-116 | Storage guard: report: reports queued bytes, the estimate and the persistence state |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-117 | Storage guard: report: returns null for persisted and estimate when the browser does not provide them |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-118 | Storage guard: report: maps missing estimate fields to null |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-119 | Storage guard: report: warns at 40 MB queued |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-120 | Storage guard: report: counts the queued bytes of every owner on the device |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-121 | Storage guard: report: warns when the queue is non-empty and nothing synced for 24 hours |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-122 | Storage guard: report: uses the age of the oldest unsent item when the app never synced |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-123 | EvaluateWarnings: never warns about staleness for an empty queue |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-124 | EvaluateWarnings: can raise both warnings together |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-125 | EvaluateWarnings: does not count items that only need a fix as a reason when the app synced recently |  | `frontend/packages/offline-queue/storage-guard` |
| TC-OFQ-126 | Sync engine: ordering of a result (OFF-08): sends the result first and then every photo, each with its own key |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-127 | Sync engine: ordering of a result (OFF-08): hands the server response of the result to its photos |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-128 | Sync engine: ordering of a result (OFF-08): does not send a photo before its result is sent |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-129 | Sync engine: ordering of a result (OFF-08): sends the photos after the result succeeds on a later attempt |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-130 | Sync engine: ordering of a result (OFF-08): keeps the photos queued while the result needs a fix and does not block other items |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-131 | Sync engine: ordering of a result (OFF-08): sends the photos once the result was fixed and requeued |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-132 | Sync engine: ordering of a result (OFF-08): marks a photo whose result vanished as needs fix |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-133 | Sync engine: ordering of a result (OFF-08): sends a late photo for a result that is already sent |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-134 | Sync engine: ordering of a result (OFF-08): orders a forfeit report and its photo the same way |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-135 | Sync engine: first in, first out per event: holds later items of an event while an earlier one waits for its backoff |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-136 | Sync engine: first in, first out per event: sends the held item right after the earlier one succeeds |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-137 | Sync engine: first in, first out per event: sends items of different events in the order they were created |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-138 | Sync engine: first in, first out per event: sends two results of the same event in creation order |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-139 | Sync engine: judge items: sends scores before the lock |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-140 | Sync engine: judge items: never sends the lock while an earlier scores item needs a fix |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-141 | Sync engine: judge items: merges repeated draft saves with the same key into one queued item |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-142 | Sync engine: judge items: starts a new item for a draft save once the earlier one has been sent |  | `frontend/packages/offline-queue/sync-engine-ordering` |
| TC-OFQ-143 | Sync engine: triggers (OFF-07): syncs when the app opens |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-144 | Sync engine: triggers (OFF-07): does nothing before start, even after enqueue |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-145 | Sync engine: triggers (OFF-07): syncs a new item as soon as it is queued once started |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-146 | Sync engine: triggers (OFF-07): syncs when the connection comes back and not when it drops |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-147 | Sync engine: triggers (OFF-07): syncs when the tab becomes visible and not when it becomes hidden |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-148 | Sync engine: triggers (OFF-07): runs the 30 second timer while the tab is visible |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-149 | Sync engine: triggers (OFF-07): skips the 30 second timer while the tab is hidden |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-150 | Sync engine: triggers (OFF-07): syncs on demand with syncNow, started or not |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-151 | Sync engine: start and stop: registers its listeners and timer once, however often start is called |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-152 | Sync engine: start and stop: removes every listener and timer on stop |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-153 | Sync engine: start and stop: stops reacting to triggers after stop |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-154 | Sync engine: start and stop: aborts the signal of a send that is in flight and starts fresh after the next start |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-155 | Sync engine: start and stop: does not record a sync time for a run that was stopped half way |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-156 | Sync engine: start and stop: does not schedule a retry wake-up when the engine was never started |  | `frontend/packages/offline-queue/sync-engine-triggers` |
| TC-OFQ-157 | Sync engine: sending: sends a queued result once, marks it sent and stores the server response |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-158 | Sync engine: sending: does not resend an item that is already sent |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-159 | Sync engine: sending: reuses the same item uuid on every retry so the idempotency key never changes |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-160 | Sync engine: sending: returns offline without calling the transport while the device is offline |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-161 | Sync engine: sending: treats a replayed 200 like a normal success and keeps the original response |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-162 | Sync engine: sending: passes an abort signal to the transport |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-163 | Sync engine: retry and backoff: backs off 2, 5, 15, 30, 60 and then stays at 60 seconds |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-164 | Sync engine: retry and backoff: does not retry before the backoff has elapsed |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-165 | Sync engine: retry and backoff: applies the injected jitter to the schedule |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-166 | Sync engine: retry and backoff: honours a longer Retry-After and caps it at fifteen minutes |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-167 | Sync engine: retry and backoff: turns a thrown transport error into a retry and reports it |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-168 | Sync engine: retry and backoff: stops the run after a failure when the device went offline |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-169 | Sync engine: retry and backoff: schedules a wake-up at the earliest retry time |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-170 | Sync engine: needs fix: keeps the item, stores the reason and details and does not retry it |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-171 | Sync engine: needs fix: does not block items of other events |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-172 | Sync engine: needs fix: does not block later items of the same event |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-173 | Sync engine: needs fix: marks a photo whose file disappeared as needs fix instead of sending nothing |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-174 | Sync engine: unauthenticated: pauses the whole queue without losing items and emits paused-unauthenticated |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-175 | Sync engine: unauthenticated: stays paused for every trigger until resume is called |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-176 | Sync engine: unauthenticated: sends the preserved items after resume with the same idempotency key |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-177 | Sync engine: unauthenticated: ignores resume when the queue is not paused |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-178 | Sync engine: owner binding: never sends the items of another owner and leaves them untouched |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-179 | Sync engine: owner binding: sends the old items again when the original owner signs back in |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-180 | Sync engine: owner binding: does not let another owner discard or correct an item |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-181 | Sync engine: single flight: shares one run between simultaneous calls |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-182 | Sync engine: single flight: reports busy when another tab holds the lock and sends nothing |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-183 | Sync engine: single flight: uses a lock name that includes the owner |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-184 | Sync engine: single flight: releases the single flight after a run so the next call starts a new run |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-185 | Sync engine: recovery and bookkeeping: puts an item that was left sending by a crashed run back in the queue and counts the attempt |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-186 | Sync engine: recovery and bookkeeping: deletes the photo file once it is sent so it no longer counts as queued |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-187 | Sync engine: recovery and bookkeeping: records the last successful sync time but not after a failed attempt |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-188 | Sync engine: recovery and bookkeeping: records the sync time when there was nothing to send |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-189 | Sync engine: recovery and bookkeeping: removes sent items after the retention period |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-190 | Sync engine: recovery and bookkeeping: emits run-started, item-changed and run-finished in order |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-191 | Sync engine: recovery and bookkeeping: emits a failed run-finished and rethrows when the storage breaks |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-192 | Sync engine: recovery and bookkeeping: exposes the server id of a result through readServerId |  | `frontend/packages/offline-queue/sync-engine` |
| TC-OFQ-193 | PlanNext: returns nothing for an empty outbox |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-194 | PlanNext: picks the oldest queued item |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-195 | PlanNext: ignores sent items and items that need a fix |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-196 | PlanNext: waits for a failed item until its retry time and reports when to wake up |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-197 | PlanNext: holds later items of the same event behind a failed item but not other events |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-198 | PlanNext: holds items of an event while one of its items is being sent |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-199 | PlanNext: waits for the parent before a photo and releases it when the parent is sent |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-200 | PlanNext: reports a photo whose parent is missing as an orphan |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-201 | PlanNext: blocks a lock behind scores that need a fix, in the same event only |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-202 | PlanNext: lets a lock go once the scores before it are sent |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-203 | PlanNext: reports the earliest wake-up time among held lines |  | `frontend/packages/offline-queue/sync-plan` |
| TC-OFQ-204 | PlanNext: treats items without an event as one line |  | `frontend/packages/offline-queue/sync-plan` |

## Echo package

Tests for the shared realtime connection code: how the apps connect to the realtime server and how each private channel is authorised.

Table: Test cases in the Echo package area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-ECH-001 | Module-level realtime: refuses to be used before createEcho |  | `frontend/packages/echo/active` |
| TC-ECH-002 | Module-level realtime: hands the Echo config to the client factory |  | `frontend/packages/echo/active` |
| TC-ECH-003 | Module-level realtime: routes subscribeUser, subscribeJudge and onReconnect to the active client |  | `frontend/packages/echo/active` |
| TC-ECH-004 | Module-level realtime: closes the previous connection when a new one is created |  | `frontend/packages/echo/active` |
| TC-ECH-005 | Module-level realtime: forgets the connection when it is disconnected, for example on logout |  | `frontend/packages/echo/active` |
| TC-ECH-006 | Module-level realtime: does not forget a newer connection when an older one closes late |  | `frontend/packages/echo/active` |
| TC-ECH-007 | Module-level realtime: disposeEcho disconnects the active connection and is safe to repeat |  | `frontend/packages/echo/active` |
| TC-ECH-008 | UseRealtime: exposes the connection state reactively |  | `frontend/packages/echo/active` |
| TC-ECH-009 | UseRealtime: drops every subscription and listener when the component scope ends |  | `frontend/packages/echo/active` |
| TC-ECH-010 | UseRealtime: keeps subscriptions of a scope-less caller until they unsubscribe |  | `frontend/packages/echo/active` |
| TC-ECH-011 | UseRealtime: can be given an explicit client |  | `frontend/packages/echo/active` |
| TC-ECH-012 | UseRealtime: fails clearly when realtime was not set up |  | `frontend/packages/echo/active` |
| TC-ECH-013 | AuthorizeChannel: posts the socket id and channel name with the bearer token and returns the signature |  | `frontend/packages/echo/authorizer` |
| TC-ECH-014 | AuthorizeChannel: reads the token again for every request so a new sign-in is used at once |  | `frontend/packages/echo/authorizer` |
| TC-ECH-015 | AuthorizeChannel: keeps channel_data and shared_secret and drops everything else |  | `frontend/packages/echo/authorizer` |
| TC-ECH-016 | AuthorizeChannel: fails without calling the server when there is no token |  | `frontend/packages/echo/authorizer` |
| TC-ECH-017 | AuthorizeChannel: reports a 401 as unauthenticated and tells the app to ask for sign-in |  | `frontend/packages/echo/authorizer` |
| TC-ECH-018 | AuthorizeChannel: reports a 403 as forbidden without asking for sign-in |  | `frontend/packages/echo/authorizer` |
| TC-ECH-019 | AuthorizeChannel: reports other statuses as rejected |  | `frontend/packages/echo/authorizer` |
| TC-ECH-020 | AuthorizeChannel: reports a network failure and keeps the cause |  | `frontend/packages/echo/authorizer` |
| TC-ECH-021 | AuthorizeChannel: reports a body that is not JSON or has no signature as malformed |  | `frontend/packages/echo/authorizer` |
| TC-ECH-022 | AuthorizeChannel: times out a request that never answers |  | `frontend/packages/echo/authorizer` |
| TC-ECH-023 | AuthorizeChannel: never puts the token in an error message |  | `frontend/packages/echo/authorizer` |
| TC-ECH-024 | Authorizer (Pusher handler): calls back with the signature on success |  | `frontend/packages/echo/authorizer` |
| TC-ECH-025 | Authorizer (Pusher handler): calls back with an error and no data on failure |  | `frontend/packages/echo/authorizer` |
| TC-ECH-026 | ParseChannelAuthorization: accepts a signature and rejects anything else |  | `frontend/packages/echo/authorizer` |
| TC-ECH-027 | Channel names: uses the private channel names of docs/12 |  | `frontend/packages/echo/client` |
| TC-ECH-028 | Channel names: rejects ids that are not positive whole numbers |  | `frontend/packages/echo/client` |
| TC-ECH-029 | Channel names: strips the leading dot of a custom event name |  | `frontend/packages/echo/client` |
| TC-ECH-030 | Subscriptions: joins the private user channel and delivers parsed messages with a clean event name |  | `frontend/packages/echo/client` |
| TC-ECH-031 | Subscriptions: joins the judge assignment channel |  | `frontend/packages/echo/client` |
| TC-ECH-032 | Subscriptions: reports a payload that fails to parse and keeps listening |  | `frontend/packages/echo/client` |
| TC-ECH-033 | Subscriptions: routes an exception thrown by the message handler to onError |  | `frontend/packages/echo/client` |
| TC-ECH-034 | Subscriptions: falls back to the client-wide error handler and rethrows when there is none |  | `frontend/packages/echo/client` |
| TC-ECH-035 | Subscriptions: reports a channel authorisation failure to the handler |  | `frontend/packages/echo/client` |
| TC-ECH-036 | Subscriptions: tells the handler when the subscription succeeded, also for a late subscriber |  | `frontend/packages/echo/client` |
| TC-ECH-037 | Subscriptions: shares one channel between subscribers and leaves it only after the last one unsubscribes |  | `frontend/packages/echo/client` |
| TC-ECH-038 | Subscriptions: opens a fresh channel when someone subscribes again after leaving |  | `frontend/packages/echo/client` |
| TC-ECH-039 | Subscriptions: keeps different channels apart |  | `frontend/packages/echo/client` |
| TC-ECH-040 | Subscriptions: does not accept an invalid id |  | `frontend/packages/echo/client` |
| TC-ECH-041 | Connection state and reconnect (RT-04): starts from the client status and follows every change |  | `frontend/packages/echo/client` |
| TC-ECH-042 | Connection state and reconnect (RT-04): does not call onReconnect for the first connection but does for each later one |  | `frontend/packages/echo/client` |
| TC-ECH-043 | Connection state and reconnect (RT-04): treats a client that is already connected as having connected before |  | `frontend/packages/echo/client` |
| TC-ECH-044 | Connection state and reconnect (RT-04): does not repeat the reconnect callback for a repeated connected status |  | `frontend/packages/echo/client` |
| TC-ECH-045 | Connection state and reconnect (RT-04): stops calling a listener after it unsubscribes |  | `frontend/packages/echo/client` |
| TC-ECH-046 | Connection state and reconnect (RT-04): exposes the socket id |  | `frontend/packages/echo/client` |
| TC-ECH-047 | Teardown on logout: leaves every channel, stops watching the connection and disconnects |  | `frontend/packages/echo/client` |
| TC-ECH-048 | Teardown on logout: is safe to call twice |  | `frontend/packages/echo/client` |
| TC-ECH-049 | Teardown on logout: refuses new subscriptions once closed |  | `frontend/packages/echo/client` |
| TC-ECH-050 | Teardown on logout: lets an old subscription handle unsubscribe without touching the closed connection |  | `frontend/packages/echo/client` |
| TC-ECH-051 | Teardown on logout: ignores connection changes after it was closed and drops its listeners |  | `frontend/packages/echo/client` |
| TC-ECH-052 | Teardown on logout: tells state listeners about the final disconnected state |  | `frontend/packages/echo/client` |
| TC-ECH-053 | Notification payload: reads the fields of docs/13 and nulls the missing ones |  | `frontend/packages/echo/client` |
| TC-ECH-054 | Notification payload: rejects a payload without a type or that is not an object |  | `frontend/packages/echo/client` |
| TC-ECH-055 | CreateEchoConfig: configures Reverb with the key, host, ports and the Pusher class |  | `frontend/packages/echo/config` |
| TC-ECH-056 | CreateEchoConfig: forces TLS for https and not for http |  | `frontend/packages/echo/config` |
| TC-ECH-057 | CreateEchoConfig: authorises channels through a custom handler instead of cookies or a static header |  | `frontend/packages/echo/config` |
| TC-ECH-058 | CreateEchoConfig: posts channel authorisation to the configured endpoint with the current token |  | `frontend/packages/echo/config` |
| TC-ECH-059 | ReadReverbEnvironment: reads the four VITE_REVERB variables |  | `frontend/packages/echo/config` |
| TC-ECH-060 | ReadReverbEnvironment: defaults the scheme to https |  | `frontend/packages/echo/config` |
| TC-ECH-061 | ReadReverbEnvironment: rejects a missing key or host, a bad port and an unknown scheme |  | `frontend/packages/echo/config` |
| TC-ECH-062 | ReadReverbEnvironment: names the missing variable in the error |  | `frontend/packages/echo/config` |
| TC-ECH-063 | Wrapper over the real laravel-echo with a fake Pusher: subscribes to the private channel names Laravel authorises |  | `frontend/packages/echo/echo-integration` |
| TC-ECH-064 | Wrapper over the real laravel-echo with a fake Pusher: delivers events with the namespace removed and custom names kept |  | `frontend/packages/echo/echo-integration` |
| TC-ECH-065 | Wrapper over the real laravel-echo with a fake Pusher: tells the handler about a successful subscription and about a refused one |  | `frontend/packages/echo/echo-integration` |
| TC-ECH-066 | Wrapper over the real laravel-echo with a fake Pusher: unsubscribes from the Pusher channel when the last listener leaves |  | `frontend/packages/echo/echo-integration` |
| TC-ECH-067 | Wrapper over the real laravel-echo with a fake Pusher: follows the Pusher connection state and reports a reconnect |  | `frontend/packages/echo/echo-integration` |
| TC-ECH-068 | Wrapper over the real laravel-echo with a fake Pusher: tears everything down on logout |  | `frontend/packages/echo/echo-integration` |

## UI kit package

Tests for the shared screen components, colour tokens and theme that both apps use, so a change in one place behaves the same in both apps.

Table: Test cases in the UI kit package area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-UIK-001 | Button: renders a native button with type=button and a 44 px minimum target |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-002 | Button: applies variants and lets the caller class win a conflict |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-003 | Button: uses the submit type only on a native button |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-004 | Button: disables a native button and marks other elements aria-disabled |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-005 | Button: shows a decorative spinner and a screen reader label while loading |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-006 | Button: renders its single child when asChild is set |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-007 | IconButton: names the button with its label and hides the icon |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-008 | IconButton: exposes the toggle state through aria-pressed only when it is a toggle |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-009 | IconButton: uses the large target size on request |  | `frontend/packages/ui/components/button/button` |
| TC-UIK-010 | Alert: uses role (each case) -> (each case) | Yes | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-011 | Alert: shows a title, a body and actions |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-012 | Alert: defaults to an informational status |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-013 | Banner: shows the (each case) preset with an icon and its message | Yes | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-014 | Banner: covers offline, update, rehearsal and maintenance |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-015 | Banner: takes a custom message, tone and icon for app-specific banners |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-016 | Banner: can replace the preset message with a prop |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-017 | Banner: renders an action such as Update next to the message |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-018 | Banner: lines its content up with the shell column |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-019 | Banner: stays a 44 px tall strip |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-020 | Skeleton: is hidden from assistive technology and respects reduced motion |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-021 | Skeleton: renders several lines with a shorter last line |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-022 | Skeleton: accepts sizing classes |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-023 | Spinner: is a labelled status by default |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-024 | Spinner: accepts a custom label and size |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-025 | Spinner: can be purely decorative inside another control |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-026 | ToastRegion: renders a labelled live region even when empty so later toasts are announced |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-027 | ToastRegion: shows each toast with its tone, text and a named dismiss button |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-028 | ToastRegion: escapes toast text from the server |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-029 | ToastRegion: never blocks taps on the content behind the empty region |  | `frontend/packages/ui/components/feedback/feedback` |
| TC-UIK-030 | Input: is a 44 px text input with its value |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-031 | Input: passes native attributes through to the input |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-032 | Input: flags an invalid or required input for assistive technology |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-033 | Input: escapes a hostile value |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-034 | Textarea: renders rows and its content |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-035 | Label: targets a control |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-036 | Label: marks a required field in text, not only with a symbol |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-037 | Label: can localise the required text |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-038 | FormField: connects the label, control, hint and error |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-039 | FormField: announces errors through a live region that exists before the error does |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-040 | FormField: shows an error with an icon and text, never colour alone |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-041 | FormField: treats an empty error string as no error |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-042 | FormField: gives each field a distinct generated id |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-043 | FormField: marks required fields and hides the label visually on request |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-044 | FormField: renders a fieldset and legend for a group of controls |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-045 | Select: shows the selected option label on a 44 px combobox trigger |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-046 | Select: shows the placeholder in the muted colour when nothing is selected |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-047 | Select: does not show a label for a value that is no longer an option |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-048 | Select: puts passed attributes such as the accessible name on the trigger |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-049 | Select: is labelled by its FormField and reports errors |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-050 | Select: lists every option with its state when open |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-051 | Select: stays closed by default |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-052 | Select: escapes option labels from the server |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-053 | Checkbox: exposes the checkbox role, state and its label |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-054 | Checkbox: ties the label to the control by id and keeps the target 44 px |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-055 | Checkbox: shows a check or a minus so the state is not colour alone |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-056 | Checkbox: describes itself with a description and reports invalid or disabled |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-057 | Checkbox: accepts label content from the slot |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-058 | Switch: exposes the switch role and state with a check in the thumb when on |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-059 | Switch: keeps the 44 px target and supports a description |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-060 | RadioGroup: exposes a radiogroup with a named radio per option |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-061 | RadioGroup: lays out horizontally on request and reports invalid |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-062 | RadioGroup: keeps each radio a 44 px target and disables single options |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-063 | Stepper: is a spinbutton with its range, value and text |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-064 | Stepper: shows the scale precision |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-065 | Stepper: opens the decimal keypad for fractional scales and the numeric one for whole ones |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-066 | Stepper: has named 44 px increase and decrease buttons |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-067 | Stepper: lets the caller name the buttons |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-068 | Stepper: disables a button at the end of the range |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-069 | Stepper: starts empty with no aria-valuenow and both buttons enabled |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-070 | Stepper: disables everything when disabled |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-071 | Stepper: uses the large size for score entry |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-072 | Stepper: is named by its FormField and shows the field error |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-073 | Stepper: rejects an impossible scale instead of rendering it |  | `frontend/packages/ui/components/form/form` |
| TC-UIK-074 | Infield app band: paints the header as the green infield band with light ink |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-075 | Infield app band: keeps the brand and the sync pill inside 360 px by hiding the app label on narrow phones |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-076 | One hairline rule weight, no side stripes: marks an active lane row with a tint and a 1 px ring, never a side stripe |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-077 | One hairline rule weight, no side stripes: draws an alert as a tinted box with a 1 px edge |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-078 | One hairline rule weight, no side stripes: has no side stripes or tracked capitals anywhere in the kit |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-079 | Disabled buttons in sunlight: gives a disabled primary button a solid surface instead of fading it |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-080 | Disabled buttons in sunlight: never fades any variant |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-081 | InstallPrompt compact row: fits on one lane with install and dismiss |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-082 | InstallPrompt compact row: renders nothing compact when the app cannot be installed |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-083 | ResultPath: numbers the three checkpoints and marks the one in progress |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-084 | ResultPath: leaves the next checkpoint outlined when nothing is in progress |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-085 | DepartmentChip as a bib plate: sets the code on a bib plate with four pin holes |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-086 | Kit polish for sunlight and guest judges: names the stepper group by a visible label instead of a second aria-label |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-087 | Kit polish for sunlight and guest judges: takes the FormField label id when inside a field |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-088 | Kit polish for sunlight and guest judges: keeps its own aria-label when no visible label exists |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-089 | Kit polish for sunlight and guest judges: sets hints at 16 px in the normal foreground and keeps errors red |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-090 | Kit polish for sunlight and guest judges: writes the compact install description at 16 px in the foreground |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-091 | Kit polish for sunlight and guest judges: gives the secondary button a visible border with no transparent override |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-092 | Kit polish for sunlight and guest judges: shows Locked in a neutral tone with the lock icon |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-093 | Kit round two: keeps the app label on narrow screens when the header has no sync pill |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-094 | Kit round two: lets a long header title wrap to two lines |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-095 | Kit round two: drops the top rule of a lane card, empty state or error that follows a page header |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-096 | Kit round two: marks rehearsal with an amber hatch while keeping its text and icon |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-097 | Kit round two: draws no empty swatch ring when a department has no colour yet |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-098 | Kit round two: offers a danger outline button |  | `frontend/packages/ui/components/kit/infield` |
| TC-UIK-099 | Wordmark: draws the SEMS wordmark from the shared artwork with an optional app label |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-100 | Wordmark: scales with its size prop |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-101 | ScoreNumeral: uses tabular numerals at the requested size |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-102 | ScoreNumeral: renders an optional unit and tone |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-103 | RankPlate: is a squared plate with a spoken rank |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-104 | RankPlate: marks the leader with the app accent |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-105 | RankPlate: marks a tie with a T and an outlined plate, not colour alone |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-106 | RankPlate: accepts a custom label and the large size |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-107 | LaneList and LaneRow: separates rows with lane rules and keeps list semantics |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-108 | LaneList and LaneRow: renders leading and trailing slots around the content |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-109 | LaneList and LaneRow: is interactive as a button and marks the active row |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-110 | LaneList and LaneRow: stays static for a plain row |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-111 | PageHeader: shows a title and subtitle as an h2 by default |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-112 | PageHeader: can be the page h1 and hosts an action slot |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-113 | PageHeader: renders a back link or a back button |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-114 | PageHeader: has no back control by default |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-115 | SyncPill: shows (each case) with an icon and plain text, never colour alone | Yes | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-116 | SyncPill: spins only while sending and honours reduced motion |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-117 | SyncPill: adds a count for several waiting items |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-118 | OfflineBanner: shows the offline message and an action |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-119 | OfflineBanner: renders nothing when online |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-120 | InstallPrompt: offers install and dismiss when the app can be installed |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-121 | InstallPrompt: renders nothing when the app cannot be installed |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-122 | ErrorState: explains the problem and offers one primary action |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-123 | ErrorState: shows no button without an action label |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-124 | ErrorState: shows the busy state of its action |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-125 | OfflinePage: is a full page with the wordmark, a plain explanation and one action |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-126 | SkeletonRows: announces loading once and hides the placeholder rows |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-127 | SkeletonRows: can drop the plates and set a label |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-128 | ConfirmDialog: states the consequences and offers a primary and a cancel action |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-129 | ConfirmDialog: uses the danger style for destructive actions |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-130 | ConfirmDialog: shows a busy confirm and locks cancel while sending |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-131 | ConfirmDialog: renders nothing while closed |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-132 | Restyled kit: makes the primary button follow the app accent with a tactile press |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-133 | Restyled kit: lets the shell show the wordmark with an app label |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-134 | Restyled kit: keeps the raised card available |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-135 | Restyled kit: puts an instruction under the empty state title |  | `frontend/packages/ui/components/kit/kit` |
| TC-UIK-136 | AppShell: provides the page landmarks and the single h1 |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-137 | AppShell: lets keyboard users skip to the content |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-138 | AppShell: only renders the bottom navigation when it has items |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-139 | AppShell: keeps the top bar and banners pinned together |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-140 | AppShell: includes the toast region unless turned off |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-141 | AppShell: lifts the toasts above the bottom navigation |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-142 | AppShell: respects the notch and the 360 px gutter |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-143 | AppShell: wraps a long title to two lines instead of overflowing |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-144 | BottomNavItem: is a 44 px link with an icon, a text label and no current page by default |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-145 | BottomNavItem: marks the current page with aria-current and a top bar, not colour alone |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-146 | BottomNavItem: shows a count badge such as the outbox size |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-147 | BottomNavItem: can render a different element or component |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-148 | Card: renders a titled section with a description, body and footer |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-149 | Card: defaults to the lane look without a shadow or rounded box |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-150 | Card: defaults to an h3 inside a div and omits empty regions |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-151 | Card: can drop its padding for edge-to-edge content |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-152 | Card: escapes a hostile title |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-153 | List and ListItem: is a list with an accessible name |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-154 | List and ListItem: supports an ordered list |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-155 | List and ListItem: makes a static row at least 44 px tall without a hover state |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-156 | List and ListItem: makes a button row interactive and keeps native attributes on the control |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-157 | List and ListItem: wraps a link child when asChild is set |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-158 | EmptyState: explains the empty list and offers actions |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-159 | EmptyState: takes a custom icon |  | `frontend/packages/ui/components/layout/layout` |
| TC-UIK-160 | Dialog: renders nothing while closed |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-161 | Dialog: is a labelled and described dialog when open |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-162 | Dialog: does not point aria-describedby at a missing description |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-163 | Dialog: offers a named 44 px close button and can hide it |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-164 | Dialog: covers the page with a scrim and uses the dialog elevation |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-165 | Dialog: centres on the screen by default |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-166 | Dialog: places a (each case) panel at the edge | Yes | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-167 | Dialog: renders its trigger in place and keeps the content out of it |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-168 | Dialog: escapes a hostile title |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-169 | Dialog: lets the caller extend the panel classes |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-170 | Sheet: opens from the bottom by default with the dialog semantics |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-171 | Sheet: slides in from the (each case) | Yes | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-172 | Sheet: forwards the trigger, footer, description and close label |  | `frontend/packages/ui/components/overlay/overlay` |
| TC-UIK-173 | Responsive class contracts: lets a long button label wrap and never grow past its container |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-174 | Responsive class contracts: keeps lane rows shrinkable |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-175 | Responsive class contracts: wraps banner text and its action |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-176 | Responsive class contracts: applies safe-area insets, gutters and a nav-aware toast offset in the shell |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-177 | Responsive class contracts: keeps the toast region inside the viewport |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-178 | Responsive class contracts: scrolls overlays inside the viewport |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-179 | Responsive class contracts: stacks dialog footer buttons full width on phones |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-180 | Responsive class contracts: keeps bottom nav labels and the sync pill on one line |  | `frontend/packages/ui/components/responsive` |
| TC-UIK-181 | SortableList: is a named ordered list with one row per item in order |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-182 | SortableList: offers a named up and down button for every item, so keyboard use is complete |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-183 | SortableList: disables the impossible moves at both ends |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-184 | SortableList: keeps the buttons and the drag handle 44 px |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-185 | SortableList: hides the pointer-only decoration from assistive technology |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-186 | SortableList: has a polite live region for move announcements |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-187 | SortableList: renders custom row content through the item slot |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-188 | SortableList: can hide the rank numbers and the drag handle |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-189 | SortableList: disables every control and the handle when disabled |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-190 | SortableList: accepts translated labels |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-191 | SortableList: renders an empty list without buttons |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-192 | SortableList: escapes item labels |  | `frontend/packages/ui/components/sortable/sortable` |
| TC-UIK-193 | Status registry: covers the volunteer-facing statuses of docs/11 with their exact labels |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-194 | Status registry: defines a label, a tone and an icon for every status |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-195 | Status registry: never gives two statuses the same label or the same icon |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-196 | StatusBadge: shows text and a hidden icon for (each case) (UX-03) | Yes | `frontend/packages/ui/components/status/status` |
| TC-UIK-197 | StatusBadge: keeps the status readable without its colour |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-198 | StatusBadge: supports sizes and extra classes |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-199 | Badge: uses the (each case) token pair | Yes | `frontend/packages/ui/components/status/status` |
| TC-UIK-200 | Badge: defaults to a neutral medium badge without an icon |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-201 | DepartmentChip: shows the short code and team name in the page foreground colour |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-202 | DepartmentChip: always outlines the swatch so white and yellow teams stay visible |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-203 | DepartmentChip: never applies a colour that is not a plain hex value |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-204 | DepartmentChip: works without a name or a colour |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-205 | DepartmentChip: escapes a hostile name |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-206 | SyncIndicator: is a status region with text and an icon for (each case) | Yes | `frontend/packages/ui/components/status/status` |
| TC-UIK-207 | SyncIndicator: shows how many items wait to send |  | `frontend/packages/ui/components/status/status` |
| TC-UIK-208 | Tabs: exposes a named tablist with a tab per trigger |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-209 | Tabs: marks only the selected tab and shows only its panel |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-210 | Tabs: links each panel to its tab |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-211 | Tabs: uses a default value when uncontrolled |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-212 | Tabs: keeps every tab a 44 px target and shows the selection with more than colour |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-213 | Tabs: disables a tab |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-214 | Tabs: lets the list scroll sideways instead of wrapping on a narrow phone |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-215 | Tabs: supports a vertical orientation |  | `frontend/packages/ui/components/tabs/tabs` |
| TC-UIK-216 | ThemeToggle: is a labelled radio group with system, light and dark |  | `frontend/packages/ui/components/theme/theme-toggle` |
| TC-UIK-217 | ThemeToggle: starts on the system preference |  | `frontend/packages/ui/components/theme/theme-toggle` |
| TC-UIK-218 | ThemeToggle: keeps every option a 44 px target with an icon and text |  | `frontend/packages/ui/components/theme/theme-toggle` |
| TC-UIK-219 | ThemeToggle: shows the selection with a fill and a heavier weight |  | `frontend/packages/ui/components/theme/theme-toggle` |
| TC-UIK-220 | ThemeToggle: can show icons only while keeping the names for screen readers |  | `frontend/packages/ui/components/theme/theme-toggle` |
| TC-UIK-221 | ThemeToggle: accepts translated labels |  | `frontend/packages/ui/components/theme/theme-toggle` |
| TC-UIK-222 | Public API of @sems/ui: exports the (each case) component | Yes | `frontend/packages/ui/index` |
| TC-UIK-223 | Public API of @sems/ui: exports the (each case) function | Yes | `frontend/packages/ui/index` |
| TC-UIK-224 | Public API of @sems/ui: does not export anything undefined |  | `frontend/packages/ui/index` |
| TC-UIK-225 | Cn: joins conditional classes |  | `frontend/packages/ui/lib/lib` |
| TC-UIK-226 | Cn: lets the last conflicting utility win |  | `frontend/packages/ui/lib/lib` |
| TC-UIK-227 | Cn: understands the project tokens |  | `frontend/packages/ui/lib/lib` |
| TC-UIK-228 | SanitizeHexColour: normalises valid colours |  | `frontend/packages/ui/lib/lib` |
| TC-UIK-229 | Tones: has a soft class pair for every tone |  | `frontend/packages/ui/lib/lib` |
| TC-UIK-230 | MoveItem: moves an item down and up |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-231 | MoveItem: never mutates its input |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-232 | MoveItem: returns an equal copy when nothing moves |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-233 | MoveItem: clamps the target into the list |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-234 | MoveItem: ignores an invalid source or target |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-235 | MoveItem: keeps duplicate values and object identity |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-236 | Index guards: validates an index against a length |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-237 | Index guards: knows the ends of the list |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-238 | IndexAtPoint: picks the row under the pointer |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-239 | IndexAtPoint: clamps above the first and below the last row |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-240 | Default labels: name the item in every control |  | `frontend/packages/ui/logic/reorder` |
| TC-UIK-241 | CountDecimals: counts the decimals of (each case) as (each case) | Yes | `frontend/packages/ui/logic/stepper` |
| TC-UIK-242 | ResolveStepperDecimals: uses the most precise of min, max and step |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-243 | ResolveStepperDecimals: honours an explicit decimals rule |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-244 | Rules validation: rejects the broken rules (each case) | Yes | `frontend/packages/ui/logic/stepper` |
| TC-UIK-245 | ValidateStepperValue: accepts values on the scale |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-246 | ValidateStepperValue: flags (each case) as (each case) | Yes | `frontend/packages/ui/logic/stepper` |
| TC-UIK-247 | ValidateStepperValue: checks the step from the minimum, not from zero |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-248 | ParseStepperText: parses plain, padded and comma decimals without float drift |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-249 | ParseStepperText: classifies "(each case)" | Yes | `frontend/packages/ui/logic/stepper` |
| TC-UIK-250 | ParseStepperText: rejects an off-step value that fits the decimals |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-251 | ParseStepperText: rejects decimals when the scale is whole numbers |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-252 | ParseStepperText: handles the three decimal raw score scale exactly |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-253 | FormatStepperValue: always shows the scale precision |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-254 | StepStepperValue: adds and subtracts one step without float drift |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-255 | StepStepperValue: clamps at the ends |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-256 | StepStepperValue: starts from the minimum when there is no value yet |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-257 | StepStepperValue: snaps an off-step value to the next aligned step |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-258 | StepStepperValue: never lands above the last aligned step |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-259 | StepStepperValue: recovers from values outside the range |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-260 | CanStepStepper: allows both directions when empty |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-261 | CanStepStepper: blocks the ends |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-262 | CanStepStepper: treats the last aligned step as the end |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-263 | StepperIssueMessage: describes every issue in plain words |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-264 | The input state machine: starts from the model value |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-265 | The input state machine: publishes a valid typed value and a null for anything else |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-266 | The input state machine: hides the issue until the field has been committed or stepped |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-267 | The input state machine: normalises the text on commit |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-268 | The input state machine: keeps the bad text and a null value on a failed commit |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-269 | The input state machine: steps from the current value and clears an issue |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-270 | The input state machine: follows an outside change but keeps typed text it caused itself |  | `frontend/packages/ui/logic/stepper` |
| TC-UIK-271 | CreateToastStore: adds a toast with defaults and returns its id |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-272 | CreateToastStore: gives every toast a distinct id |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-273 | CreateToastStore: dismisses itself after its duration |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-274 | CreateToastStore: keeps an error until it is dismissed |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-275 | CreateToastStore: keeps any toast with a zero duration |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-276 | CreateToastStore: dismisses only the toast asked for and ignores unknown ids |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-277 | CreateToastStore: drops the oldest toasts beyond the visible limit |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-278 | CreateToastStore: never allows a limit below one |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-279 | CreateToastStore: pauses and resumes the countdown with the time that is left |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-280 | CreateToastStore: ignores pause and resume for persistent or unknown toasts |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-281 | CreateToastStore: does not restart a countdown that is already running |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-282 | CreateToastStore: clears everything and cancels the timers |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-283 | CreateToastStore: never lets a stale timer remove a newer toast |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-284 | UseToasts: shares one store |  | `frontend/packages/ui/logic/toast` |
| TC-UIK-285 | ParseThemePreference: accepts the three preferences |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-286 | ParseThemePreference: falls back to system for (each case) | Yes | `frontend/packages/ui/theme/theme` |
| TC-UIK-287 | ResolveTheme: follows the system only for the system preference |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-288 | NextThemePreference: cycles through every preference and returns to the start |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-289 | CreateThemeStorage: reads and writes under the storage key |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-290 | CreateThemeStorage: survives a store that throws |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-291 | CreateThemeStorage: does nothing without a store |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-292 | CreateThemeController: follows the system by default and leaves the root untouched |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-293 | CreateThemeController: applies a stored preference on creation |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-294 | CreateThemeController: ignores a corrupt stored value |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-295 | CreateThemeController: persists and applies a manual choice, then clears it for system |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-296 | CreateThemeController: tracks system changes only while following the system |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-297 | CreateThemeController: cycles from the current preference |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-298 | CreateThemeController: stops listening once disposed |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-299 | CreateThemeController: works with no media query and no root, as on the server |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-300 | CreateThemeController: does not rely on the controller as this |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-301 | Legacy theme key: moves a stored public page choice to the shared key once |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-302 | Legacy theme key: prefers the shared key and drops a forged legacy value |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-303 | Theme-color: follows the chosen theme and returns to the media pair on system |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-304 | Theme-color: is synced by the controller on every change |  | `frontend/packages/ui/theme/theme` |
| TC-UIK-305 | Theme pre-paint script: is one script, copied byte for byte into both apps |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-306 | Theme pre-paint script: uses the shared storage key and the legacy public page key |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-307 | Theme pre-paint script: applies a stored choice and the matching theme colour before paint |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-308 | Theme pre-paint script: moves a legacy public page choice to the shared key once |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-309 | Theme pre-paint script: leaves the system choice, forged values and blocked storage alone |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-310 | Theme pre-paint script: loads before the app scripts on every surface |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-311 | Theme pre-paint script: takes every theme colour from the palette tokens |  | `frontend/packages/ui/theme/themeInit` |
| TC-UIK-312 | Tailwind with the UI tokens: scans the UI sources for the apps that import the tokens |  | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-313 | Tailwind with the UI tokens: finds a realistic number of class candidates in the components |  | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-314 | Tailwind with the UI tokens: resolves every utility the components use |  | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-315 | Tailwind with the UI tokens: generates (each case) with (each case) | Yes | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-316 | Tailwind with the UI tokens: rejects a token that does not exist |  | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-317 | Tailwind with the UI tokens: defines every variable the base layer reads |  | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-318 | Tailwind with the UI tokens: emits the theme variables so utilities follow the active theme |  | `frontend/packages/ui/tokens/tailwind` |
| TC-UIK-319 | Theme token sets: defines the same tokens in light and dark |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-320 | Theme token sets: keeps the system dark block identical to the manual dark block |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-321 | Theme token sets: overrides every colour in dark |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-322 | Theme token sets: maps every token to a Tailwind theme variable |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-323 | Theme token sets: uses the brand green for primary and the documented ink and dark values |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-324 | Theme token sets: text (each case) on (each case) reaches (each case):1 | Yes | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-325 | Theme token sets: component (each case) against (each case) reaches (each case):1 | Yes | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-326 | Contrast helper: matches the ratios published in docs/16 |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-327 | Base layer: respects reduced motion and draws a visible focus ring |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-328 | Base layer: uses the system font stack and requests no web fonts |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-329 | Component sources: scans the components |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-330 | Component sources: hard-codes no colour value |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-331 | Component sources: uses no Tailwind palette colour, only the tokens |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-332 | Component sources: never uses an arbitrary colour value |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-333 | Component sources: relies on tokens instead of the dark variant |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-334 | Component sources: never injects raw HTML |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-335 | Component sources: requests no remote asset |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-336 | Component sources: carries no code comments |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-337 | Component sources: (each case) on (each case) reaches (each case):1 | Yes | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-338 | App accent identity: defaults to the NDDU green and leads with gold in the judge app |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-339 | App accent identity: declares the numeral scale, easing and radii |  | `frontend/packages/ui/tokens/tokens` |
| TC-UIK-340 | App accent identity: animates only transform and opacity |  | `frontend/packages/ui/tokens/tokens` |

## Public page

Tests for the public ranking page: reading and checking the published standings, polling for updates, showing ties, percentages and corrections, and what the page shows when it is offline or a refresh fails.

Table: Test cases in the Public page area {widths=14,58,8,20}
| ID | What we check | Data | File |
|---|---|---|---|
| TC-PPG-001 | LandingPage: renders the navigation anchors and every section |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-002 | LandingPage: shows the organisations with logos that reserve their true size |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-003 | LandingPage: lists the organisations in the order a result travels |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-004 | LandingPage: says in one sentence how a result is verified and released |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-005 | LandingPage: links the staff panels and the apps in the footer |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-006 | LandingPage: keeps the empty state and the static sections without a snapshot |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-007 | LandingPage: carries no manifest or service worker reference |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-008 | LandingPage: drops the results anchor until a snapshot exists |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-009 | LandingPage: places each bib along its lane by its share of the leader points |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-010 | LandingPage: has no marquee ticker, no duplicated result list and no reveal hooks |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-011 | LandingPage: keeps the page as one h1 with section titles at h2 |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-012 | LandingNav: marks the active section for assistive technology |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-013 | FaqSection: renders each question as a native disclosure with its answer |  | `resources/js/components/landing/LandingPage` |
| TC-PPG-014 | AnimatedPoints: renders the final value on the server so it is visible without scripts |  | `resources/js/components/public/AnimatedPoints` |
| TC-PPG-015 | SafeHex: accepts six digit colors in any case and normalises them |  | `resources/js/components/public/colors` |
| TC-PPG-016 | SafeHex: refuses anything else, so no style rule can be injected |  | `resources/js/components/public/colors` |
| TC-PPG-017 | ContrastRatio: is 21 between black and white and 1 between equal colors |  | `resources/js/components/public/colors` |
| TC-PPG-018 | ContrastRatio: matches the ratios published in docs/16 |  | `resources/js/components/public/colors` |
| TC-PPG-019 | ReadableText: keeps the preferred text color when it is readable |  | `resources/js/components/public/colors` |
| TC-PPG-020 | ReadableText: replaces a preferred color that is not readable |  | `resources/js/components/public/colors` |
| TC-PPG-021 | ReadableText: chooses black or white when there is no preferred color |  | `resources/js/components/public/colors` |
| TC-PPG-022 | ReadableText: has no answer without a usable fill |  | `resources/js/components/public/colors` |
| TC-PPG-023 | ReadableText: always reaches the required contrast |  | `resources/js/components/public/colors` |
| TC-PPG-024 | ChipPaint: paints the five departments of the docs with readable text |  | `resources/js/components/public/colors` |
| TC-PPG-025 | ChipPaint: fixes unreadable text |  | `resources/js/components/public/colors` |
| TC-PPG-026 | ChipPaint: paints nothing from a color it cannot trust |  | `resources/js/components/public/colors` |
| TC-PPG-027 | StripePaint: paints the stripe from the fill and keeps the outline for light teams |  | `resources/js/components/public/colors` |
| TC-PPG-028 | StripePaint: paints no stripe without a trusted fill |  | `resources/js/components/public/colors` |
| TC-PPG-029 | Motion helpers: clamps and eases between zero and one |  | `resources/js/components/public/motion` |
| TC-PPG-030 | Motion helpers: tweens to the exact target at the end |  | `resources/js/components/public/motion` |
| TC-PPG-031 | Motion helpers: measures scroll progress without dividing by zero |  | `resources/js/components/public/motion` |
| TC-PPG-032 | Motion helpers: picks the last section whose top passed the reading line |  | `resources/js/components/public/motion` |
| TC-PPG-033 | Motion helpers: keeps the reading line near the top in a tall viewport |  | `resources/js/components/public/motion` |
| TC-PPG-034 | Motion helpers: places a lane marker by share of the leading points |  | `resources/js/components/public/motion` |
| TC-PPG-035 | Motion helpers: treats a missing media query API as reduced motion |  | `resources/js/components/public/motion` |
| TC-PPG-036 | First view: puts the lanes before any other section and has no hero |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-037 | First view: lists the departments in rank order in a labelled ordered list |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-038 | First view: keeps the Final badge out of the heading |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-039 | First view: shows rank, points with one decimal, medals and events counted |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-040 | First view: shows the updated time in Manila time with a polite live region |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-041 | First view: shows the date when the update is not from today |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-042 | First view: keeps the skip link and the landmarks |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-043 | Percentage-based first view: names the method and words the race in percentage points |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-044 | Percentage-based first view: says nothing about a method for accumulated points |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-045 | Leaderboard: marks only the leader with the gold lane |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-046 | Leaderboard: states a tie with the departments involved and keeps both gold |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-047 | Leaderboard: gives each lane its gap to the leader and the leader says it leads |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-048 | Leaderboard: gives tied leaders no gap and keeps the others measured from them |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-049 | Leaderboard: runs the lanes on the overall score of a percentage-based edition |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-050 | Leaderboard: does not crown anyone when everyone shares rank one |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-051 | Leaderboard: renders a single department without a leader highlight |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-052 | Leaderboard: counts one event in the singular |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-053 | Leaderboard: keeps long names and very large numbers whole |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-054 | Leaderboard: says how far a department moved with words and not only an arrow |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-055 | Leaderboard: shows no movement when there is none |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-056 | Leaderboard: encodes text that came from the data |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-057 | States: explains that standings will appear before the first release |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-058 | States: draws a skeleton that is hidden from screen readers |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-059 | States: shows the empty state alone before the page has loaded |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-060 | States: shows the offline banner with the time of the last update |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-061 | States: shows a plain offline banner when there is nothing to show |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-062 | States: shows the fetch error and keeps the last data when there is one |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-063 | States: prefers the offline banner to the error line |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-064 | States: warns when the page has not refreshed for a while |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-065 | States: stays quiet while all is well |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-066 | States: shows the Final tag for a closed edition and not for an open one |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-067 | States: shows the note lines of the snapshot |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-068 | States: says when no standing or result exists yet |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-069 | Results: lists recent results on a timeline with the corrected tag and previous ranks |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-070 | Results: drops the previous ranks after a day |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-071 | Results: shows every place of each event with the team name next to the code |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-072 | Results: shows the latest six results and offers the earlier ones |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-073 | Results: falls back to the code when a result names an unknown department |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-074 | Results: encodes event names that came from the data |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-075 | TV mode: drops the navigation and the footer and shows a clock and the stamp |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-076 | TV mode: shows all five lanes and nothing below them, without repeating the title |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-077 | TV mode: offers the switch in the normal header |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-078 | Chrome: draws team colors only as the stripe of a white bib plate |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-079 | Chrome: keeps the code in plate ink and never writes an untrusted color |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-080 | Chrome: renders the code as text so color is never the only signal |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-081 | Chrome: offers the other theme with an accessible name |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-082 | Chrome: states that the page holds no cookies and no personal data |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-083 | Chrome: sets no inline html and no third party request |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-084 | Race track: draws a points scale from zero to the leader and hides it from screen readers |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-085 | Race track: draws no scale when nobody has points |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-086 | Race track: states the race in a sentence and shows that the page is live |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-087 | Race track: stands the first three places of a result on a podium and lists the rest |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-088 | Race track: marks a result released in the last half hour as just released |  | `resources/js/components/public/Scoreboard` |
| TC-PPG-089 | ParseSnapshot: accepts the document of docs/14 |  | `resources/js/components/public/snapshot` |
| TC-PPG-090 | ParseSnapshot: accepts an empty document |  | `resources/js/components/public/snapshot` |
| TC-PPG-091 | ParseSnapshot: refuses what is not an object |  | `resources/js/components/public/snapshot` |
| TC-PPG-092 | ParseSnapshot: refuses a document without (each case) | Yes | `resources/js/components/public/snapshot` |
| TC-PPG-093 | ParseSnapshot: refuses wrong types and impossible values |  | `resources/js/components/public/snapshot` |
| TC-PPG-094 | ParseSnapshot with an overall scoring method: reads a document without a scoring method as accumulated points |  | `resources/js/components/public/snapshot` |
| TC-PPG-095 | ParseSnapshot with an overall scoring method: reads a percentage-based document with every overall score |  | `resources/js/components/public/snapshot` |
| TC-PPG-096 | ParseSnapshot with an overall scoring method: refuses an unknown scoring method, a score that is not a number and a percentage row without a score |  | `resources/js/components/public/snapshot` |
| TC-PPG-097 | IsNewer: accepts the first document and an equal or newer version |  | `resources/js/components/public/snapshot` |
| TC-PPG-098 | IsNewer: refuses an older version of the same edition |  | `resources/js/components/public/snapshot` |
| TC-PPG-099 | IsNewer: accepts any version of another edition |  | `resources/js/components/public/snapshot` |
| TC-PPG-100 | Formatting: shows points with one decimal |  | `resources/js/components/public/snapshot` |
| TC-PPG-101 | Formatting: shows the clock of Manila whatever the offset of the input |  | `resources/js/components/public/snapshot` |
| TC-PPG-102 | Formatting: shows midnight as 00 and not 24 |  | `resources/js/components/public/snapshot` |
| TC-PPG-103 | Formatting: shows only the clock for today and the date for another day |  | `resources/js/components/public/snapshot` |
| TC-PPG-104 | Formatting: decides the day in Manila and not in the browser zone |  | `resources/js/components/public/snapshot` |
| TC-PPG-105 | Formatting: shows nothing for a time it cannot read |  | `resources/js/components/public/snapshot` |
| TC-PPG-106 | Formatting: describes ranks and counts |  | `resources/js/components/public/snapshot` |
| TC-PPG-107 | PreviousRanksFor: keeps the previous ranks for less than 24 hours |  | `resources/js/components/public/snapshot` |
| TC-PPG-108 | PreviousRanksFor: drops them from 24 hours on |  | `resources/js/components/public/snapshot` |
| TC-PPG-109 | PreviousRanksFor: honours another window |  | `resources/js/components/public/snapshot` |
| TC-PPG-110 | PreviousRanksFor: shows nothing for a ranking that was not corrected or has no previous ranks |  | `resources/js/components/public/snapshot` |
| TC-PPG-111 | Live helpers: words the age of the last check |  | `resources/js/components/public/snapshot` |
| TC-PPG-112 | Live helpers: reports staleness only past the threshold |  | `resources/js/components/public/snapshot` |
| TC-PPG-113 | Live helpers: computes movement between two snapshots |  | `resources/js/components/public/snapshot` |
| TC-PPG-114 | Live helpers: writes ordinals |  | `resources/js/components/public/snapshot` |
| TC-PPG-115 | RaceSummary: names the leader, the chaser and the margin in words |  | `resources/js/components/public/snapshot` |
| TC-PPG-116 | RaceSummary: says when the leaders are level |  | `resources/js/components/public/snapshot` |
| TC-PPG-117 | RaceSummary: words the margin of a percentage-based edition in percentage points |  | `resources/js/components/public/snapshot` |
| TC-PPG-118 | RaceSummary: gives a lone department its points and stays empty without standings |  | `resources/js/components/public/snapshot` |
| TC-PPG-119 | IsFreshRelease: marks a release from the last half hour as fresh |  | `resources/js/components/public/snapshot` |
| TC-PPG-120 | IsFreshRelease: drops the mark after half an hour, for a future time and for a bad date |  | `resources/js/components/public/snapshot` |
| TC-PPG-121 | UseSnapshotPolling: asks at once, then every 30 seconds with the entity tag it was given |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-122 | UseSnapshotPolling: takes a newer document and keeps the one it has when nothing changed |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-123 | UseSnapshotPolling: ignores an older document served by a stale cache and keeps asking with its own tag |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-124 | UseSnapshotPolling: does not ask while the tab is hidden and asks at once when it is shown again |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-125 | UseSnapshotPolling: does not ask while offline, says so, and asks at once when the connection returns |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-126 | UseSnapshotPolling: goes offline when the connection drops between two polls |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-127 | UseSnapshotPolling: keeps the last data on a network error and backs off 60, 120, 240 and at most 300 seconds |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-128 | UseSnapshotPolling: treats a server error and a document it cannot read as errors and keeps the last data |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-129 | UseSnapshotPolling: treats not found as nothing released yet and not as an error |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-130 | UseSnapshotPolling: gives up on a request that hangs |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-131 | UseSnapshotPolling: never has two requests in flight |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-132 | UseSnapshotPolling: spreads the interval by up to ten percent either way |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-133 | UseSnapshotPolling: waits one interval before the first request when told not to ask at once |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-134 | UseSnapshotPolling: stops cleanly: no timer, no listener, and the request in flight is cancelled |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-135 | UseSnapshotPolling: ignores a second start |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-136 | UseSnapshotPolling: records when it last heard from the server |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-137 | Browser adapters: reads the visibility of a document and follows its changes |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-138 | Browser adapters: reads the connection of a window and follows both events |  | `resources/js/components/public/useSnapshotPolling` |
| TC-PPG-139 | UseTheme: follows the system until the viewer chooses |  | `resources/js/components/public/useTheme` |
| TC-PPG-140 | UseTheme: restores a stored choice and applies it to the root |  | `resources/js/components/public/useTheme` |
| TC-PPG-141 | UseTheme: ignores a stored value that is not a theme |  | `resources/js/components/public/useTheme` |
| TC-PPG-142 | UseTheme: toggles against what is shown and remembers it |  | `resources/js/components/public/useTheme` |
| TC-PPG-143 | UseTheme: keeps working when the storage throws |  | `resources/js/components/public/useTheme` |
| TC-PPG-144 | UseTheme: keeps working when the storage refuses a write |  | `resources/js/components/public/useTheme` |
| TC-PPG-145 | UseTheme: keeps working when the media query is not available |  | `resources/js/components/public/useTheme` |
| TC-PPG-146 | UseTheme: shares the kit storage key and moves the old public key once |  | `resources/js/components/public/useTheme` |
| TC-PPG-147 | UseTheme: sets the browser theme colour to the chosen theme |  | `resources/js/components/public/useTheme` |
| TC-PPG-148 | Ranking page: asks the generated route for the endpoint it polls |  | `resources/js/pages/Ranking` |
| TC-PPG-149 | Ranking page: titles the page and sets the share card tags from the edition |  | `resources/js/pages/Ranking` |
| TC-PPG-150 | Ranking page: uses a generic title before the first release |  | `resources/js/pages/Ranking` |
| TC-PPG-151 | Ranking page: renders the board for a valid snapshot |  | `resources/js/pages/Ranking` |
| TC-PPG-152 | Ranking page: shows the empty state instead of breaking on a document it does not understand |  | `resources/js/pages/Ranking` |
| TC-PPG-153 | Ranking page: points the share card at the SEMS share image with its size and text |  | `resources/js/pages/Ranking` |


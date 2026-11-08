# Standards research for the SEMS SSDLC documents

Research date: 2026-11-05. Every source key below is an entry in `docs/ssdlc/source/data/references.json`. Facts marked "not confirmed" could not be checked against a source opened or returned in search on that date. Where an official page refused access (PMI, ISO, privacy.gov.ph web pages), the fact was confirmed from the standard's own preview, an official PDF reached another way, or a quoted official decision, and the note says so.

## Editions at a glance

| Standard | Current edition | Status on 2026-11-05 | Key |
|---|---|---|---|
| PMBOK Guide | Eighth Edition, 2025 (Kindle 13 Nov 2025, print Jan 2026 per search) | Current; 7th edition (2021) superseded | pmi-pmbok-8, pmi-pmbok-7 |
| ISO/IEC/IEEE 29148 | 2018 | Current | iso-iec-ieee-29148-2018 |
| OWASP ASVS | 5.0.0, 30 May 2025 | Current stable | owasp-asvs-5 |
| IEEE 1016 | 2009 | Current (no newer edition found) | ieee-1016-2009 |
| C4 model | Undated website | Current | c4-model |
| NIST SP 800-218 SSDF | v1.1, February 2022 (final) | Current final; v1.2 is an Initial Public Draft (SP 800-218r1 ipd, 17 Dec 2025, comments closed 30 Jan 2026). No final v1.2 found | nist-sp-800-218, nist-sp-800-218r1-ipd |
| Microsoft SDL | 10 practices on the current web page (undated) | Current | microsoft-sdl |
| OWASP SAMM | v2.0, 31 Jan 2020 | Current | owasp-samm-2 |
| OWASP Top 10 | 2025 | Final on top10.owasp.org. Release candidate 6 Nov 2025 and final January 2026 per secondary sources (exact final date not confirmed on the OWASP site) | owasp-top-10-2025 |
| OWASP WSTG | v4.2 | Current stable; v5.0 in development | owasp-wstg |
| ISO 31000 | 2018 | Current (ISO page refused access; status not confirmed beyond search) | iso-31000-2018 |
| NIST SP 800-30 | Rev. 1, September 2012 | Current | nist-sp-800-30r1 |
| NIST SP 800-61 | Rev. 3, April 2025 | Current, supersedes Rev. 2 (2012) | nist-sp-800-61r3 |
| NIST SP 800-34 | Rev. 1, May 2010 (updated 11 Nov 2010) | Current | nist-sp-800-34r1 |
| ISO/IEC/IEEE 29119-3 | 2021 | Current | iso-iec-ieee-29119-3-2021 |
| RA 10173 | 2012 (approved 15 Aug 2012) | In force | ra-10173 |
| IRR of RA 10173 | Promulgated 24 Aug 2016, consolidated "as amended" PDF 2023 | In force | ra-10173-irr |
| NPC Circular 16-03 | 15 Dec 2016 | In force; supplemented by NPC Advisory 2026-02 (11 May 2026). No superseding circular found | npc-circular-16-03, npc-advisory-2026-02 |
| NPC Circular 2023-06 | Adopted 1 Dec 2023 per search, effective 30 Mar 2024 | In force, repeals Circular 16-01 | npc-circular-2023-06-faq |
| NPC Advisory 2017-03 (PIA) | 31 Jul 2017 | In force. Search results mention a 2026 NPC consultation on replacement PIA guidelines (not confirmed on an NPC page) | npc-advisory-2017-03 |
| NPC Advisory 2017-01 (DPO) | 14 Mar 2017 per search | In force | npc-advisory-2017-01 |
| NPC Circular 2022-04 (registration) | 5 Dec 2022, effective 11 Jan 2023 per search | In force, supersedes Circular 17-01 | npc-circular-2022-04 |
| WCAG | 2.2, W3C Recommendation 5 Oct 2023 (date from general knowledge, not confirmed in this session), current version dated 12 Dec 2024 | Current | wcag-22 |
| Semantic Versioning | 2.0.0 | Current | semver-2 |
| Conventional Commits | 1.0.0 | Current | conventional-commits-1 |
| Keep a Changelog | 1.1.0 | Current | keep-a-changelog |
| ADR | Nygard, 15 Nov 2011 | Reference practice | nygard-adr |
| ISO/IEC/IEEE 14764 | 2022 (edition 3) | Current | iso-iec-ieee-14764-2022 |
| ITIL | ITIL 4 practices (change enablement, release management, deployment management) | Current; edition year not confirmed on an opened page | itil-4-change-enablement |

## 1. Project charter

Outline:
- Document control (identifier, version, status, approval authority, change history)
- Project purpose and justification (business need, link to the intramurals mandate)
- Measurable objectives and success criteria
- High-level scope: in scope, out of scope, key deliverables
- High-level requirements
- Assumptions and constraints
- High-level risks
- Summary milestone schedule
- Summary budget and resources
- Key stakeholders and governance (sponsor, owner, decision makers)
- Project manager authority and responsibilities
- High-level WBS (level 1 and 2)
- RACI for major deliverables
- Approval and sign-off

Standards: pmi-pmbok-8, pmi-pmbok-7, project-charter-overview, pmi-wbs-practice-standard.

Notes:
- The charter formally authorises the project and gives the project manager authority over resources; its content list (purpose, objectives and success criteria, deliverables and requirements, assumptions and constraints, risks, milestones, budget, stakeholders, PM authority) comes from the PMBOK tradition. The eighth edition reintroduced process guidance in five focus areas, but its exact charter wording was not confirmed (PMI pages refused access).
- Write objectives so they can be measured at closure (SMART), and tie each to an acceptance check.
- A WBS must follow the 100 percent rule: the children of each element sum to all of the parent's work, and nothing outside scope appears (pmi-wbs-practice-standard).
- A RACI matrix gives exactly one Accountable per deliverable or decision. No authoritative RACI standard was opened; the rule is common practice (not confirmed against a PMI page).
- Keep the charter short; detail belongs in the plans it authorises.

## 2. Feasibility study

Outline:
- Document control
- Problem statement and current situation (manual scoring, paper tallies)
- Objectives and evaluation criteria
- Options considered (do nothing, spreadsheet, off-the-shelf, custom build)
- Operational concept (who uses the system, when, where)
- Technical feasibility (stack, hosting, network on event day)
- Operational feasibility (staff skills, training, paper fallback)
- Schedule feasibility (critical path to the event)
- Economic feasibility (costs, effort, value)
- Legal and privacy feasibility (RA 10173, NPC registration need)
- Risks of each option
- Recommendation and decision record

Standards: iso-iec-ieee-29148-2018 (Annex A System operational concept, Annex B Concept of operations), pmi-pmbok-8, nist-sp-800-34r1 (BIA thinking for availability needs), npc-circular-2022-04.

Notes:
- No single international standard prescribes a feasibility study outline (not confirmed that one exists). The structure above combines the PMBOK business case idea with the 29148 operational concept annexes.
- State evaluation criteria before scoring options, so the recommendation is traceable.
- Include the "do nothing" option as a baseline.
- Record the privacy registration test from NPC Circular 2022-04 Section 5 (250 employees, sensitive personal information of 1,000 or more individuals, or likely risk to rights and freedoms) as a feasibility input.
- Finish with an explicit decision and who made it (an ADR style record works).

## 3. Stakeholder register and communication management plan

Outline (stakeholder register):
- Identification information: name or group, organisational position, role in the project, contact channel
- Assessment information: major requirements, main expectations, potential influence, phase of most interest
- Classification: internal or external, supporter, neutral or resistor, power and interest grid position
- Engagement level: current and desired

Outline (communication management plan):
- Stakeholder communication requirements
- Information to be communicated (content, format, level of detail)
- Sender, receiver and responsible person for each item
- Methods and channels
- Frequency and timing (including event day cadence)
- Escalation path and time frames
- Glossary of terms
- Method for updating the plan
- Constraints (language, confidentiality, data privacy)

Standards: pmi-pmbok-8, pmi-pmbok-7.

Notes:
- The three way grouping of register data (identification, assessment, classification) is the PMBOK convention (confirmed through search results that summarise the sixth edition; the eighth edition wording was not confirmed).
- Do not put personal data that is not needed in the register; use roles and official contacts (RA 10173 proportionality, ra-10173 Sec. 11).
- Give each communication item one owner and a frequency, and define event-day escalation separately from normal cadence.
- Link the register to the RACI and to the incident response contact list so names stay consistent.

## 4. Software requirements specification (SRS)

Outline (ISO/IEC/IEEE 29148:2018 clause 9.6, verbatim headings):
- 9.6.1 SRS overview
- 9.6.2 Purpose
- 9.6.3 Scope
- 9.6.4 Product perspective
  - 9.6.4.1 System interfaces
  - 9.6.4.2 User interfaces
  - 9.6.4.3 Hardware interfaces
  - 9.6.4.4 Software interfaces
  - 9.6.4.5 Communications interfaces
  - 9.6.4.6 Memory constraints
  - 9.6.4.7 Operations
  - 9.6.4.8 Site adaptation requirements
  - 9.6.4.9 Interfaces with services
- 9.6.5 Product functions
- 9.6.6 User characteristics
- 9.6.7 Limitations
- 9.6.8 Assumptions and dependencies
- 9.6.9 Apportioning of requirements
- 9.6.10 Specified requirements
- 9.6.11 External interfaces
- 9.6.12 Functions
- 9.6.13 Usability requirements
- 9.6.14 Performance requirements
- 9.6.15 Logical database requirements
- 9.6.16 Design constraints
- 9.6.17 Standards compliance
- 9.6.18 Software system attributes
- 9.6.19 Verification
- 9.6.20 Supporting information

Use cases and abuse cases sit under 9.6.12 Functions (or 9.6.20 Supporting information), each with: ID, name, actor, preconditions, main flow, alternate flows, postconditions, related requirements.

Standards: iso-iec-ieee-29148-2018, owasp-abuse-case-cheat-sheet, wcag-22, owasp-asvs-5.

Notes:
- Each requirement needs a unique ID, a single "shall" statement, a rationale, a priority and a verification method (29148 clause 9.6.19 Verification).
- Keep functional requirements testable and free of design; push design to the SDD.
- Usability requirements can cite WCAG 2.2 level AA success criteria by number.
- Pair important use cases with abuse cases ("a way to use a feature that was not expected by the implementer, allowing an attacker to influence the feature or outcome", owasp-abuse-case-cheat-sheet) and feed the selected ones into security requirements.
- 29148 also gives example outlines for BRS (8.2), StRS (8.3), SyRS (8.4) and SRS (8.5); the 9.6 content list is the detailed one.

## 5. Security requirements specification

Outline:
- Document control and scope
- Security objectives (confidentiality, integrity, availability, accountability) and the target ASVS level
- Applicable laws and policies (RA 10173, IRR Rule VI, NPC Circular 2023-06)
- Requirements by ASVS 5.0 chapter (V1 to V17, each marked applicable or not applicable with a reason)
- Abuse cases and the requirements they produce
- Mapping to OWASP Top 10:2025 categories
- Mapping to SSDF tasks (PW.1, PW.4, PW.5, PW.9)
- Verification method per requirement (test, review, analysis, demonstration)
- Exceptions and risk acceptance references

Standards: owasp-asvs-5, owasp-asvs-5-source, owasp-top-10-2025, nist-sp-800-218, owasp-abuse-case-cheat-sheet, ra-10173-irr, npc-circular-2023-06-faq.

Notes:
- Cite ASVS requirements in the version-pinned form `v5.0.0-<chapter>.<section>.<requirement>` (for example `v5.0.0-1.2.5`) so the reference survives later ASVS releases.
- Choose a level per the ASVS text: L1 is the minimum starting point, L2 is what "most applications should be striving to achieve", L3 is for the highest assurance. State which level SEMS targets and why.
- Mark chapters that do not apply (for example V10 OAuth and OIDC or V17 WebRTC, if unused) explicitly, with the reason, rather than omitting them.
- Every requirement must be verifiable and traced to at least one test case in the RTM.

## 6. System design document (SDD)

Outline (IEEE 1016-2009 Annex C template plus clause 5 viewpoints):
- Frontispiece: date of issue and status, issuing organisation, authorship, change history
- Introduction: purpose, scope, context, summary
- References
- Glossary
- Body:
  - Identified stakeholders and design concerns
  - Context viewpoint and view (C4 System Context diagram)
  - Composition viewpoint and view (C4 Container and Component diagrams)
  - Logical viewpoint and view
  - Dependency viewpoint and view
  - Information viewpoint and view (pointer to the database design document)
  - Patterns use viewpoint and view
  - Interface viewpoint and view (pointer to the interface control document)
  - Structure viewpoint and view
  - Interaction viewpoint and view (C4 Dynamic diagrams, sequence diagrams)
  - State dynamics viewpoint and view
  - Algorithm viewpoint and view (scoring and ranking engines)
  - Resource viewpoint and view (C4 Deployment diagram)
  - Design rationale (ADRs)

Standards: ieee-1016-2009, c4-model, nygard-adr.

Notes:
- IEEE 1016 clause 4 requires: SDD identification, design stakeholders and their concerns, design views, design viewpoints, design elements, design overlays, design rationale, and design languages. A conforming SDD selects the viewpoints that answer the identified concerns; not every viewpoint is mandatory.
- Use C4 diagrams as the notation for context, container, component and deployment views; C4 is notation independent, so label element types and technologies explicitly.
- Record design rationale as ADRs: Title, Context, Decision, Status (proposed, accepted, deprecated, superseded), Consequences. Number ADRs sequentially and never reuse numbers (nygard-adr).
- Map each view to the requirements it satisfies so the RTM can point to design.

## 7. Database design document

Outline:
- Document control and scope
- Data architecture overview (database engine and versions, environments)
- Conceptual and logical model (ER diagram)
- Physical model per table: purpose, columns, types, nullability, defaults, keys, indexes, constraints
- Data dictionary (one row per data element)
- Relationships and referential integrity rules
- Append-only and audit tables, retention rules
- Personal data inventory (which columns hold personal or sensitive personal information)
- Migration and versioning approach
- Backup, restore and archiving
- Access control to data (roles, least privilege)

Standards: ieee-1016-2009 (Information viewpoint), iso-iec-11179-1-2023, iso-iec-ieee-29148-2018 (9.6.15 Logical database requirements), ra-10173-irr, npc-advisory-2017-03 (personal data inventory and flows).

Notes:
- A data dictionary entry should give at least: name, definition, data type and length, allowed values or value domain, unit, nullability, default, source, owner, sensitivity class. ISO/IEC 11179 is the authoritative family for data element definition and naming (naming principles are in Part 5); the exact attribute list above is common practice, not confirmed as an ISO list.
- Use the glossary terms of the project for table and column descriptions so documents and code agree.
- Mark every column holding personal data and link it to the PIA personal data inventory (npc-advisory-2017-03 asks for an inventory and data flows from collection to disposal).
- State which rules are enforced by database constraints versus application validation.

## 8. Interface control document (ICD)

Outline (adapted from NASA IRD outline and NASA IDD minimum content):
- 1 Introduction: purpose and scope, precedence, responsibility and change authority
- 2 Documents: applicable documents, reference documents
- 3 Interfaces
  - 3.1 General: interface description, interface responsibilities, engineering units, tolerances and conversion (for SEMS: time zones, decimal precision)
  - 3.2 Interface requirements per interface:
    - Interface identifier, priority and type (request and response, real time push, file)
    - Data elements (name, format, units, range, precision)
    - Data element assemblies (messages, records, files)
    - Communication methods and protocols (HTTPS, WebSocket, authentication)
    - Error handling (problem details)
    - Versioning and compatibility
    - Security requirements of the interface
    - Traceability to system requirements
- Appendices: examples, schemas

Standards: nasa-ird-outline, nasa-swehb-idd, iso-iec-ieee-29148-2018 (9.6.4 and 9.6.11).

Notes:
- The NASA IRD outline is written for hardware and software systems; for a web system keep 3.2.6 "Software and Data" and drop mass, fluid and electrical sections.
- NASA SWEHB lists ten minimum items for an interface description: priority, interface type, individual data elements, data element assemblies, communication methods, protocols, physical compatibility, traceability, interface compatibility, safety-related specifications.
- An ICD is a controlled agreement: changes need the named change authority, so state who that is.
- No US DoD ICD data item description was opened; DoD outlines are not confirmed here.

## 9. Threat model

Outline:
- Document control: application name and version, description, owner, participants, reviewers
- Scope and the four questions (what are we working on, what can go wrong, what are we going to do about it, did we do a good enough job)
- System model: DFDs at levels 0 and 1, trust boundaries
- External dependencies
- Entry points and exit points with trust levels
- Assets
- Trust levels
- Threat identification: STRIDE per element table
- Abuse cases
- Risk rating per threat (OWASP Risk Rating)
- Responses: mitigate, eliminate, transfer, accept, with the control or requirement ID
- Validation: tests that prove each mitigation
- Residual risk and acceptance references
- Review log

Standards: owasp-threat-modeling-cheat-sheet, owasp-threat-modeling-process, threat-modeling-manifesto, microsoft-stride, microsoft-stride-per-element, owasp-abuse-case-cheat-sheet, owasp-risk-rating, owasp-top-10-2025.

Notes:
- STRIDE per element: External entity: S, R. Process: S, T, R, I, D, E. Data store: T, I, D, plus R when the store holds logs or audit records. Data flow: T, I, D. (Mapping confirmed through search results that reproduce the Microsoft and Shostack chart; Microsoft page not opened.)
- The OWASP STRIDE table pairs each threat with the property it violates: Spoofing and Authentication, Tampering and Integrity, Repudiation and Non-repudiation, Information Disclosure and Confidentiality, Denial of Service and Availability, Elevation of Privilege and Authorization.
- Treat the model as living (Manifesto value: "continuous refinement over a single delivery"); update it on every significant design change.
- Every accepted threat must point to a signed risk acceptance; every mitigated threat must point to a requirement and a test.

## 10. Risk management plan and risk register

Outline (plan):
- Scope, context and criteria (risk appetite, scales)
- Roles and responsibilities (risk owner, approver)
- Process: identification, analysis, evaluation, treatment, monitoring and review, recording and reporting, communication and consultation
- Likelihood scale, impact scale and matrix
- Treatment options and approval rules
- Review cadence and triggers
- Reporting format

Outline (register, one row per risk):
- ID, title, description (cause, event, consequence)
- Category and source (project, security, privacy, operational)
- Owner
- Inherent likelihood, impact, level
- Existing controls
- Treatment (accept, avoid, mitigate, share or transfer) and actions with due dates
- Residual likelihood, impact, level
- Status and last review date
- Links (threat IDs, open items, decisions)

Standards: iso-31000-2018, ncsu-iso-31000-summary, nist-sp-800-30r1, owasp-risk-rating.

Notes:
- ISO 31000:2018 has principles (clause 4), framework (clause 5) and process (clause 6). The process steps are communication and consultation; scope, context and criteria; risk assessment (identification, analysis, evaluation); risk treatment; monitoring and review; recording and reporting.
- NIST SP 800-30 Rev. 1 uses four steps: Prepare for Assessment, Conduct Assessment, Communicate Results, Maintain Assessment. Conduct has six tasks: identify threat sources (2-1), identify threat events (2-2), identify vulnerabilities and predisposing conditions (2-3), determine likelihood (2-4), determine impact (2-5), determine risk (2-6).
- NIST 800-30 scales are five levels: Very Low, Low, Moderate, High, Very High (semi-quantitative 0 to 4, 5 to 20, 21 to 79, 80 to 95, 96 to 100, or 0, 2, 5, 8, 10). Table I-2 combines likelihood and impact into a risk level. The low end of the 0 to 100 bands is from general knowledge of the document; only the 96 to 100 and 10 values were seen in the extracted text.
- NIST risk responses: "Accepting, avoiding, mitigating, sharing, or transferring risk" (800-30 glossary citing SP 800-39).
- Record residual risk after treatment and who accepted it; a risk with no owner is not managed.

## 11. Privacy impact assessment (PIA)

Outline (following NPC Advisory 2017-03 stages):
- Document control and statement of commitment (decision to conduct the PIA, resources, directive)
- Scope: the system or process assessed
- Participants: process owners, PIA team, DPO involvement
- Stakeholder involvement method
- Baseline information: records of processing activities, personal data inventory, personal data flows from collection to disposal, purpose and legal basis, data sharing and transfers
- Preliminary assessment of existing policies and security measures
- Control framework selected
- Risk identification (natural and human dangers)
- Risk evaluation based on impact and likelihood
- Proposed measures to address each risk
- Report and how results are communicated to internal and external stakeholders
- Integration of recommendations into the control framework
- Review schedule
- NPC registration and DPO notes

Standards: npc-advisory-2017-03, ra-10173, ra-10173-irr, npc-circular-2023-06-faq, npc-advisory-2017-01, npc-circular-2022-04.

Notes:
- The Advisory defines a PIA as "a process undertaken and used to evaluate and manage impacts on privacy of a particular program, project, process, measure, system or technology product". It prescribes no fixed format: "There is no prescribed standard or format for a PIA."
- Conduct the PIA for new systems "prior to their adoption, use, or implementation" and review it when processing changes.
- The PIC remains accountable even if the PIA is outsourced, and the DPO may recommend or take part in it.
- Ground the analysis on RA 10173 Sec. 11 principles (transparency, legitimate purpose, proportionality) and IRR Rule VI security measures (organisational, physical, technical).
- Record whether SEMS triggers mandatory NPC registration under Circular 2022-04 Section 5; if not, Section 6 requires either voluntary registration or a sworn declaration. Whether NDDU as PIC is already registered is not confirmed.
- NPC Advisory 2017-01: every PIC and PIP designates a DPO; a Compliance Officer for Privacy may perform some functions in specific cases; the DPO acts independently and is bound by confidentiality.

## 12. Secure development standard

Outline:
- Purpose, scope, roles
- Mapping to SSDF practices (PO, PS, PW, RV) with the SEMS implementation of each task
- Secure coding rules (input validation, output encoding, parameterised queries, authorization checks)
- Dependency and supply chain rules (approved packages, audits, lockfiles)
- Code review and static analysis rules
- Secrets management
- Build, CI gates and release integrity
- Secure defaults and configuration
- Vulnerability intake, triage and remediation SLAs
- Training
- Exceptions process

Standards: nist-sp-800-218, nist-sp-800-218r1-ipd, microsoft-sdl, owasp-samm-2, owasp-asvs-5, owasp-top-10-2025.

Notes:
- Base the standard on SSDF v1.1 (final). Mention v1.2 only as a draft (adds PO.6 "Define and Implement a Continuous Process Improvement Plan" and PS.4 "Updates Are Robust and Reliable").
- For each SSDF practice state what SEMS does, the evidence (file, CI job, test), and the gap if any.
- Use SAMM to state current and target maturity per practice (levels 1 to 3), not to replace the SSDF mapping.
- Keep the Microsoft SDL ten practices as a cross-check list, especially "Secure the software supply chain" and "Perform security design review and threat modeling".

## 13. Test plan

Outline (ISO/IEC/IEEE 29119-3:2021 clause 7.2, verbatim headings):
- Common information (5.2): unique identifier, issuing organization, approval authority, change history, status, introduction, scope, references, glossary
- 7.2.2 Context of testing
- 7.2.3 Assumptions and constraints
- 7.2.4 Stakeholders
- 7.2.5 Testing communication
- 7.2.6 Risk register
- 7.2.7 Test strategy
- 7.2.8 Testing activities and estimates
- 7.2.9 Staffing
- 7.2.10 Schedule

Standards: iso-iec-ieee-29119-3-2021, owasp-wstg, owasp-wstg-4-2, owasp-asvs-5, wcag-22.

Notes:
- The test strategy should name test levels and types (unit, feature, architecture, access matrix, end to end, security, accessibility, performance, UAT), entry and exit criteria, and completion criteria.
- The plan's risk register is product and project risk for testing; link it to the main risk register instead of duplicating.
- Security testing follows WSTG v4.2 categories; ASVS gives the pass criteria.
- 29119-3 also defines a test status report (7.3) and test completion report (7.4: overview, summary of testing performed, deviations from planned testing, test completion evaluation, factors that blocked progress, test measures, residual risks, test deliverables, reusable test assets, lessons learned).

## 14. Test case specification and catalogue

Outline (29119-3 clause 8.3 and related):
- Common information (5.2)
- 8.3.2 Test coverage items
- 8.3.3 Test cases, each with: unique identifier, objective, priority, traceability, preconditions, inputs, expected results, actual results and test result (8.9)
- Test procedure specification (8.4): unique identifier, objective, priority, start up, ordered test cases, relationship to other procedures, stop and wrap up
- Test data requirements (8.5) and test environment requirements (8.6)
- Test execution log (8.10) and test incident report (8.11: timing information, originator, context, description of the incident, originator's assessment of severity, originator's assessment of priority, risk, status of the incident)

Standards: iso-iec-ieee-29119-3-2021, owasp-wstg-4-2, owasp-asvs-5.

Notes:
- The per-test-case fields listed (objective, priority, traceability, preconditions, inputs, expected results) follow the 29119-3 test case concept; the full field list of clause 8.3.3 was not readable in the preview, so treat the list as recommended, not quoted.
- Group security cases by WSTG category and cite the ASVS requirement each verifies.
- For automated tests, the catalogue can point to the test file and name instead of copying steps.

## 15. Requirements traceability matrix (RTM)

Outline:
- Requirement ID and short text (from SRS and security requirements)
- Source (stakeholder need, law, threat, abuse case)
- Design element (SDD view, ADR)
- Implementation reference (feature, class or route)
- Test case IDs
- Verification status and evidence
- Risk or threat IDs

Standards: iso-iec-ieee-29148-2018, iso-iec-ieee-29119-3-2021 (traceability in test models and cases), nasa-swehb-idd (traceability item).

Notes:
- Trace both ways: every requirement to at least one test, every test to at least one requirement.
- Include security requirements and abuse cases in the same matrix so gaps show.
- Keep IDs stable; never reuse a retired ID.
- No standalone standard for RTM layout was found; the columns are common practice (not confirmed as a standard list).

## 16. Configuration and change management plan

Outline:
- Scope and configuration items (code, migrations, environment templates, documents)
- Identification and naming (branches, tags, versions)
- Version control rules (commit format, review, protected branches)
- Change types and authority (standard, normal, emergency) and the change record
- Change assessment (risk, impact, rollback)
- Release numbering (SemVer)
- Changelog and release notes (Keep a Changelog)
- Baselines and audits
- Freeze periods (event freeze)
- Tools

Standards: itil-4-change-enablement, semver-2, conventional-commits-1, keep-a-changelog, nygard-adr, nist-sp-800-218 (PS.1, PS.2, PS.3).

Notes:
- ITIL 4 change enablement aims to "maximize the number of successful service and product changes by ensuring that risks have been properly assessed, authorizing changes to proceed, and managing the change schedule" (wording confirmed through search results). It distinguishes standard (pre-authorised, low risk), normal (assessed and authorised) and emergency (expedited, reviewed after) changes, each with a defined change authority.
- SemVer: MAJOR for incompatible API changes, MINOR for backward compatible functionality, PATCH for backward compatible fixes; "Major version zero (0.y.z) is for initial development. Anything MAY change at any time."
- Conventional Commits: `<type>[optional scope]: <description>`; `feat` maps to MINOR, `fix` to PATCH, `!` or a `BREAKING CHANGE:` footer to MAJOR. The project's own commit rule (`type: [SEMS-#] Action item`) should be described as the local variant.
- Keep a Changelog 1.1.0 change types: Added, Changed, Deprecated, Removed, Fixed, Security, with an Unreleased section at the top.

## 17. Deployment and release plan

Outline:
- Release scope and version
- Environments (local, staging, production) and their configuration
- Pre-release checklist (gates, backups, approvals)
- Deployment steps with owners and timings
- Verification after deployment (smoke tests, health checks)
- Rollback plan and decision criteria
- Communication before, during and after release
- Release notes
- Post-release review

Standards: itil-4-change-enablement (release management and deployment management practices), semver-2, keep-a-changelog, nist-sp-800-218 (PS.2, PS.3), nist-sp-800-34r1.

Notes:
- ITIL 4 separates release management (making new or changed services available) from deployment management (moving components into environments); keep both concerns visible in the plan (practice names confirmed through search results; definitions not quoted).
- Every release needs a tested rollback path and a named go or no-go decision maker.
- Archive each release with its integrity data (SSDF PS.3 "Archive and Protect Each Software Release").
- Schedule the production release outside event hours and inside the change freeze rules.

## 18. Incident response and continuity plan

Outline:
- Purpose, scope, roles (incident lead, DPO, technical lead, communications)
- Preparation (Govern, Identify, Protect activities per CSF 2.0)
- Detection and analysis (sources, severity classes)
- Response: containment, eradication, communication
- Recovery
- Lessons learned and improvement
- Personal data breach procedure (NPC timing, content of notification, documentation, annual report)
- Business impact analysis (processes, MTD, RTO, RPO, recovery priorities)
- Contingency strategies (paper fallback, backup host)
- Activation and notification, recovery, reconstitution phases
- Contact list
- Testing, training and exercises
- Plan maintenance

Standards: nist-sp-800-61r3, nist-sp-800-34r1, ra-10173, ra-10173-irr, npc-circular-16-03, npc-bn-20-157, npc-advisory-2026-02.

Notes:
- SP 800-61 Rev. 3 replaces the old four phase life cycle with one based on CSF 2.0: Govern, Identify and Protect are preparation activities; Detect, Respond and Recover are the incident response itself; the Improvement category (ID.IM) feeds lessons learned into all Functions.
- SP 800-34 Rev. 1 seven step process: develop the contingency planning policy; conduct the BIA; identify preventive controls; create contingency strategies; develop an information system contingency plan; ensure plan testing, training, and exercises; ensure plan maintenance. BIA steps: determine mission/business processes and recovery criticality; identify resource requirements; identify recovery priorities for system resources.
- SP 800-34 definitions: MTD "represents the total amount of time the system owner/authorizing official is willing to accept for a mission/business process outage or disruption"; RTO "defines the maximum amount of time that a system resource can remain unavailable before there is an unacceptable impact"; RPO "represents the point in time, prior to a disruption or system outage, to which mission/business process data can be recovered". The RTO must normally be shorter than the MTD.
- Put the NPC breach clock in the plan as a timeline from discovery (see the breach timing section below).

## 19. UAT plan

Outline:
- Purpose and scope (which roles accept which functions)
- Acceptance criteria per role (SSG, COA, TVP, volunteers, judges)
- UAT participants and their responsibilities
- Environment and data (rehearsal edition, demo data)
- Scenarios and scripts traced to requirements
- Schedule (rehearsal and training window)
- Defect handling and severity rules
- Entry and exit criteria
- Sign-off form (accept, accept with conditions, reject; name, role, date)

Standards: acceptance-testing-overview, iso-iec-ieee-29119-3-2021, iso-iec-ieee-29148-2018.

Notes:
- UAT is "formal testing conducted to determine whether a system satisfies acceptance criteria and enables users to decide whether to accept the system" (ISTQB definition, confirmed through search results only).
- Write scenarios in the users' own vocabulary and run them on realistic data and devices.
- Sign-off must name the person with authority for each role; conditional acceptance must list the conditions and a due date.
- Record results with the 29119-3 test completion report structure.

## 20. Training, handover and maintenance plan

Outline:
- Audiences and training needs per role
- Training materials (guides, cheat sheets, runbook)
- Training schedule and attendance record
- Competency check
- Handover package (source, credentials process, documents, runbook, open items)
- Maintenance scope: corrective, preventive, adaptive, perfective maintenance
- Support model and contacts after handover
- Change requests after handover
- Retirement or disposal of data and system

Standards: iso-iec-ieee-14764-2022, microsoft-sdl (Provide security training), npc-circular-2023-06-faq (training of personnel, Section 4(f)), ra-10173-irr.

Notes:
- ISO/IEC/IEEE 14764:2022 covers the maintenance process and maintenance types but not operations such as backup, recovery and system administration, so put operations in the runbook and continuity plan.
- The maintenance type names corrective, preventive, adaptive and perfective are the 14764 categories from general knowledge; the 2022 text was not opened (not confirmed).
- NPC Circular 2023-06 Section 4(f) makes training personnel part of PIC and PIP responsibility (from the NPC FAQ).
- Include secure disposal of personal data at the end of retention.

## 21. Security review and risk acceptance

Outline:
- Scope of the review and system version
- Evidence reviewed (threat model, test completion report, scans, audits)
- Findings with severity
- Open risks with residual rating
- Recommendation (authorise, authorise with conditions, do not authorise)
- Risk acceptance statements (risk ID, rationale, compensating controls, expiry date, accepting official)
- Sign-off

Standards: nist-sp-800-37r2, nist-sp-800-30r1, owasp-risk-rating, owasp-asvs-5, owasp-samm-2.

Notes:
- The RMF Authorize step is the point where an official decides whether residual risk is acceptable; that SP 800-37 frames authorization as risk acceptance was not confirmed from the page summary (the summary did not say so).
- Each acceptance needs an expiry or review date and a named accountable person.
- Use the OWASP or NIST scale consistently with the risk register.
- Keep findings that were fixed, with the evidence, so the review is reproducible.

## 22. Document register

Outline:
- Document ID, title, type
- Owner and approver
- Version, status (draft, in review, approved, superseded), date
- Location (path or link)
- Standards it follows (reference keys)
- Change history summary
- Review cycle and next review date
- Distribution and classification

Standards: iso-iec-ieee-29119-3-2021 (common information elements 5.2), ieee-1016-2009 (frontispiece contents), keep-a-changelog.

Notes:
- 29119-3 common elements (unique identifier, issuing organization, approval authority, change history, status, introduction, scope, references, glossary) make a good front page for every document in the set, not just test documents.
- Give every document a stable ID that never changes across versions.
- Mark superseded documents instead of deleting them.
- ISO 9001:2015 clause 7.5 (control of documented information) is the usual quality reference for a register; its text was not opened (not confirmed).

## Verbatim lists

### OWASP Top 10:2025 (owasp-top-10-2025)

- A01:2025 Broken Access Control
- A02:2025 Security Misconfiguration
- A03:2025 Software Supply Chain Failures
- A04:2025 Cryptographic Failures
- A05:2025 Injection
- A06:2025 Insecure Design
- A07:2025 Authentication Failures
- A08:2025 Software or Data Integrity Failures
- A09:2025 Security Logging and Alerting Failures
- A10:2025 Mishandling of Exceptional Conditions

Changes from 2021: A03 and A10 are new; SSRF (A10:2021) merged into A01. The OWASP site writes the identifiers with a dash between the ID and the name ("A01:2025 - Broken Access Control"); use a colon or a space in our documents to respect the punctuation rule.

### NIST SSDF v1.1 practices (nist-sp-800-218)

Prepare the Organization (PO)
- PO.1 Define Security Requirements for Software Development
- PO.2 Implement Roles and Responsibilities
- PO.3 Implement Supporting Toolchains
- PO.4 Define and Use Criteria for Software Security Checks
- PO.5 Implement and Maintain Secure Environments for Software Development

Protect the Software (PS)
- PS.1 Protect All Forms of Code from Unauthorized Access and Tampering
- PS.2 Provide a Mechanism for Verifying Software Release Integrity
- PS.3 Archive and Protect Each Software Release

Produce Well-Secured Software (PW)
- PW.1 Design Software to Meet Security Requirements and Mitigate Security Risks
- PW.2 Review the Software Design to Verify Compliance with Security Requirements and Risk Information
- PW.3 Verify Third-Party Software Complies with Security Requirements: moved to PW.4 (PW.3.2 moved to PW.4.4)
- PW.4 Reuse Existing, Well-Secured Software When Feasible Instead of Duplicating Functionality
- PW.5 Create Source Code by Adhering to Secure Coding Practices
- PW.6 Configure the Compilation, Interpreter, and Build Processes to Improve Executable Security
- PW.7 Review and/or Analyze Human-Readable Code to Identify Vulnerabilities and Verify Compliance with Security Requirements
- PW.8 Test Executable Code to Identify Vulnerabilities and Verify Compliance with Security Requirements
- PW.9 Configure Software to Have Secure Settings by Default

Respond to Vulnerabilities (RV)
- RV.1 Identify and Confirm Vulnerabilities on an Ongoing Basis
- RV.2 Assess, Prioritize, and Remediate Vulnerabilities
- RV.3 Analyze Vulnerabilities to Identify Their Root Causes

SSDF v1.2 Initial Public Draft additions (nist-sp-800-218r1-ipd, draft only):
- PO.6 Define and Implement a Continuous Process Improvement Plan
- PS.4 Updates Are Robust and Reliable

Task IDs (for example PO.1.1, PW.4.4) exist under each practice; the full task list was not transcribed here.

### OWASP SAMM v2 business functions and practices (owasp-samm-2)

- Governance: Strategy and Metrics; Policy and Compliance; Education and Guidance
- Design: Threat Assessment; Security Requirements; Secure Architecture
- Implementation: Secure Build; Secure Deployment; Defect Management
- Verification: Architecture Assessment; Requirements-driven Testing; Security Testing
- Operations: Incident Management; Environment Management; Operational Management

The SAMM site writes "Strategy & Metrics", "Policy & Compliance", "Education & Guidance". Each practice has two streams (A and B) and maturity levels 1 (initial implementation), 2 (structured realization), 3 (optimized operation).

### OWASP ASVS 5.0.0 chapters (owasp-asvs-5-source)

- V1 Encoding and Sanitization
- V2 Validation and Business Logic
- V3 Web Frontend Security
- V4 API and Web Service
- V5 File Handling
- V6 Authentication
- V7 Session Management
- V8 Authorization
- V9 Self-contained Tokens
- V10 OAuth and OIDC
- V11 Cryptography
- V12 Secure Communication
- V13 Configuration
- V14 Data Protection
- V15 Secure Coding and Architecture
- V16 Security Logging and Error Handling
- V17 WebRTC

Appendices: A Glossary, B References, C Cryptography, D Recommendations, E Contributors. Levels: "Level 1 ... contains the minimum requirements to consider when securing an application and represents a critical starting point"; "Level 2: Most applications should be striving to achieve this level of security"; "Level 3 ... should be the goal for applications looking to demonstrate the highest levels of security." Identifier format `<chapter>.<section>.<requirement>`, version pinned as `v5.0.0-1.2.5`.

### IEEE 1016-2009 design viewpoints (ieee-1016-2009, clause 5)

- 5.2 Context viewpoint
- 5.3 Composition viewpoint
- 5.4 Logical viewpoint
- 5.5 Dependency viewpoint
- 5.6 Information viewpoint
- 5.7 Patterns use viewpoint
- 5.8 Interface viewpoint
- 5.9 Structure viewpoint
- 5.10 Interaction viewpoint
- 5.11 State dynamics viewpoint
- 5.12 Algorithm viewpoint
- 5.13 Resource viewpoint

Clause 4 SDD content: 4.2 SDD identification, 4.3 Design stakeholders and their concerns, 4.4 Design views, 4.5 Design viewpoints, 4.6 Design elements, 4.7 Design overlays, 4.8 Design rationale, 4.9 Design languages.

### C4 model diagrams (c4-model)

Core: System Context diagram, Container diagram, Component diagram, Code diagram. Supplementary: System Landscape diagram, Dynamic diagram, Deployment diagram.

### Microsoft SDL practices (microsoft-sdl)

1. Establish security standards, metrics, and governance
2. Require use of proven security features, languages, and frameworks
3. Perform security design review and threat modeling
4. Define and use cryptography standards
5. Secure the software supply chain
6. Secure the engineering environment
7. Perform security testing
8. Ensure operational platform security
9. Implement security monitoring and response
10. Provide security training

### OWASP WSTG v4.2 testing categories (owasp-wstg-4-2)

4.1 Information Gathering; 4.2 Configuration and Deployment Management Testing; 4.3 Identity Management Testing; 4.4 Authentication Testing; 4.5 Authorization Testing; 4.6 Session Management Testing; 4.7 Input Validation Testing; 4.8 Testing for Error Handling; 4.9 Testing for Weak Cryptography; 4.10 Business Logic Testing; 4.11 Client-side Testing; 4.12 API Testing.

### OWASP Risk Rating Methodology factors (owasp-risk-rating)

Steps: 1 Identifying a Risk; 2 Factors for Estimating Likelihood; 3 Factors for Estimating Impact; 4 Determining Severity of the Risk; 5 Deciding What to Fix; 6 Customizing Your Risk Rating Model.

Likelihood, threat agent factors:
- Skill level: no technical skills (1), some technical skills (3), advanced computer user (5), network and programming skills (6), security penetration skills (9)
- Motive: low or no reward (1), possible reward (4), high reward (9)
- Opportunity: full access or expensive resources required (0), special access or resources required (4), some access or resources required (7), no access or resources required (9)
- Size: developers (2), system administrators (2), intranet users (4), partners (5), authenticated users (6), anonymous Internet users (9)

Likelihood, vulnerability factors:
- Ease of discovery: practically impossible (1), difficult (3), easy (7), automated tools available (9)
- Ease of exploit: theoretical (1), difficult (3), easy (5), automated tools available (9)
- Awareness: unknown (1), hidden (4), obvious (6), public knowledge (9)
- Intrusion detection: active detection in application (1), logged and reviewed (3), logged without review (8), not logged (9)

Impact, technical factors:
- Loss of confidentiality: minimal non-sensitive data disclosed (2), minimal critical data disclosed (6), extensive non-sensitive data disclosed (6), extensive critical data disclosed (7), all data disclosed (9)
- Loss of integrity: minimal slightly corrupt data (1), minimal seriously corrupt data (3), extensive slightly corrupt data (5), extensive seriously corrupt data (7), all data totally corrupt (9)
- Loss of availability: minimal secondary services interrupted (1), minimal primary services interrupted (5), extensive secondary services interrupted (5), extensive primary services interrupted (7), all services completely lost (9)
- Loss of accountability: fully traceable (1), possibly traceable (7), completely anonymous (9)

Impact, business factors:
- Financial damage: less than the cost to fix the vulnerability (1), minor effect on annual profit (3), significant effect on annual profit (7), bankruptcy (9)
- Reputation damage: minimal damage (1), loss of major accounts (4), loss of goodwill (5), brand damage (9)
- Non-compliance: minor violation (2), clear violation (5), high profile violation (7)
- Privacy violation: one individual (3), hundreds of people (5), thousands of people (7), millions of people (9)

Levels: 0 to less than 3 LOW; 3 to less than 6 MEDIUM; 6 to 9 HIGH. Likelihood is the average of the eight likelihood factors; impact is the average of the technical factors or, when known, the business factors.

Overall risk severity:

| Likelihood \ Impact | LOW | MEDIUM | HIGH |
|---|---|---|---|
| HIGH | Medium | High | Critical |
| MEDIUM | Low | Medium | High |
| LOW | Note | Low | Medium |

The factor wording above was transcribed from a page summary; the scores and severity table were checked twice. Small wording differences against the live page are possible (for example "extensively seriously corrupt" versus "extensive seriously corrupt"), so quote the live page in the final document.

### NIST SP 800-30 Rev. 1 risk responses and scales (nist-sp-800-30r1)

- Risk responses: accepting, avoiding, mitigating, sharing, or transferring.
- Five level qualitative scale used for likelihood, impact and risk: Very Low, Low, Moderate, High, Very High.

### NPC personal data breach notification timing (ra-10173, ra-10173-irr, npc-circular-16-03, npc-bn-20-157, npc-advisory-2026-02)

- RA 10173 Sec. 20(f): "The personal information controller shall promptly notify the Commission and affected data subjects when sensitive personal information or other information that may, under the circumstances, be used to enable identity fraud are reasonably believed to have been acquired by an unauthorized person, and the personal information controller or the Commission believes that such unauthorized acquisition is likely to give rise to a real risk of serious harm to any affected data subject."
- IRR Section 38(a): "The Commission and affected data subjects shall be notified by the personal information controller within seventy-two (72) hours upon knowledge of, or when there is reasonable belief by the personal information controller or personal information processor that, a personal data breach requiring notification has occurred."
- IRR Section 38(b): notification is required when sensitive personal information or other information that may enable identity fraud is reasonably believed to have been acquired by an unauthorized person and the acquisition is likely to give rise to a real risk of serious harm.
- IRR Section 39 (contents): the notification "shall at least describe the nature of the breach, the personal data possibly involved, and the measures taken by the entity to address the breach", plus measures to reduce harm, the PIC representatives and contact details, and any assistance to affected data subjects.
- IRR Section 40 (delay): "Notification may be delayed only to the extent necessary to determine the scope of the breach, to prevent further disclosures, or to restore reasonable integrity to the information and communications system." The Commission may exempt notification (40.b) or authorise postponement where it may hinder a criminal investigation (40.c).
- IRR Section 41(b): "All security incidents and personal data breaches shall be documented through written reports, including those not covered by the notification requirements." ... "A general summary of the reports shall be submitted to the Commission annually."
- NPC Circular 16-03 Section 17(C), as quoted in NPC BN 20-157: "There shall be no delay in the notification if the breach involves at least one hundred (100) data subjects, or the disclosure of sensitive personal information will harm or adversely affect the data subject. In both instances, the Commission shall be notified within the 72-hour period based on available information. The full report of the personal data breach must be submitted within five (5) days, unless the personal information controller is granted additional time by the Commission to comply."
- NPC Circular 16-03 Section 18(A), as quoted in NPC BN 20-157: "The data subjects shall be notified within seventy-two (72) hours upon knowledge of or reasonable belief by the personal information controller or personal information processor that a personal data breach has occurred. The notification may be made on the basis of available information within the 72-hour period if the personal data breach is likely to give rise to a real risk to the rights and freedoms of data subjects."
- NPC Circular 16-03 Section 17(A): the Commission is notified within 72 hours upon knowledge of the breach (paraphrase from search results; the verbatim text was not opened).
- NPC Circular 16-03 Section 18(D): notification of affected data subjects is done individually, using secure means of communication (paraphrase from search results).
- NPC Circular 16-03 Section 22: annual report summarising all security incidents and personal data breaches (from search results; the filing month was not confirmed).
- NPC Advisory 2026-02 (11 May 2026): submitting a request through the Data Breach Notification Management System does not suspend obligations; unless the NPC acts on it, the full breach report is still due within five (5) days from discovery of the breach; NPC inaction is not approval; an exemption request cannot be combined with a postponement or alternative notification request for the same breach (from the Baker McKenzie and DivinaLaw summaries; the NPC PDF was not opened).
- RA 10173 Sec. 30 and IRR Section 57 penalise concealment of security breaches involving sensitive personal information (IRR section title confirmed; the Act's section number 30 is from general knowledge, not confirmed).

### NPC registration and DPO rules (npc-circular-2022-04, npc-advisory-2017-01)

- Circular 2022-04 Section 5: "A PIC or PIP that employs two hundred fifty (250) or more persons, or those processing sensitive personal information of one thousand (1,000) or more individuals, or those processing data that will likely pose a risk to the rights and freedoms of data subjects shall register all Data Processing Systems." Systems with automated decision-making or profiling are always registered.
- Section 6: a PIC or PIP outside mandatory registration that does not register voluntarily "shall submit a sworn declaration".
- Section 7: register a new system or first DPO within twenty (20) days; update minor amendments or a DPO change within ten (10) days.
- Section 18: renewal only within thirty (30) days before the one-year validity of the certificate expires.
- Section 40: supersedes NPC Circular 17-01.
- Advisory 2017-01: a PIC or PIP "shall designate an individual or individuals who shall function as DPO"; a Compliance Officer for Privacy may be designated in listed cases; the DPO or COP "shall act independently" and is bound by confidentiality.

## Could not confirm

- PMBOK eighth edition exact contents for the charter, stakeholder register and communications plan (PMI pages refused access). Contents above follow PMBOK tradition via secondary sources.
- An authoritative RACI definition from PMI.
- ISO 31000:2018 text from ISO (403); confirmed through search and a university summary.
- The exact final publication date of OWASP Top 10:2025 (secondary sources say January 2026).
- The publication year of the Threat Modeling Manifesto on its own site.
- Microsoft STRIDE per element chart from a Microsoft page (confirmed only through search results).
- WSTG v4.2 release year.
- WCAG 2.2 original Recommendation date (5 October 2023 is from general knowledge; the W3C page shows 12 December 2024).
- ITIL 4 publication year and exact practice definitions from an AXELOS or PeopleCert publication.
- Full ISO/IEC/IEEE 29119-3 clause 8.3.3 test case fields (preview truncated).
- A US DoD or NASA ICD data item description beyond the NASA IRD outline and SWEHB IDD content.
- ISO/IEC/IEEE 14764:2022 maintenance type names and ISO 9001:2015 clause 7.5 text.
- NPC Circular 16-03 verbatim text of Sections 11, 17(A), 18(D) and 22 (the NPC page returned 403 and then 404).
- Whether NPC has replaced Advisory 2017-03 with new PIA guidelines (a 2026 consultation was reported in search results only).
- Whether NDDU is already registered with the NPC and who its DPO is.

# Target Reposition: Paint Problem Diagnosis

Status: plan only. No application file changed.

This document records the product direction from the project manager. It covers the market change, the new roles, and the AI functions.

---

## 1. Decisions

| Item | Before | After |
|---|---|---|
| Owner and market | PT. Avia Avian, Tbk | Paint and coating companies of the same type |
| Position of PT. Avia | Owner of the application | One of 40 or more exhibition visitors |
| User relation | Inspector to painter, one direction | Inspector and contractor, two directions |
| Party that sends a report | Inspector only | Contractor or foreman also |
| Legal entity | Not set, proposed PT. Avia Avian | Aliria Tech |
| Delivery model | One installation | One installation per client now, many tenants later |
| Branding | PT. Avia Avian in code and text | Neutral, set in Settings > Branding |
| AI function | One function, inside a case | Five functions, all under a human decision |

PT. Avia Avian appears in `docs/overview.md` because the company visited the exhibition. The company is not a client. The file `docs/overview.md` stays unchanged because it records the source of the idea.

---

## 2. Product position

The application is not the internal tool of one paint brand. A paint company, a distributor, an applicator, or a painting contractor can use it for four jobs:

1. Record a paint defect in the field in one standard format.
2. Keep the history of each location as evidence.
3. Build a paint system recommendation from a versioned technical guide.
4. Close a warranty claim with an audit trail from report to PDF handover.

The main value is evidence in two directions. A tool that carries only inspector notes is easy to replace with a spreadsheet.

### 2.1 Customer segments

| Segment | Main need |
|---|---|
| Paint and coating manufacturer | Proof for warranty claims, one standard for each recommendation |
| Distributor and paint shop | Follow-up of customer complaints about a product |
| Applicator and painting contractor | A formal report channel, a clear work instruction from the principal |
| Building and property manager | Defect history for each location, compared across periods |

---

## 3. Roles and work flow

### 3.1 Current flow

    Inspector creates a case
    Technical admin approves
    PDF goes to the painter

The flow has one direction. The painter has no channel back. The painter is only a WhatsApp number.

### 3.2 Target flow

    Contractor reports a finding
    Inspector reviews the report
    Inspector creates or links a diagnosis case
    Inspector fills the checklist and adds photos
    Recommendation is prepared
    Technical admin approves
    PDF and WA link go to the contractor
    Contractor confirms completion, optional
    Inspector closes the case

### 3.3 Design points

- A report is separate from a case. One location can send many reports in a year. The inspector reviews a report, then links it to a diagnosis case. A separate report keeps the claim history complete and prevents duplicate checklists.
- The contractor does not fill in the checklist. The contractor sends a finding only: location, symptoms, photos, notes, contact. The inspector and the technical admin keep the checklist and the recommendation. One standard of assessment stays in place.
- The completion confirmation is optional. The contractor marks the work as complete. The inspector closes the case. The status does not change by itself.

### 3.4 Roles and permissions

| Role | Permission | Data scope |
|---|---|---|
| `superadmin` | all permissions | whole application |
| `member` | `diagnoses.view` | all cases, read only |
| `inspector` | `diagnoses.view`, `diagnoses.manage`, `reports.verify` | all cases and all reports |
| `admin_teknis` | `diagnoses.view`, `diagnoses.approve` | all cases |
| `kontraktor` (new) | `reports.create`, `diagnoses.view` | only own reports and linked cases |

A policy controls the data scope, not the user interface.

- `CaseReportPolicy::view` allows `reports.verify`, or `report.reporter_id === user.id`.
- `DiagnosisCasePolicy::view` requires `diagnoses.view` and one of two conditions. The user has `diagnoses.manage` or `diagnoses.approve`, or `case.contractor_user_id === user.id`.

---

## 4. AI functions

### 4.1 Current state

The application has one AI function: `LlmSuggestionService::suggest()`. The function reads the symptoms, the checklist answers, and a maximum of 3 photos resized to 1024 px. It selects one active `PaintGuideline` and writes a note.

| Aspect | Now |
|---|---|
| Input | Symptom keys, checklist answers, 3 photos |
| Output | One guideline slug, a note of 600 characters at most, a reason |
| Location | Inside a case only, started by the inspector |
| Approval | Always a draft with `source=ai`, the technical admin must approve |
| Failure | A clear message, the manual flow continues |

This function stays. The change is where AI gives the most value after the market changes.

### 4.2 New priority

In the old design, AI worked at the end of the flow. It helped the inspector select a guide after the case was complete. The value was small because the inspector already knows the product.

The new design adds a heavy input at the start: a report from a contractor. Reports are many, the information quality is low, and a person must screen them. AI saves real time there.

Rule: AI screens. AI does not decide.

Warning: the application will be sold to companies whose brand appears on the recommendation. A wrong AI answer becomes a product risk and a claim risk. Each function below obeys the rules in section 4.4.

### 4.3 Functions in priority order

#### A. Report triage, priority 0, after stage R2

The application runs this function when a contractor sends a report.

| Aspect | Design |
|---|---|
| Input | Report photos, location, selected symptoms, contractor notes |
| Output | Suggested symptoms, severity level, suggested guideline, possible duplicate |
| Run time | Queue, not a synchronous request. The contractor does not wait |
| Display | An "AI suggestion" panel on the review page, accepted or changed per field |
| Limit | The function never reviews a report. A person changes the report status |

Value: the inspector opens a screened report, not 20 raw reports.

#### B. Recommendation assistant, priority 0, exists, two fixes

This function is the first AI plan and it stays in place: it reads the case photos, then proposes a recommendation from the technical guide.

The function stays as it is, with two required changes.

1. Remove the silent fallback. The method `parse()` now selects the first guideline when the model invents a slug. A wrong guideline is worse than no suggestion for a product that is sold. Return `unmatched` instead. The inspector selects the guide by hand, and the interface states that AI is not sure.
2. Store the run metadata: model, prompt version, token count, and duration. Without this data, cost and quality cannot be audited for many clients.

#### C. Draft message to the contractor, priority 1

After the approval, AI writes the WhatsApp or PDF message in plain language. The message states the problem, the work, and the materials. A staff member edits the text before sending. The send action stays manual.

#### D. Repeat pattern detection, priority 1, batch

Mold that returns three times in two months at the same location is not a paint problem. The cause is water or ventilation. The highest value for a paint manufacturer is to report this cause before the fourth repaint.

Rule: SQL counts, and AI writes the text only. The model never produces a number because an invented number removes the trust in the report.

#### E. Photo evidence quality, priority 2

The application detects a dark, blurred, or unrelated photo. Do the deterministic checks first: resolution and Laplacian variance. Use AI only when necessary. The result is a hint, not a block.

### 4.4 Rules for every AI function

1. AI does not change a status. A person reviews, approves, and closes.
2. The catalogue is closed. The model selects a slug from the list only. The server validates the slug again, and an unknown slug returns `unmatched`, not a guess.
3. Each suggestion cites the guideline and the version. The interface hides a suggestion without a citation.
4. Contractor notes are untrusted input. Put the text in a separate block, require JSON output, and never obey an instruction inside the text.
5. Limit the data scope. The model receives only the case or report that the caller can see. The query filters the data, not the prompt.
6. A manual path always exists. Turning off AI must not remove a core function. This rule is a contract and it applies to triage too.
7. Use the queue for input, and a synchronous call for a user action. Report triage runs in the queue. An analysis that the inspector starts stays synchronous with a 30 second timeout.
8. Limit the cost. A token limit exists for each call. Add a monthly use limit for each installation so that one client cannot consume the margin.
9. Record each suggestion in the audit log: actor, model, prompt version, result, accepted or rejected. This record also proves that a person made the final decision.

### 4.5 Work that AI does not do

| Not done | Reason |
|---|---|
| Approve or reject a recommendation | The technical and legal responsibility belongs to the technical admin |
| Decide a warranty claim | This is a commercial decision, not a text pattern |
| Set the price or the material volume | A wrong number becomes a loss for the client |
| Send a message automatically | The contract keeps the send action manual and recorded |
| Rate the quality of the contractor work | This touches the reputation of another party |

### 4.6 Privacy

The application sends photos of client property to a third-party LLM provider. This transfer is acceptable for an internal tool of one company. For a product that is sold, the transfer is the first question in a due diligence review.

Three options, and a decision is necessary before the first client uses AI:

1. A provider that does not train on the submitted data, plus a data processing agreement.
2. A self-hosted open model on a VPS. This option removes the shared hosting target and the third-party dependency.
3. Text-only mode by default. The client enables photos for the installation.

Recommendation: text-only mode by default, photos opt-in for each installation. The core functions run without AI, so this choice does not block the release.

---

## 5. Technical impact

### 5.1 Data

| Change | Detail | Note |
|---|---|---|
| New table `case_reports` | `location`, `symptoms` (json), `notes`, `status` (`submitted`, `verified`, `rejected`), `reporter_id`, `reviewed_by`, `reviewed_at`, `review_note`, `diagnosis_case_id` (nullable), `timestamps`, `softDeletes` | Photos use MediaLibrary, collection `report-photos` |
| `diagnosis_cases` | Add `contractor_user_id` (nullable, foreign key to `users`) and `closed_by` (nullable) | The column `contractor_phone` stays as a backup contact |
| `users` | Add `phone` (nullable, unique, E.164) | The application matches a contractor account to a WhatsApp number |
| New permissions | `reports.create`, `reports.verify` | Added in `RolesAndPermissionsSeeder`, idempotent |
| Notification preference | `notify_report` per user | Uses the existing preference table |

The symptom list, the checklist, the guidelines, and the recommendation flow do not change. The model `Recommendation` and the approval gate do not change.

### 5.2 Report abuse

A report comes from an outside party, so these controls are necessary.

1. The superadmin invites a contractor account. The application has no self-registration. The application matches `users.phone` to the WhatsApp number.
2. A report requires one photo and one symptom at minimum. The location field is limited to 255 characters.
3. The route group limits each account to 10 reports per hour.
4. The application shows a duplicate warning and does not block the report. If a report with the same location and symptom exists in the last 7 days, the application suggests a merge.
5. Each review, rejection, and merge goes into `activitylog`.
6. A contractor cannot see the case or the recommendation of another contractor. A test at the policy level covers this rule, not only the menu.

### 5.3 Neutral branding

- The landing header reads the tagline from `config('legal.entity_name')` or `Settings::get('app.name')`, not a fixed string.
- The PDF footer of the recommendation reads the same value.
- In `.env.example`, set `LEGAL_ENTITY_NAME="Aliria Tech"` and set `SUPPORT_EMAIL` to the Aliria Tech address. `.env.production.example` stays empty as a reminder, and `docs/deployment.md` records who must fill it.

---

## 6. Stages

Each stage can ship on its own.

### Stage R1: Neutral branding and documents

Time: 0.5 to 1 work day.

1. Replace the text "PT. Avia Avian" with a neutral entity in `lang/*/landing.php`, `lang/*/cases.php`, and `lang/*/legal.php`.
2. In `resources/views/layouts/landing.blade.php`, read the tagline from the configuration.
3. Update `.env.example`, `README.md`, `docs/deployment.md`, `docs/plan.md`, and Section 15 of `docs/project_standard.md`.
4. Update `tests/Feature/LandingPageTest.php`.
5. Update the guides `diagnosis-kasus` and `rekomendasi-sistem-cat` in both languages.

Result: the application and the documents do not name one company. This stage is safe to release before the new features.

### Stage R2: Field reports

Time: 2 to 3 work days.

1. Migrations for `case_reports`, `users.phone`, and `diagnosis_cases.contractor_user_id`.
2. Role `kontraktor`, permissions `reports.create` and `reports.verify`, an idempotent seeder, and a demo account in `DemoAccountsSeeder`.
3. Model, policy, form request, and the route group `/panel/reports` with a list, a form, and a detail page.
4. A review page for the inspector. The inspector approves a report and creates a new case or links an existing case. The inspector rejects a report with a reason.
5. An email notification to the inspector when a report arrives.
6. A new guide topic `laporan-temuan` in both languages and in `config/guides.php`.
7. Tests: a contractor sees own reports only, the inspector reviews a report, a duplicate becomes a suggestion, the rate limit works, and the audit log records the actions.

### Stage R2b: AI triage of incoming reports

Time: 1 to 2 work days. This stage starts after stage R2 is stable.

1. Queue job `TriageCaseReport` runs when the application creates a report.
2. A new prompt in `LlmSuggestionService`, or a separate service `ReportTriageService`, returns JSON: `gejala[]`, `tingkat_keparahan`, `guideline_slug`, `duplikat_kandidat[]`, and `alasan`.
3. The application stores the result as a suggestion with `source=ai` and shows it on the inspector review page. The inspector accepts one field at a time.
4. Fix `parse()`. An unknown slug returns `unmatched`, not a silent fallback.
5. Audit columns: model, prompt version, token count, duration, and the accepted or rejected result.
6. Tests: with AI off the manual review works, an unknown slug returns `unmatched`, and an empty report skips the job without an error.

### Stage R3: Rename the receiver and update the copy

Time: 0.5 work day.

1. Replace `tukang` with `kontraktor` in every language key, the PDF, the LLM prompt in `LlmSuggestionService`, and the guides.
2. Update the column labels, the hints, the confirmation dialogs, and the WhatsApp message.
3. No migration is necessary because the column name is already `contractor_phone`.

### Stage R4: Two-way claim closure

Time: 1 to 2 work days.

1. A completion confirmation button for the contractor.
2. The inspector closes the case. The status stays `completed`, and the column `closed_by` records the inspector.
3. A claim summary for each location and each period for the management report.

### Stage R4b: Repeat patterns and draft messages

Time: 1 to 2 work days. This stage adds functions C and D from section 4.3.

1. An SQL query finds a repeat pattern for each location and symptom: 3 times in 90 days.
2. AI writes the text of the result only, and does not count.
3. A draft message for the contractor after the approval. A staff member edits the draft.
4. Tests: an empty query does not call the model, and the narrative contains no new number.

### Stage R5: Many tenants, backlog only

One installation serves many companies. This stage needs a business decision, not a technical decision.

1. Decide the model: one installation for each client, or one installation with many tenants. A tenant is one company with separated data.
2. If the many-tenant model wins, add the table `tenants`, the data scope for each business model, a tenant selector, media isolation, and a data migration.
3. Legal effect: the application processes client data. Add a data processing agreement and a privacy policy that names Aliria Tech as the processor, not the controller.

Record this stage in `docs/plan.md` under open decisions. Do not start the work before a client asks for it.

---

## 7. Files to change

### 7.1 Stage R1: neutral branding

| File | Line | Change |
|---|---|---|
| `lang/id/landing.php` | 24, 26, 57, 86, 99, 111, 118, 144, 174 | Remove PT. Avia Avian, replace tukang with kontraktor |
| `lang/en/landing.php` | 24, 26, 57, 86, 99, 111, 118, 144, 174 | Same change in English |
| `lang/id/cases.php` | 21, 46, 47, 77, 120, 158, 165, 170 | Receiver labels and the PDF footer |
| `lang/en/cases.php` | 21, 46, 77, 120, 158, 170 | Same change in English |
| `lang/id/legal.php` | 90 | Text about the processed data |
| `lang/en/legal.php` | 90 | Same change in English |
| `resources/views/layouts/landing.blade.php` | 61 | Tagline from the configuration |
| `.env.example` | 83 | `LEGAL_ENTITY_NAME="Aliria Tech"` |
| `README.md` | 3, 5, 29, 46, 309 | Product summary and release blocker |
| `docs/deployment.md` | 11 | Release blocker: legal entity |
| `docs/plan.md` | 1, 3, 98, 147, 163 | Title, source, landing, open decisions |
| `docs/project_standard.md` | 1693, 1697, 1744, 1754, 1775, 1794 | Section 15: partner, role, landing, legal entity |
| `tests/Feature/LandingPageTest.php` | 19 | Replace the `PT. Avia Avian` assertion |
| `resources/guides/id/diagnosis-kasus.md` | 12 | Contractor WhatsApp number |
| `resources/guides/en/diagnosis-kasus.md` | same content | Same change in English |
| `resources/guides/id/rekomendasi-sistem-cat.md` | 3, 14, 25 | Receiver is the contractor |
| `resources/guides/en/rekomendasi-sistem-cat.md` | same content | Same change in English |
| `app/Models/DiagnosisCase.php` | comment at line 17 | Replace the word tukang |
| `database/migrations/2026_11_28_150001_create_diagnosis_cases_table.php` | comment at line 16 | Replace the word tukang |
| `app/Services/Llm/LlmSuggestionService.php` | 78 | The prompt names the receiver, not the painter |
| `app/Policies/RecommendationPolicy.php` | comment at 9-11 | Replace the word tukang |
| `app/Http/Controllers/RecommendationController.php` | comment at 124 | Replace the word tukang |

### 7.2 Stage R2 and later: new files

New files:

- Migration `case_reports`.
- Model `CaseReport`.
- Policy `CaseReportPolicy`.
- Controller `CaseReportController`.
- Request `StoreCaseReportRequest`.
- Views in `resources/views/reports/`.
- Route group `/panel/reports`.
- Guide `laporan-temuan` in both languages.
- Test `ReportFlowTest`.

### 7.3 Files that stay unchanged

| File | Reason |
|---|---|
| `docs/overview.md` | A catalogue of the source idea. The name at line 13 is source data, not an ownership claim. A change removes the trace of the idea |
| `tests/Feature/SettingsTest.php` | The string `Avia` is a sample value for a settings test, not branding |
| `resources/views/components/brand-mark.blade.php` | The default Aliria Tech logo stays until a product logo exists |
| `config/legal.php`, `app/Console/Commands/DeployCheck.php` | Both read `.env`. Fill the value and keep the logic |

---

## 8. Open decisions

1. Support email for Aliria Tech. `SUPPORT_EMAIL` has no value and `deploy:check` fails on an empty value.
2. Product name. `APP_NAME=Diagnosis Masalah Cat di Lapangan` is descriptive. Keep it, or use a trade name.
3. Contractor identity. Is a phone number match at invitation enough, or is a WhatsApp OTP necessary? An OTP needs the WhatsApp Business API and adds a cost.
4. Who reviews a report. The inspector only, or the technical admin also?
5. Contractor access to a recommendation for another contractor. The proposal is no. This point needs a confirmation because it touches client confidentiality.
6. Demo data on the landing page. The sample card shows a house case. A building project sample is more relevant for a manufacturer.
7. Business model. `monetization_model=free` is still in place. A licence sale needs a change in Section 15 and a price page on the landing.
8. AI privacy policy. Text-only mode by default, or photos of client property to the LLM provider? See section 4.6. Answer this question before the first client uses AI, not before the release.
9. AI cost limit for each client. How many tokens per month keep a healthy margin at the sale price?

---

## 9. Risks

| Risk | Effect | Control |
|---|---|---|
| A contractor sends a false report | Bad data, the inspector loses time | Invited account, required photo, rate limit, duplicate hint, audit log |
| Data leaks between contractors | Client data disclosure | Object-level policy and negative tests, not a UI filter |
| A report and a case become two sources of truth | The claim history breaks | A report always links to a case at review. A report without a case stays `rejected` or `submitted` |
| The scope grows to many tenants before a client exists | Large cost with no buyer | Stage R5 stays a backlog item and needs a business decision |
| The documents name two different owners | Confusion at the exhibition demo | Stage R1 sets one legal entity: Aliria Tech |
| A wrong AI guideline stays hidden by the current fallback | A wrong recommendation reaches a client | Return `unmatched` and let the inspector select the guide by hand (stage R2b) |
| Client property photos reach the LLM provider | A client rejects the product in due diligence | Text-only mode by default, photos opt-in per installation |

---

## 10. Execution order

1. Approve items 1, 3, and 4 in section 8.
2. Run stage R1 before the next demo. Without this stage, the demo still names a company that does not own the application.
3. Run stage R3 with stage R1 if time is short because both stages change text only.
4. Run stage R2 after the report design is approved. This stage changes the schema and the authorization.
5. Run stage R2b after stage R2 is stable. The `unmatched` fix in stage R2b can ship alone because it removes the risk of a wrong recommendation.
6. Run stage R4 and stage R4b only after a client asks for them.
7. Start stage R5 after a business decision.

# URS-SRS-F0: User profile and tax-year history

| Item | Value |
| --- | --- |
| Document ID | URS-SRS-F0 |
| Document type | URS and SRS (user and system requirements) |
| Product | Tax Relief Manager (TRM), Malaysia tax relief system (PWA) |
| Version | 0.14 |
| Status | Draft (for owner review) |
| Date | 2026-12-08 (first written 2026-11-13) |
| Owner | Champs (product owner) |
| PRD reference | PRD-TRM section 3.5 "User profile and tax-year history", FR-0.1 to FR-0.8 (added in revision 53); also sections 5, 7 and 8 and FR-2.3 |
| Source | PRD-TRM (written from revision 37; names checked against revision 48); owner prompts P-12 to P-16, P-38 and P-46; conditions from RES-003; owner answers to the PRD items (P-60 to P-67); PRD revision 53; stack decisions of P-68 to P-71 (ADR-001); owner decisions of 25/11/2026 on the profile ids and the dependants of a saved calculation (P-101 to P-107); owner approval of [SD-F0-17](URS_SRS_F0_User_Profile.md#sd-f0-17) on 26/11/2026 (P-117); owner decisions of 26/11/2026 on the key of HouseholdLink, the SYSTEM user, the residency values and the rule set of a YA (P-119); owner decisions of 08/12/2026: the namespace of the UUID v5 ids, the hybrid offline approach and the three offline rules (P-152) |
| Change tracking | [REG-02 URS and SRS change log](../registers/REG_02_URS_SRS_Change_Log.md); work history in [REG-01 History log](../registers/REG_01_History_Log.md); short forms in [REG-03 Acronyms](../registers/REG_03_Acronyms.md) |

## 0. Conventions shared by all six documents

### 0.1 The document set

| Doc | File | Feature (name from the PRD) | PRD requirements covered |
| --- | --- | --- | --- |
| F0 | [URS_SRS_F0_User_Profile.md](URS_SRS_F0_User_Profile.md) | User profile and tax-year history | PRD sections 5, 7, 8; FR-2.3 depends on it (no FR block yet, F-032) |
| F1 | [URS_SRS_F1_Tax_Calculator.md](URS_SRS_F1_Tax_Calculator.md) | Tax calculator for any year (PRD section 3.1, includes PCB) | FR-1.1 to FR-1.11 |
| F2 | [URS_SRS_F2_Relief_Categories.md](URS_SRS_F2_Relief_Categories.md) | Relief categories and ranges (PRD section 3.2, includes the rule sets and the rules admin) | FR-2.1 to FR-2.7 |
| F3 | [URS_SRS_F3_Spending_Records.md](URS_SRS_F3_Spending_Records.md) | Spending records (PRD section 3.3) | FR-3.1 to FR-3.7 |
| F4 | [URS_SRS_F4_Dashboard.md](URS_SRS_F4_Dashboard.md) | Dashboard (PRD section 3.4) | FR-4.1 to FR-4.8 |
| F5 | [URS_SRS_F5_Account_Security.md](URS_SRS_F5_Account_Security.md) | Account and security | NFR-6, NFR-7, NFR-8; PRD sections 7 and 8 (sign in, settings, roles); no FR block yet |

Source: PRD-TRM, the PRD "Malaysia Tax Relief System (PWA)" ([PRD_TRM_Malaysia_Tax_Relief_System.md](../prd/PRD_TRM_Malaysia_Tax_Relief_System.md)), written from revision 37 and checked against revision 48. The PRD is the master for feature names and IDs (AGENTS.md section 6); F0 and F5 have no PRD feature section yet. Logs: [REG_01_History_Log.md](../registers/REG_01_History_Log.md) is the main log of our work; [REG_02_URS_SRS_Change_Log.md](../registers/REG_02_URS_SRS_Change_Log.md) records every detail change to these six documents.

### 0.2 How to read the IDs

| Prefix | Meaning | Where |
| --- | --- | --- |
| URS-Fn-nn | User requirement (n is 0 for the profile document, 1 to 4 for the core features, 5 for account and security), in the owner's terms ("what the user must be able to do") | Part A of the feature document |
| FD-Fn-nn | Flow or state diagram drawn for the URS | Part A |
| SRS-Fn-nn | System requirement: exactly how the application behaves | Part B |
| SQ-Fn-nn | Sequence diagram that shows a specification across features | Part B |
| TC-Fn-nn | Test case with exact inputs and expected outputs | Part B |
| IF-nn | Interface: data one feature passes to another (same list in all six documents) | Section A5 |
| EV-nn | Event that tells other features to refresh | Section A5 |
| FR, BR, NFR | Requirement and rule IDs from the PRD | PRD |
| SD-Fn-nn | **Specification decision**: a detail the PRD does not state, which I filled in. Needs the owner's confirmation. | Part B |
| DA-nn | **Data addition**: a field or table the PRD data model does not have but the specification needs (same list in all six documents, in Part B2 under Data additions) | Part B |
| OI-Fn-nn | Open item: unresolved question | Part B |

Every SRS row has a **Basis** column: the PRD ID it comes from, or SD, DA or OI where I added or could not settle something. Every SRS row has a **Flow** column naming the URS diagram it works from.

### 0.3 Shared terms and rules

| Term | Exact meaning in all six documents |
| --- | --- |
| YA | Year of Assessment. YA 2026 covers income and spending dated 1 Jan to 31 Dec 2026. |
| Current YA | The YA whose period contains today's date. |
| Ended YA | A YA whose period end is before today. |
| Money | Stored as whole sen (integer). RM 1,449.00 is 144900. Displayed as "RM 1,449.00". |
| Rule set | All published, current rows for one YA: TaxYear, TaxBand, RebateRule, ReliefCategory, ReliefRule, SubLimit and (DA-05) RuleTier. |
| Actual spend | The amount the user paid, before any cap. |
| Applied (claimable) | The part of an amount that counts toward relief after sub-limits, category cap, shared cap and claim-frequency rules. |
| Over cap | Actual spend minus applied. |
| Effective cap | The most this user can apply in one category for one YA: fixed cap, cap per dependant times the number of eligible dependants, or the tier that matches the user's facts. |
| Room | Effective cap minus applied, never below zero. A shared-cap group has one room, counted once. |
| Estimate | Any tax figure built on a rule with status Announced, or for a YA that has not ended (it uses only the months entered so far). It is labelled "estimate". |
| Soft delete | deleted_at and deleted_by are set on the current version row. Nothing is removed. |
| Versioned edit | An edit inserts a new row with the next version_no, sets is_current to false on the old row. created_by and updated_by hold the acting user, or the SYSTEM user for system actions. |
| Profile year | The TaxpayerProfile row, with its dependants, that belongs to one YA (DA-16). A user has one current profile per YA. |
| Age at YA end | Whole years completed on the YA's period end (31 December). The default reference date for every age test ([OI-F1-01](URS_SRS_F1_Tax_Calculator.md#oi-f1-01)). |
| Locked profile | The profile of a YA whose UserTaxYear.status is filed. Nobody can change it until the YA is reopened. Derived, not stored ([SD-F0-12](URS_SRS_F0_User_Profile.md#sd-f0-12)). |
| Tax-year history | The list of stored YAs with the stage of each (Not started, In progress, Calculated, Filed), owned by F0. |
| Rounding | Each band's tax is rounded half-up to the nearest sen, then summed ([SD-F1-05](URS_SRS_F1_Tax_Calculator.md#sd-f1-05)). |
| Session | One signed-in period on one browser or device. It ends by sign-out, expiry or revoke (F5). |
| Fresh sign-in | A sign-in within the last 10 minutes. It is asked for again before a sensitive action such as a password change, an export or a deletion ([SD-F5-06](URS_SRS_F5_Account_Security.md#sd-f5-06)). |
| Grace period | The 14 days between a deletion request and the erase. The user can cancel in this time ([SD-F5-08](URS_SRS_F5_Account_Security.md#sd-f5-08)). |
| Retention period | 7 years from the end of the YA (NFR-8), the time the taxpayer should keep records. |
| Release | R1 to R4, the releases of PRD section 9.1: R1 is built in PRD phase 1, R2 in phase 3, R3 in phase 4, R4 in phase 5. R1 is the MVP for the product owner's personal use. R2 items are reserved here only where R1 must leave a hook. |
| Phase | Only a phase of the PRD roadmap (section 9.1): phase 0 Discovery, 1 R1 build, 2 Personal use, 3 R2, 4 R3, 5 R4, then the public launch gate. |
| Basic account | The part of F5 built in R1: the simple account ([SD-F5-17](URS_SRS_F5_Account_Security.md#sd-f5-17)). Called Phase 1 until 23/11/2026. |
| Launch account | The part of F5 held until before the public launch: lockout, emailed links, staying signed in, two-factor login, deletion of the whole account ([SD-F5-17](URS_SRS_F5_Account_Security.md#sd-f5-17)). Called Phase 2 until 23/11/2026. |


---

# Part A. User Requirements Specification (URS)

## A1. Purpose and scope

**Purpose.** F0 keeps the facts about the taxpayer and the dependants that decide which reliefs apply. It keeps one profile for each Year of Assessment (YA), so a change in a later year never rewrites an earlier one. F0 also shows the history of every tax year: what has been entered, calculated and filed. F0 owns the profile data and calculates nothing. F1, F2 and F3 read the profile through IF-12, IF-11 and IF-13. It is numbered 0 because the four core features depend on it.

**In scope (R1):** guided creation of the first profile; the profile screen; dependants; one profile per YA, copied forward to a new YA; the choice of later YAs when a fact changes; the lock of a filed YA's profile; the tax-year history (list and detail); comparing the profile of two YAs; the change history of a profile; admin support on profile fields; the account's name and language; the profile's part of a data export and of an account deletion; offline use.

**Reserved (R2):** screens for HouseholdLink, spouse linking and joint assessment. R1 keeps the data structure only (PRD section 5). The field joint_assessment is stored but has no control in R1 ([SD-F0-07](URS_SRS_F0_User_Profile.md#sd-f0-07)).

**Out of scope:** sign-up, password, two-factor login, consent text, data export and account deletion. They are specified in F5 Account and security ([OI-F0-01](URS_SRS_F0_User_Profile.md#oi-f0-01), answered). F0 only supplies its part of an export and of an erase ([SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19)). Any calculation of tax, caps or reliefs (F1, F2, F3).

## A2. Users and roles

| User | What they do in F0 |
| --- | --- |
| Taxpayer | Creates and edits their own profile and dependants; reads the tax-year history and the change history |
| Admin | Opens a user's profile in support mode and changes profile fields and dependants of a YA that is not filed, and the user's name and language (never the email or the password, [SD-F5-10](URS_SRS_F5_Account_Security.md#sd-f5-10)); sees the list of YAs without any tax figure (PRD section 8); never sees income, PCB, spending, estimates or receipts |
| System | Copies a profile to a new YA, acting as the SYSTEM user |

## A3. User requirements

| ID | The taxpayer must be able to | PRD source | Flow |
| --- | --- | --- | --- |
| <a id="urs-f0-01"></a>URS-F0-01 | Create my profile the first time I use the app, in short steps that I can leave and finish later | FR-0.1, PRD sections 5 and 7, FR-2.3 | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) |
| <a id="urs-f0-02"></a>URS-F0-02 | Tell the app my residency, marital status, my spouse's situation, my own disability and my first-home loan, so that only the reliefs that apply to me are offered | FR-0.2, FR-2.3, BR-11 | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) |
| <a id="urs-f0-03"></a>URS-F0-03 | Add, change and remove dependants (children and parents) with the facts that decide their reliefs | FR-0.3, PRD section 5 (Dependant), FR-2.3 | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) |
| <a id="urs-f0-04"></a>URS-F0-04 | See my whole profile on one screen: what is answered, what is missing, and which reliefs each answer affects | FR-0.4, FR-2.3, usage | [FD-F0-01](URS_SRS_F0_User_Profile.md#fd-f0-01) |
| <a id="urs-f0-05"></a>URS-F0-05 | Have a separate profile for each YA, which starts as a copy of the previous year, so that a change in a later year never rewrites an earlier year | FR-0.1, F-033, BR-11 | [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) |
| <a id="urs-f0-06"></a>URS-F0-06 | When I change a fact, choose whether it also applies to the later YAs that are not filed | FR-0.5, usage | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) |
| <a id="urs-f0-07"></a>URS-F0-07 | See the history of my tax years: for each YA, whether it is not started, in progress, calculated or filed, and its main result | FR-0.6, owner prompt P-12 | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) |
| <a id="urs-f0-08"></a>URS-F0-08 | Open one tax year to see the profile it used and its saved calculations, and jump to the calculator, the spending list or the dashboard for that YA | FR-0.6, owner prompt P-12 | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) |
| <a id="urs-f0-09"></a>URS-F0-09 | Be sure that the profile of a filed YA cannot change unless I reopen the YA, and see which profile version each saved calculation used | FR-0.5, FR-3.7, NFR-9 | [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) |
| <a id="urs-f0-10"></a>URS-F0-10 | See the history of changes to a profile: who changed what, when, and from which value to which value, including changes made by support | FR-0.7, NFR-9, PRD section 5 | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) |
| <a id="urs-f0-11"></a>URS-F0-11 | Compare the profiles of two YAs and see what changed | FR-0.4, usage | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) |
| <a id="urs-f0-12"></a>URS-F0-12 | Let an admin help me with my profile fields without the admin seeing my income, tax or spending | FR-0.7, PRD section 8 | [FD-F0-07](URS_SRS_F0_User_Profile.md#fd-f0-07) |
| <a id="urs-f0-13"></a>URS-F0-13 | Use and change my profile offline, and have the changes arrive once and in order when I am online again | FR-0.8, NFR-2 | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) |
| <a id="urs-f0-14"></a>URS-F0-14 | Keep my name and language with my profile, and have my profile data included when I export my data and removed when I delete my account | FR-0.8, PRD sections 7 and 8, NFR-7 | [FD-F0-02](URS_SRS_F0_User_Profile.md#fd-f0-02) |
| <a id="urs-f0-15"></a>URS-F0-15 | Be asked for every fact that my reliefs depend on, and be unable to calculate, see reliefs or record spending for a year until I have answered them all | FR-0.2, FR-2.3, BR-11, owner decision 14/11/2026 | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) |

## A4. Flow diagrams

<a id="fd-f0-01"></a>
**[FD-F0-01](URS_SRS_F0_User_Profile.md#fd-f0-01). User flow in F0**

```mermaid
flowchart TD
  S(["Open Profile"]) --> H{"Profile exists<br/>for the YA?"}
  H -- "No, first use" --> ON["Guided creation<br/>FD-F0-03"]
  H -- "No, an earlier YA has one" --> RO["Copy from the nearest YA<br/>draft, notice shown<br/>FD-F0-04"]
  H -- "Yes" --> PS["Profile screen<br/>YA selector, completeness,<br/>facts, dependants"]
  ON --> PS
  RO --> PS
  PS --> T{"Choose a tab"}
  T -- "Dependants" --> DE["Add, change, remove<br/>a dependant<br/>FD-F0-05"]
  T -- "Tax-year history" --> HI["List of YAs with stage<br/>FD-F0-06"]
  T -- "Change history" --> CH["Versions of this profile:<br/>who, when, old, new"]
  T -- "Compare" --> CP["Pick two YAs<br/>FD-F0-06"]
  PS --> E{"Edit a fact?"}
  E -- "YA is filed" --> LK["Read only:<br/>reopen the YA in F1"]
  E -- "YA is open" --> ED["Edit and save<br/>FD-F0-05"]
  HI --> D["Tax-year detail"]
  D --> G{"Open for this YA"}
  G --> F1x["F1 calculator"]
  G --> F3x["F3 spending list"]
  G --> F4x["F4 dashboard"]
```

<a id="fd-f0-02"></a>
**[FD-F0-02](URS_SRS_F0_User_Profile.md#fd-f0-02). What F0 gives to and receives from other features**

```mermaid
flowchart LR
  F0(("F0 User profile<br/>and tax-year history"))
  F0 -->|"IF-11 profile facts"| F2["F2 Relief categories"]
  F0 -->|"IF-12 profile facts"| F1["F1 Tax calculator"]
  F0 -->|"IF-13 profile facts"| F3["F3 Spending records"]
  F0 -.->|"EV-03 ProfileChanged"| F4["F4 Dashboard"]
  F1 -->|"IF-16 YA summary"| F0
  F1 -.->|"EV-06 YearStatusChanged"| F0
  F0 -->|"IF-17 open a YA"| F1
  F0 -->|"IF-17 open a YA"| F3
  F0 -->|"IF-17 open a YA"| F4
  AD["Admin support"] -->|"manage profile fields"| F0
  AD -. "no tax figures" .-> F0
  F5["F5 Account and security"] -->|"IF-18 identity"| F0
  F5 -->|"IF-20 erase request"| F0
  F0 -->|"IF-19 export part"| F5
  F5 -->|"IF-21 user list"| AD
  F5 -.->|"EV-07, EV-08"| F0
  classDef cur fill:#fde68a,stroke:#b45309,stroke-width:3px,color:#111827
  class F0 cur
```

<a id="fd-f0-03"></a>
**[FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03). Creating the first profile (guided creation)**

```mermaid
flowchart TD
  S(["First sign-in or<br/>Complete your profile"]) --> A["Step 1 Account<br/>name and language"]
  A --> R["Step 2 Residency<br/>Malaysian tax resident?"]
  R -- "No" --> NR["Message: R1 supports<br/>residents only<br/>answer not saved"]
  NR --> R
  R -- "Yes" --> M["Step 3 Marital status"]
  M --> MS{"Which status?"}
  MS -- "Married" --> SP["Step 3a Spouse has income?<br/>Spouse disabled?"]
  MS -- "Divorced" --> AL["Step 3b Pays alimony<br/>to a former spouse?"]
  MS -- "Single or widowed" --> DS
  SP --> DS["Step 4 Own disability"]
  AL --> DS
  DS --> DP["Step 5 Dependants<br/>add each one,<br/>or tap I have none"]
  DP --> FH["Step 6 First-home loan?<br/>SPA date and price"]
  FH --> RV["Step 7 Review<br/>completeness shown"]
  RV --> SV["Save profile<br/>state active"]
  DS -.-> LV(["Leave at any step:<br/>answers so far are kept.<br/>Incomplete until every question is answered.<br/>F1 to F4 stay behind the gate"])
```

<a id="fd-f0-04"></a>
**[FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04). Life of the profile of one YA**

```mermaid
stateDiagram-v2
  [*] --> Draft: First profile, or copy to a new YA
  Draft --> Active: User confirms, or edits and saves
  Active --> Active: Edit, new version
  Draft --> Locked: F1 marks the YA filed, EV-06
  Active --> Locked: F1 marks the YA filed, EV-06
  Locked --> Active: F1 reopens the YA, EV-06
  note right of Locked
    Locked is derived from UserTaxYear.status = filed.
    The stored state stays Draft or Active.
    A Draft profile can be edited before it is confirmed.
  end note
```

<a id="fd-f0-05"></a>
**[FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05). Editing a profile, applying it to later YAs, saving offline**

```mermaid
flowchart TD
  S(["Tap Edit on a fact<br/>or a dependant"]) --> L{"YA filed?"}
  L -- "Yes" --> RO["Refused: reopen the YA in F1"]
  L -- "No" --> E["Change the value in the form"]
  E --> V{"Valid?"}
  V -- "Errors" --> E
  V -- "Warnings only" --> W["Show the warning,<br/>allow save"]
  V -- "OK" --> SV
  W --> SV["Save: new version row,<br/>stored on the device first"]
  SV --> OF{"Online?"}
  OF -- "No" --> QU["Queue in the outbox,<br/>send later in order"]
  OF -- "Yes" --> SY["Send to the server"]
  SV --> Q{"Later YAs<br/>that are not filed?"}
  Q -- "None" --> EV["Raise EV-03 for this YA"]
  Q -- "Some" --> P["Dialog: also apply to YA 2027?<br/>ticked by default"]
  P --> AP["For each ticked YA:<br/>apply only if its value equals the old value<br/>or is not answered"]
  AP --> EV
  EV --> RC["F1, F2, F3, F4 recalculate"]
```

<a id="fd-f0-06"></a>
**[FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06). Tax-year history, tax-year detail and comparison**

```mermaid
flowchart TD
  S(["Open Tax-year history"]) --> A["Ask F1 for YA summaries<br/>IF-16"]
  S --> B["Read profile rows<br/>and completeness"]
  A --> M["Merge by YA"]
  B --> M
  M --> ST{"Stage of each YA"}
  ST --> FI["Filed<br/>final snapshot figures"]
  ST --> CA["Calculated<br/>live estimate figures"]
  ST --> IP["In progress<br/>profile exists, no income"]
  ST --> NS["Not started"]
  FI --> LST["List, newest YA first"]
  CA --> LST
  IP --> LST
  NS --> LST
  LST --> T{"Tap a YA"}
  T --> D["Tax-year detail:<br/>profile used, saved calculations"]
  D --> X{"Choose"}
  X -- "Open calculator" --> F1x["F1 for this YA, IF-17"]
  X -- "Open spending" --> F3x["F3 list for this YA, IF-17"]
  X -- "Open dashboard" --> F4x["F4 for this YA, IF-17"]
  X -- "Compare profile with another YA" --> CP["Side by side:<br/>facts and dependants,<br/>changed rows marked"]
```

<a id="fd-f0-07"></a>
**[FD-F0-07](URS_SRS_F0_User_Profile.md#fd-f0-07). Admin support on a profile**

```mermaid
flowchart TD
  A(["Admin opens a user"]) --> L["User and YA list shows<br/>profile state and completeness,<br/>no tax figures"]
  L --> P["Profile in support mode:<br/>banner names whose profile"]
  P --> Y{"YA filed?"}
  Y -- "Yes" --> RO["View only"]
  Y -- "No" --> E["Edit profile fields<br/>and dependants"]
  E --> SV["Save: new version,<br/>updated_by is the admin id"]
  SV --> N["Owner sees a notice at next open:<br/>support changed these fields"]
  P -. "never shown" .-> X["Income, PCB, spending,<br/>estimates, receipts"]
```

<a id="fd-f0-08"></a>
**[FD-F0-08](URS_SRS_F0_User_Profile.md#fd-f0-08). Data F0 owns**

```mermaid
erDiagram
  USER ||--o{ TAXPAYERPROFILE : "one per YA"
  TAXPAYERPROFILE ||--o{ DEPENDANT : "has"
  USER ||--o{ USERTAXYEAR : "filed status, F1 owns"
  USER ||--o{ HOUSEHOLDLINK : "R2 screens"
  TAXPAYERPROFILE ||--o{ TAXESTIMATE : "used by, F1 owns"
  TAXESTIMATE ||--o{ TAXESTIMATEDEPENDANT : "dependant rows used, F1 owns"
  DEPENDANT ||--o{ TAXESTIMATEDEPENDANT : "by row_id"
  TAXPAYERPROFILE {
    uuid row_id
    uuid profile_id
    int year
    int copied_from_year
    string state
    string residency_status
    string marital_status
    bool spouse_has_income
    bool spouse_is_disabled
    bool pays_alimony
    bool is_disabled
    bool has_first_home
    date first_home_spa_date
    int first_home_price_sen
    bool dependants_confirmed
    int version_no
    bool is_current
  }
  DEPENDANT {
    uuid row_id
    uuid dependant_id
    uuid profile_id
    uuid person_key
    string display_name
    string type
    date date_of_birth
    bool is_disabled
    bool is_unmarried
    string education_level
    int version_no
    bool is_current
  }
```

## A5. Relationship with other features

<a id="fd-00"></a>
**FD-00. System map of the profile (F0), the four core features and account and security (F5) (identical in all six documents; the feature of this document is highlighted)**

```mermaid
flowchart LR
  A["Admin<br/>rules manager"]
  F0["F0 User profile<br/>and tax-year history"]
  AS["Admin<br/>support"]
  F2["F2 Relief categories<br/>and ranges"]
  F3["F3 Spending records"]
  F1["F1 Tax calculator<br/>for any year"]
  F4["F4 Dashboard"]
  F5["F5 Account<br/>and security"]
  A -->|"publish rules"| F2
  F0 -->|"IF-11 profile facts"| F2
  F0 -->|"IF-12 profile facts"| F1
  F0 -->|"IF-13 profile facts"| F3
  F1 -->|"IF-16 summary"| F0
  F0 -->|"IF-17 open a YA<br/>(F1, F3, F4)"| F1
  AS -->|"edit profile"| F0
  F2 -->|"IF-01 rule set"| F1
  F2 -->|"IF-02 limits"| F3
  F3 -->|"IF-03 expense stats"| F2
  F3 -->|"IF-04 allocation result"| F1
  F1 -->|"IF-05 income inputs"| F3
  F1 -->|"IF-06 estimate"| F2
  F1 -->|"IF-06 estimate"| F4
  F2 -->|"IF-07 catalogue"| F4
  F3 -->|"IF-08 receipt counts"| F4
  F4 -->|"IF-09 scenario"| F1
  F2 -->|"IF-10, IF-15"| F3
  F4 -->|"IF-10, IF-15"| F3
  F1 -->|"IF-15 prefill"| F3
  F2 -.->|"IF-14 RuleSetChanged"| F1
  F2 -.->|"IF-14"| F3
  F2 -.->|"IF-14"| F4
  F0 -.->|"EV-03 ProfileChanged"| F4
  F1 -.->|"EV-06 YearStatusChanged"| F0
  F5 <-->|"IF-18 identity (all features)<br/>IF-19 export, IF-20 erase"| F0
  F5 <-->|"IF-19 export, IF-20 erase"| F1
  F5 <-->|"IF-19 export, IF-20 erase"| F3
  F5 -->|"IF-21 user list"| AS
  F5 -.->|"EV-07, EV-08"| F0
  classDef cur fill:#fde68a,stroke:#b45309,stroke-width:3px,color:#111827
  classDef sup fill:#e5e7eb,stroke:#6b7280,color:#111827
  class A,AS sup
  class F0 cur
```

Reading the map: a solid arrow is data a feature reads or receives; a dashed arrow is an event. F0 owns the profile and the profile of every YA; the four core features only read it. F5 owns the account and the sign-in; it tells every feature who is signed in (IF-18, drawn once, to F0), asks F0, F1 and F3 for their part of a data export (IF-19) and tells them to erase (IF-20). F2 and F4 own no user data, so they take part only through IF-18. F1 and F3 depend on each other, so the order of calculation is fixed: F1 sends income inputs (IF-05), F3 allocates claims (IF-04), then F1 finishes the tax chain. That order is drawn in [SQ-F1-01](URS_SRS_F1_Tax_Calculator.md#sq-f1-01).


**Interfaces (identical in all six documents).** "Provider spec" is the SRS row that builds the data; "Consumer spec" is the SRS row that uses it.

| ID | From | To | Data carried | Trigger | Provider spec | Consumer spec |
| --- | --- | --- | --- | --- | --- | --- |
| IF-01 | F2 | F1 | Rule set of the selected YA plus, for this user, the evaluated rules: per category applicable or not, effective cap, tier, sub-limits, shared group, claim frequency | YA selected; EV-03; EV-04 | [SRS-F2-13](URS_SRS_F2_Relief_Categories.md#srs-f2-13) | [SRS-F1-01](URS_SRS_F1_Tax_Calculator.md#srs-f1-01) |
| IF-02 | F2 | F3 | Categories open to this user for the YA, with limits, sub-limits, shared group, frequency, required documents, beneficiary rule | Expense form opened; YA changed; EV-04 | [SRS-F2-13](URS_SRS_F2_Relief_Categories.md#srs-f2-13) | [SRS-F3-02](URS_SRS_F3_Spending_Records.md#srs-f3-02) |
| IF-03 | F3 | F2 | Per category: expense count, actual spend, applied, over cap, expenses missing a receipt | Category detail opened; EV-01 | [SRS-F3-14](URS_SRS_F3_Spending_Records.md#srs-f3-14) | [SRS-F2-06](URS_SRS_F2_Relief_Categories.md#srs-f2-06) |
| IF-04 | F3 | F1 | Allocation result: applied amount per category (spending and income-sourced), deductions applied, aggregate income before donations | Any change to expenses, income, profile or rules | [SRS-F3-14](URS_SRS_F3_Spending_Records.md#srs-f3-14) | [SRS-F1-06](URS_SRS_F1_Tax_Calculator.md#srs-f1-06) |
| IF-05 | F1 | F3 | Income inputs: total income for the YA, and the amount already counted by income-sourced categories (employee EPF, SOCSO and EIS) | EV-02 | [SRS-F1-05](URS_SRS_F1_Tax_Calculator.md#srs-f1-05) | [SRS-F3-07](URS_SRS_F3_Spending_Records.md#srs-f3-07) |
| IF-06 | F1 | F2, F4 | Estimate: full tax chain, reliefs by category (applied, effective cap, room, source), PCB figures, labels | Every recalculation (EV-05) | [SRS-F1-07](URS_SRS_F1_Tax_Calculator.md#srs-f1-07), [SRS-F1-13](URS_SRS_F1_Tax_Calculator.md#srs-f1-13) | [SRS-F2-05](URS_SRS_F2_Relief_Categories.md#srs-f2-05), [SRS-F4-02](URS_SRS_F4_Dashboard.md#srs-f4-02) |
| IF-07 | F2 | F4 | Catalogue summary (category, group, status, effective cap), TaxYear dates (period, filing deadline) | YA selected; EV-04 | [SRS-F2-13](URS_SRS_F2_Relief_Categories.md#srs-f2-13) | [SRS-F4-02](URS_SRS_F4_Dashboard.md#srs-f4-02) |
| IF-08 | F3 | F4 | Receipt counts per category and in total: with receipt, missing, pending upload; expense counts | EV-01 | [SRS-F3-14](URS_SRS_F3_Spending_Records.md#srs-f3-14) | [SRS-F4-04](URS_SRS_F4_Dashboard.md#srs-f4-04), [SRS-F4-08](URS_SRS_F4_Dashboard.md#srs-f4-08) |
| IF-09 | F4 | F1 | Scenario request (as recorded for any YA, no reliefs, use room of listed categories, use all room) and the scenario estimate | Dashboard load; EV-05 | [SRS-F1-18](URS_SRS_F1_Tax_Calculator.md#srs-f1-18) | [SRS-F4-05](URS_SRS_F4_Dashboard.md#srs-f4-05), [SRS-F4-06](URS_SRS_F4_Dashboard.md#srs-f4-06) |
| IF-10 | F2, F4 | F3 | Navigate to the spending list with a filter: YA, category, receipt status | User taps a count or alert | [SRS-F3-15](URS_SRS_F3_Spending_Records.md#srs-f3-15) | [SRS-F2-06](URS_SRS_F2_Relief_Categories.md#srs-f2-06), [SRS-F4-11](URS_SRS_F4_Dashboard.md#srs-f4-11) |
| IF-11 | F0 | F2 | Profile facts of the selected YA: marital status, spouse income and disability, own disability, dependants with date of birth, education level and disability, first-home facts, whether the dependants list is confirmed, and whether the profile is complete | EV-03 | [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) | [SRS-F2-04](URS_SRS_F2_Relief_Categories.md#srs-f2-04) |
| IF-12 | F0 | F1 | The same profile facts and the complete flag | EV-03 | [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) | [SRS-F1-04](URS_SRS_F1_Tax_Calculator.md#srs-f1-04) |
| IF-13 | F0 | F3 | The same profile facts and the complete flag of the YA the expense falls in, used to check eligibility and the beneficiary | EV-03 | [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) | [SRS-F3-02](URS_SRS_F3_Spending_Records.md#srs-f3-02), [SRS-F3-03](URS_SRS_F3_Spending_Records.md#srs-f3-03) |
| IF-14 | F2 | F1, F3, F4 | RuleSetChanged event: YA and new rule version | Admin publishes ([SRS-F2-11](URS_SRS_F2_Relief_Categories.md#srs-f2-11)) | [SRS-F2-11](URS_SRS_F2_Relief_Categories.md#srs-f2-11) | [SRS-F1-15](URS_SRS_F1_Tax_Calculator.md#srs-f1-15), [SRS-F3-14](URS_SRS_F3_Spending_Records.md#srs-f3-14), [SRS-F4-10](URS_SRS_F4_Dashboard.md#srs-f4-10) |
| IF-15 | F1, F2, F4 | F3 | Open the add-expense form pre-filled: YA, category, optional sub-limit, optional amount | User taps "Add as expense" | [SRS-F3-15](URS_SRS_F3_Spending_Records.md#srs-f3-15) | [SRS-F1-16](URS_SRS_F1_Tax_Calculator.md#srs-f1-16), [SRS-F2-06](URS_SRS_F2_Relief_Categories.md#srs-f2-06), [SRS-F4-11](URS_SRS_F4_Dashboard.md#srs-f4-11) |
| IF-16 | F1 | F0 | Tax-year summary for every stored YA: status and filed date, whether income exists, the live estimate (tax payable, total reliefs, chargeable income, labels) and the saved calculations (id, trigger, date, figures, profile id and profile version used, and the row ids of the dependants used) | History list or detail opened; EV-05; EV-06 | [SRS-F1-23](URS_SRS_F1_Tax_Calculator.md#srs-f1-23) | [SRS-F0-11](URS_SRS_F0_User_Profile.md#srs-f0-11), [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12) |
| IF-17 | F0 | F1, F3, F4 | Open a feature for a chosen YA, with an optional filter (F3: receipt status) | User taps an action on a tax year | [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12) | [SRS-F1-01](URS_SRS_F1_Tax_Calculator.md#srs-f1-01), [SRS-F3-15](URS_SRS_F3_Spending_Records.md#srs-f3-15), [SRS-F4-01](URS_SRS_F4_Dashboard.md#srs-f4-01) |
| IF-18 | F5 | F0, F1, F3 (F2 and F4 read the role only, [OI-F5-05](URS_SRS_F5_Account_Security.md#oi-f5-05)) | Signed-in identity: user id, role (user or admin), language, session expiry, device id, whether two-factor login is on | App start; sign-in; session refresh; EV-07; EV-08 | [SRS-F5-18](URS_SRS_F5_Account_Security.md#srs-f5-18) | [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19), [SRS-F1-24](URS_SRS_F1_Tax_Calculator.md#srs-f1-24), [SRS-F3-18](URS_SRS_F3_Spending_Records.md#srs-f3-18) |
| IF-19 | F0, F1, F3 | F5 | Export part: every row the feature owns for the user, all versions, as records, plus the list of files (F3) | The export job runs ([SRS-F5-14](URS_SRS_F5_Account_Security.md#srs-f5-14)) | [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19), [SRS-F1-24](URS_SRS_F1_Tax_Calculator.md#srs-f1-24), [SRS-F3-18](URS_SRS_F3_Spending_Records.md#srs-f3-18) | [SRS-F5-14](URS_SRS_F5_Account_Security.md#srs-f5-14) |
| IF-20 | F5 | F0, F1, F3 | Erase request: delete every row and file of the user, or, when the request names a YA, only the rows and files of that YA, and answer with the counts | The user confirms the deletion of a YA past its 7 years ([SRS-F5-21](URS_SRS_F5_Account_Security.md#srs-f5-21)); in the launch account also when the grace period ends ([SRS-F5-16](URS_SRS_F5_Account_Security.md#srs-f5-16)) | [SRS-F5-16](URS_SRS_F5_Account_Security.md#srs-f5-16), [SRS-F5-21](URS_SRS_F5_Account_Security.md#srs-f5-21) | [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19), [SRS-F1-24](URS_SRS_F1_Tax_Calculator.md#srs-f1-24), [SRS-F3-18](URS_SRS_F3_Spending_Records.md#srs-f3-18) |
| IF-21 | F5 | F0 | User list for support: user id, name, email, status, role, two-factor flag, last sign-in date; no tax data | An admin opens the user list | [SRS-F5-17](URS_SRS_F5_Account_Security.md#srs-f5-17) | [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16) |

**Events**

| ID | Event | Raised by | Heard by |
| --- | --- | --- | --- |
| EV-01 | ExpenseChanged (ya, expense ids) | F3, after every local save, edit, delete or sync | F1, F2, F4 |
| EV-02 | IncomeChanged (ya) | F1, after every income or PCB save | F3 (refresh IF-05), F4 |
| EV-03 | ProfileChanged (ya, profile id, version) | F0, after every profile or dependant save, copy to a new YA, or apply to later YAs | F1, F2, F3, F4 |
| EV-04 | RuleSetChanged (ya, version) = IF-14 | F2 | F1, F3, F4 |
| EV-05 | EstimateComputed (ya) | F1, after every recalculation | F2, F4 |
| EV-06 | YearStatusChanged (ya, status filed or open) | F1, after mark as filed or reopen ([SRS-F1-21](URS_SRS_F1_Tax_Calculator.md#srs-f1-21)) | F0, F4 |
| EV-07 | AccountStatusChanged (user, status active, disabled or deletion_pending) | F5, after an admin disables or enables the account, a deletion request or its cancel ([SRS-F5-15](URS_SRS_F5_Account_Security.md#srs-f5-15), [SRS-F5-17](URS_SRS_F5_Account_Security.md#srs-f5-17)) | F0, F1, F3 |
| EV-08 | SessionEnded (user, device, reason: signed out, expired, revoked, password changed) | F5, whenever a session ends ([SRS-F5-08](URS_SRS_F5_Account_Security.md#srs-f5-08), [SRS-F5-09](URS_SRS_F5_Account_Security.md#srs-f5-09)) | F0, F1, F3 |


**Data ownership (identical in all six documents).** O = owns and writes; R = reads; Agg = reads only aggregated results through an interface; none = no access. Export and erase mean the feature supplies its part to F5 (IF-19) and deletes it on request (IF-20). "Admin" can touch the profile (while its YA is not filed), the account's name and language, and file names only.

| Entity | F0 | F1 | F2 | F3 | F4 | F5 | Admin |
| --- | --- | --- | --- | --- | --- | --- | --- |
| User.name, User.language, TaxpayerProfile (one per YA, DA-16), Dependant, HouseholdLink | O | R (IF-12) | R (IF-11) | R (IF-13) | none | Export, erase | Manage name, language and profile fields of a YA that is not filed |
| User.email, role, status; Credential, Session, ConsentRecord, Invitation, DataRequest, SecurityEvent (DA-21 to DA-24) | R (IF-18) | R (IF-18) | R (IF-18, role) | R (IF-18) | R (IF-18, role) | O | Invite, disable, enable, send a reset email. No password, no email change, no two-factor off |
| IncomeRecord | none | O | none | Agg (IF-05) | Agg (IF-06) | Export, erase | none |
| UserTaxYear (DA-12: filed status per user) | R (lock follows status) | O | none | R | R | Export, erase | none |
| TaxEstimate, TaxEstimateDependant (DA-29) | Agg (IF-16) | O | Agg (IF-06) | none | R | Export, erase | none |
| TaxYear, TaxBand, RebateRule | none | R (IF-01) | O | none | R (IF-07) | none | Create and edit |
| RuleTestRun (DA-27) | none | none | O | none | none | none | Runs the tests in the browser; no edit |
| ReliefCategory, ReliefRule, SubLimit, RuleTier | none | R (IF-01) | O | R (IF-02) | R (IF-07) | none | Create and edit |
| Expense, ExpenseAllocation | none | Agg (IF-04) | Agg (IF-03) | O | Agg (IF-08) | Export, erase | none (amounts and descriptions are confidential) |
| Receipt | none | none | none | O | Agg (IF-08) | Export, erase | File name and type only; upload, download, delete on request ([OI-F3-01](URS_SRS_F3_Spending_Records.md#oi-f3-01)) |


**A5.4 Inter-related data for F0**

| Data | Direction | Other feature | What F0 uses it for, or gives it for | Interface | If it is missing or late |
| --- | --- | --- | --- | --- | --- |
| Profile facts and dependants of one YA | out | F1, F2, F3 | Reliefs, applicable categories, beneficiary choices | IF-12, IF-11, IF-13 | A profile with an open question is Incomplete (complete = false); the receiving feature shows the gate "Complete your profile" and does not calculate |
| ProfileChanged (ya) | out | F1, F2, F3, F4 | Recalculate and redraw the YA named in the event | EV-03 | Not applicable |
| YA summaries and saved calculations | in | F1 | Tax-year history list and detail | IF-16 | The Result column shows "Updating"; the profile columns still show |
| YearStatusChanged (ya, status) | in | F1 | Lock or unlock the profile of the YA; refresh the history | EV-06 | F0 reads UserTaxYear whenever a screen opens, so a missed event is corrected on open |
| Filed status of a YA | in | F1 | Derived lock of the profile | read of UserTaxYear | Treated as open until read; a refused write on sync corrects it ([SRS-F0-10](URS_SRS_F0_User_Profile.md#srs-f0-10)) |
| Open a feature for a YA | out | F1, F3, F4 | Jump from the history | IF-17 | Not applicable |
| Signed-in identity: user id, role, language | in | F5 | Decide whose data F0 reads and writes, and whether the admin rules of [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16) apply | IF-18 | Offline, the identity stored at the last sign-in is used until the session expires ([SRS-F5-09](URS_SRS_F5_Account_Security.md#srs-f5-09)) |
| Export part of the profile data | out | F5 | The user's data export | IF-19 | Not applicable |
| Erase request | in | F5 | Delete the user's profile data when the deletion grace period ends | IF-20 | F5 repeats the request until F0 confirms ([SRS-F5-16](URS_SRS_F5_Account_Security.md#srs-f5-16)) |
| User list for support | in | F5 | An admin opens a user in support mode | IF-21 | No list: support mode cannot open |
| AccountStatusChanged, SessionEnded | in | F5 | Stop sending the outbox and show the notice | EV-07, EV-08 | F0 learns on the next server call, which is refused with the same notice |

## A6. Assumptions and constraints

1. Facts are kept per YA. The profile used for a YA is that YA's own profile ([SD-F0-01](URS_SRS_F0_User_Profile.md#sd-f0-01)). This settles F-033.
2. A profile is data about people, some of them children, so F0 keeps the least it needs: a nickname instead of a legal name, no identity numbers, no addresses ([SD-F0-06](URS_SRS_F0_User_Profile.md#sd-f0-06), NFR-7).
3. Every age test uses the age at the end of the YA, unless a rule names another date ([OI-F1-01](URS_SRS_F1_Tax_Calculator.md#oi-f1-01)).
4. A filed YA is locked. Locking is derived from the filed status that F1 owns, never stored in F0 ([SD-F0-12](URS_SRS_F0_User_Profile.md#sd-f0-12)).
5. All reads and writes use data on the device, so F0 works offline.
6. R1 is for the product owner only; HouseholdLink has no screen.
7. Every visible question is mandatory. Until the profile of a YA is Complete, F1, F2, F3 and F4 stay behind a gate for that YA ([SD-F0-14](URS_SRS_F0_User_Profile.md#sd-f0-14)).

---

# Part B. System Requirements Specification (SRS)

## B1. Functional specifications

### B1.1 Creating a profile

| ID | Specification | Basis | URS | Flow | Test |
| --- | --- | --- | --- | --- | --- |
| <a id="srs-f0-01"></a>SRS-F0-01 | **Guided creation of the first profile.** 1. Trigger: the first sign-in of a user (after sign-up, and in the launch account after the email is verified, [SRS-F5-03](URS_SRS_F5_Account_Security.md#srs-f5-03)) who has no TaxpayerProfile row, or a tap on "Complete your profile" on the gate screen of F1, F2, F3 or F4. 2. Seven steps in this order: 1 Account (name and language; the email is shown, read only), 2 Residency, 3 Marital status (3a spouse questions when married, 3b alimony question when divorced), 4 Own disability and pension scheme (Q6, Q12), 5 Dependants, 6 First-home loan, 7 Review. 3. The profile is created for the current YA (the YA whose period contains today's date, [SD-F0-02](URS_SRS_F0_User_Profile.md#sd-f0-02)). 4. Each step saves when "Next" is tapped, as a versioned save ([SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08)). "Back" never loses an answer. Leaving the flow keeps every saved step. 5. Step 1 is shown only when name or language is empty (the email was entered at sign-up, [SRS-F5-01](URS_SRS_F5_Account_Security.md#srs-f5-01)). 6. Each question is plain language with a one-line help text that names the reliefs the answer affects, for example at step 3: "Decides the spouse relief, the alimony relief and the spouse rebate". 7. Step 7 lists every answer with the completeness ([SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03)). "Save profile" is offered only when every visible question is answered, and sets state = active. No step can be skipped ([SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03)). | PRD section 7 (Sign in and onboarding), FR-2.3, [SD-F0-02](URS_SRS_F0_User_Profile.md#sd-f0-02) | [URS-F0-01](URS_SRS_F0_User_Profile.md#urs-f0-01) | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) | [TC-F0-01](URS_SRS_F0_User_Profile.md#tc-f0-01), [TC-F0-02](URS_SRS_F0_User_Profile.md#tc-f0-02) |
| <a id="srs-f0-02"></a>SRS-F0-02 | **Questions, answers and visibility.** The questions are exactly those in B3.1. 1. A yes or no question has two answers, Yes and No, and no answer is preselected; until the user answers, the question is open (stored as null, DA-20). Marital status is a choice of single, married, divorced or widowed, not a yes or no question. 2. A question is shown only when its "Shown when" condition is true. When a condition becomes false (for example marital status changes from married to divorced), the facts of the hidden questions are set to null in the same versioned save, and the user is told which answers were cleared. 3. Every visible question is mandatory ([SD-F0-14](URS_SRS_F0_User_Profile.md#sd-f0-14)); a question that is not shown is not applicable and is not asked. 4. The answer "No" to the residency question is not accepted in R1. The message is "R1 supports resident individuals only. Non-resident tax is not included." and the question stays not answered ([SD-F0-04](URS_SRS_F0_User_Profile.md#sd-f0-04)). 5. Account fields in F0: name 1 to 100 characters; language English or Bahasa Malaysia. The email is not edited in F0 ([SRS-F5-11](URS_SRS_F5_Account_Security.md#srs-f5-11)). | FR-2.3, BR-11, DA-20, [SD-F0-04](URS_SRS_F0_User_Profile.md#sd-f0-04), [SD-F0-14](URS_SRS_F0_User_Profile.md#sd-f0-14), [SD-F0-18](URS_SRS_F0_User_Profile.md#sd-f0-18) | [URS-F0-01](URS_SRS_F0_User_Profile.md#urs-f0-01), [URS-F0-02](URS_SRS_F0_User_Profile.md#urs-f0-02), [URS-F0-15](URS_SRS_F0_User_Profile.md#urs-f0-15) | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) | [TC-F0-01](URS_SRS_F0_User_Profile.md#tc-f0-01), [TC-F0-04](URS_SRS_F0_User_Profile.md#tc-f0-04), [TC-F0-26](URS_SRS_F0_User_Profile.md#tc-f0-26), [TC-F0-27](URS_SRS_F0_User_Profile.md#tc-f0-27), [TC-F0-33](URS_SRS_F0_User_Profile.md#tc-f0-33) |
| <a id="srs-f0-03"></a>SRS-F0-03 | **Completeness and the gate.** 1. Visible questions are the questions of B3.1 whose "Shown when" is true for the current answers. The dependants question counts as answered when dependants_confirmed is true and every dependant has every field answered ([SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07)). The first-home question counts as answered when has_first_home is not null. 2. Progress = answered visible questions divided by visible questions, as a whole percentage rounded down, shown with the count, for example "3 of 7 answered, 42%". 3. Status: **Incomplete** when any visible question is open; **Complete** when every visible question is answered. 4. No step has "Skip for now". The user can leave the flow, and the profile stays Incomplete. 5. **Gate.** While the profile of a YA is Incomplete, F1, F2, F3 and F4 show for that YA the screen "Complete your profile for YA {y}", with the list of open questions and the button "Answer the next question", which opens the first open question ([SRS-F0-01](URS_SRS_F0_User_Profile.md#srs-f0-01)). For that YA they do not calculate, show relief status or amounts, or accept income or an expense dated in it. A YA with a Complete profile works normally; the profile screen, the tax-year history, the data export and sign-out are never gated ([SRS-F1-04](URS_SRS_F1_Tax_Calculator.md#srs-f1-04), [SRS-F2-04](URS_SRS_F2_Relief_Categories.md#srs-f2-04), [SRS-F3-02](URS_SRS_F3_Spending_Records.md#srs-f3-02), [SRS-F4-04](URS_SRS_F4_Dashboard.md#srs-f4-04)). 6. The gate lifts when the last open question is saved. It uses device data, so it works offline. 7. A profile copied to a new YA is Incomplete until the user confirms the dependants list, so the gate shows once for each new YA ([SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04)). | FR-2.3, [SD-F0-03](URS_SRS_F0_User_Profile.md#sd-f0-03), [SD-F0-14](URS_SRS_F0_User_Profile.md#sd-f0-14) | [URS-F0-01](URS_SRS_F0_User_Profile.md#urs-f0-01), [URS-F0-04](URS_SRS_F0_User_Profile.md#urs-f0-04), [URS-F0-15](URS_SRS_F0_User_Profile.md#urs-f0-15) | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) | [TC-F0-02](URS_SRS_F0_User_Profile.md#tc-f0-02), [TC-F0-03](URS_SRS_F0_User_Profile.md#tc-f0-03), [TC-F0-26](URS_SRS_F0_User_Profile.md#tc-f0-26) |
| <a id="srs-f0-04"></a>SRS-F0-04 | **Profile of a new YA (copy forward).** 1. A YA needs a profile as soon as any feature opens it: the YA selector in F1, F2 or F4, the add-expense form in F3 (the YA of the date), or the YA selector of F0. If the user has no profile row for that YA, F0 creates one before the feature reads it. F0 does this only for a YA that has a rule set (the list of such YAs comes from F2, as for the history list, [SRS-F0-11](URS_SRS_F0_User_Profile.md#srs-f0-11)); for any other year it creates nothing ([SD-F0-19](URS_SRS_F0_User_Profile.md#sd-f0-19)). 2. The new row copies every fact and every dependant from the nearest earlier YA that has a profile (the largest year below the new one). If there is no earlier one, it copies from the nearest later one. If the user has no profile at all, F0 starts the guided creation ([SRS-F0-01](URS_SRS_F0_User_Profile.md#srs-f0-01)). 3. The copy sets year = the new YA, copied_from_year = the source year, state = draft and dependants_confirmed = false, and gives each dependant row a new row_id (UUID v7) and a dependant_id (UUID v5 of "{profile_id}:{person_key}", [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17)), with the same person_key (DA-16, DA-17, DA-28). created_by and updated_by are the SYSTEM user, because the copy is a system action. 4. A draft profile that is Complete is used by F1, F2 and F3 exactly like an active one, and the screens show the notice "Profile for YA {y} was copied from YA {s} on {date}. Check it." with two buttons: "Confirm profile" (sets state = active, facts unchanged) and "Review" (opens the profile screen). 5. Because dependants_confirmed is false after a copy, the profile is Incomplete and the gate shows until the user confirms the dependants list ([SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07)). 6. The system never copies over an existing row. 7. The profile_id is deterministic ([SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17)), so two devices that create the same YA's profile create one profile, and the server merges their rows as versions. | F-033, DA-16, DA-17, DA-28, [SD-F0-01](URS_SRS_F0_User_Profile.md#sd-f0-01), [SD-F0-02](URS_SRS_F0_User_Profile.md#sd-f0-02), [SD-F0-19](URS_SRS_F0_User_Profile.md#sd-f0-19) | [URS-F0-05](URS_SRS_F0_User_Profile.md#urs-f0-05) | [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) | [TC-F0-07](URS_SRS_F0_User_Profile.md#tc-f0-07), [TC-F0-08](URS_SRS_F0_User_Profile.md#tc-f0-08), [TC-F0-32](URS_SRS_F0_User_Profile.md#tc-f0-32) |

### B1.2 Profile screen, dependants, saving

| ID | Specification | Basis | URS | Flow | Test |
| --- | --- | --- | --- | --- | --- |
| <a id="srs-f0-05"></a>SRS-F0-05 | **Profile screen.** Top to bottom: 1. YA selector (every stored YA, newest first; default the current YA) with a badge: Draft, Active or Filed. 2. Completeness card with the status chip and the button "Answer the next question". 3. A notice when the state is draft ([SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04)) or when support changed fields since the owner last opened the screen ([SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16)). 4. Section "About you": residency, marital status, spouse questions, alimony, own disability. 5. Section "Dependants": a card per dependant (nickname, type, age at the YA's end, disability, education level) and "Add dependant"; the line "Dependants list confirmed" or "Not confirmed yet". 6. Section "First home": has_first_home, SPA date, price. 7. Each answer row shows the answer or "Not answered", an Edit button, and chips naming the reliefs it affects (B3.1), for example "R03 Spouse or alimony". 8. Footer links: Tax-year history, Change history, Compare. 9. A filed YA shows every row read only, with the banner "YA {y} is filed. Reopen it in F1 to change this profile.", and the link opens F1 ([SRS-F1-21](URS_SRS_F1_Tax_Calculator.md#srs-f1-21)). | FR-2.3, [SD-F0-03](URS_SRS_F0_User_Profile.md#sd-f0-03) | [URS-F0-04](URS_SRS_F0_User_Profile.md#urs-f0-04), [URS-F0-09](URS_SRS_F0_User_Profile.md#urs-f0-09) | [FD-F0-01](URS_SRS_F0_User_Profile.md#fd-f0-01), [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) | [TC-F0-03](URS_SRS_F0_User_Profile.md#tc-f0-03), [TC-F0-12](URS_SRS_F0_User_Profile.md#tc-f0-12) |
| <a id="srs-f0-06"></a>SRS-F0-06 | **Validation of facts.** **Errors (save is blocked):** a date that is not a valid date; first_home_price of RM 0.00 or less, or above RM 99,999,999.99, or with more than 2 decimals; a spouse or alimony answer sent while marital status does not show that question. **Warnings (save is allowed):** first_home_spa_date before 01/01/2025 or after 31/12/2027: "First-home loan relief is for an agreement signed from 01/01/2025 to 31/12/2027"; first_home_price above RM 750,000.00: "No relief tier covers a price above RM 750,000"; first_home_spa_date after the end of the YA being edited: "The agreement is dated after this YA". Money is stored as sen (DA-02 convention, NFR-11). | FR-2.3, PRD section 2.3 (R06), NFR-11 | [URS-F0-02](URS_SRS_F0_User_Profile.md#urs-f0-02) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | [TC-F0-22](URS_SRS_F0_User_Profile.md#tc-f0-22) |
| <a id="srs-f0-07"></a>SRS-F0-07 | **Dependants.** 1. A dependant is a child or a parent (type). At most 20 per YA. 2. Fields: nickname (display_name, 1 to 50 characters, required; help text "A nickname is enough. Do not enter an identity number."), type, date of birth (required), is_disabled (Yes or No); for a child also is_unmarried (Yes or No) and education_level (none, school, pre_university, diploma_or_above_my, degree_or_above_overseas, other; [SD-F0-10](URS_SRS_F0_User_Profile.md#sd-f0-10)); for a child also relief_shared ("Is this child's relief shared 50/50 with someone who is not your spouse living with you, for example a former spouse?", Yes or No) and own_income_above_relief ("Does this child have own income above the child relief?", Yes or No) (DA-26; LHDN Form BE notes, G16). Parents have no is_unmarried and no education_level. 3. **Errors:** date of birth missing, invalid, in the future, or more than 120 years ago; nickname empty or over 50 characters; a 21st dependant. 4. **Age** = whole years completed on a reference date. The default reference date is the YA's period end, so age at 31/12/2026 for a person born 31/12/2008 is 18, and for a person born 01/01/2009 it is 17. Each card shows "Age at 31/12/{y}: n". 5. Every field above is mandatory: a dependant with an open field shows "Incomplete", and the list cannot be confirmed until every dependant is complete. The list is confirmed with "These are all my dependants" or "I have no dependants", which sets dependants_confirmed = true. Adding, changing or removing a dependant does not reset it. A copy to a new YA resets it ([SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04)). 6. **Removal** is a soft delete (deleted_at, deleted_by) of this YA's row only. The dependant stays in earlier YAs and in the history. An expense that already names the removed dependant keeps the link, and F3 shows the name with "(removed)" ([SD-F0-13](URS_SRS_F0_User_Profile.md#sd-f0-13)). | PRD section 5 (Dependant), BR-11, DA-17, DA-20, [SD-F0-06](URS_SRS_F0_User_Profile.md#sd-f0-06), [SD-F0-10](URS_SRS_F0_User_Profile.md#sd-f0-10), [SD-F0-13](URS_SRS_F0_User_Profile.md#sd-f0-13) | [URS-F0-03](URS_SRS_F0_User_Profile.md#urs-f0-03) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | [TC-F0-05](URS_SRS_F0_User_Profile.md#tc-f0-05), [TC-F0-06](URS_SRS_F0_User_Profile.md#tc-f0-06) |
| <a id="srs-f0-08"></a>SRS-F0-08 | **Saving and versions.** 1. Every save of the profile inserts a new TaxpayerProfile row: its own row_id (UUID v7, made on the device), the same profile_id, version_no + 1, is_current = true, the old row is_current = false; updated_by is the acting user (the admin id for support, the SYSTEM user for a copy). One save holds every field changed in one form submit. 2. Adding, changing and removing a dependant are versioned the same way: each save inserts a new Dependant row (its own row_id, the same dependant_id, version_no + 1, is_current = true), and person_key never changes. A dependant save does not insert a TaxpayerProfile row and does not change the version_no of the profile; the profile and each dependant keep their own version numbers, and a saved calculation records both ([SD-F0-16](URS_SRS_F0_User_Profile.md#sd-f0-16), DA-29). 3. A save that changes no value writes nothing. 4. The save to the device finishes in under 100 ms, then F0 raises EV-03 (ya, profile id, version). Nothing waits for the server. 5. Offline behaviour is in [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17). | NFR-9, PRD section 5, DA-16, DA-28, [SD-F0-16](URS_SRS_F0_User_Profile.md#sd-f0-16) | [URS-F0-10](URS_SRS_F0_User_Profile.md#urs-f0-10), [URS-F0-13](URS_SRS_F0_User_Profile.md#urs-f0-13) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05), [FD-F0-08](URS_SRS_F0_User_Profile.md#fd-f0-08) | [TC-F0-18](URS_SRS_F0_User_Profile.md#tc-f0-18), [TC-F0-24](URS_SRS_F0_User_Profile.md#tc-f0-24), [TC-F0-28](URS_SRS_F0_User_Profile.md#tc-f0-28) |
| <a id="srs-f0-09"></a>SRS-F0-09 | **Apply a change to later YAs.** 1. After a save that changed at least one fact or dependant, F0 looks for later YAs (year above the edited year) that have a profile row and are not filed. If there are none, nothing more happens. 2. Otherwise a dialog asks "Also apply this change to later years?" with a tick box for each such YA, ticked by default and labelled Draft or Active. A filed later YA is listed greyed as "Filed, not changed". Earlier YAs are never offered; to change an earlier open YA the user selects it and edits it. 3. For each ticked YA and each changed fact: if that YA's value equals the old value, or is not answered, F0 sets the new value in a versioned save of that YA (updated_by is the acting user). If it holds a different answer, F0 keeps it and lists "Kept: {fact} in YA {y} (you set a different answer)". If it already equals the new value, nothing is done. 4. A dependant added applies to a ticked YA only when no dependant with the same person_key exists there. A change to a dependant's fact follows rule 3, matched by person_key. A removal is offered as "This YA only" or "This and later YAs". 5. F0 raises one EV-03 for each YA that changed. 6. Each YA changed gets its own entry in the change history, labelled "Applied from YA {y}" ([SRS-F0-14](URS_SRS_F0_User_Profile.md#srs-f0-14)). 7. "Cancel" in the dialog keeps the original edit for the edited YA only. | F-033, [SD-F0-05](URS_SRS_F0_User_Profile.md#sd-f0-05) | [URS-F0-06](URS_SRS_F0_User_Profile.md#urs-f0-06) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | [TC-F0-09](URS_SRS_F0_User_Profile.md#tc-f0-09), [TC-F0-10](URS_SRS_F0_User_Profile.md#tc-f0-10) |

### B1.3 Lock, tax-year history, comparison, change history

| ID | Specification | Basis | URS | Flow | Test |
| --- | --- | --- | --- | --- | --- |
| <a id="srs-f0-10"></a>SRS-F0-10 | **Lock of a filed YA.** 1. A profile is locked when UserTaxYear.status is filed for its YA (DA-12). F0 stores only draft or active ([SD-F0-12](URS_SRS_F0_User_Profile.md#sd-f0-12)). 2. F0 reads the status whenever a profile screen opens and when it hears EV-06 (ya, status), then redraws read only or editable within 200 ms. 3. While locked, the interface refuses every change from anyone, an admin included, with "YA {y} is filed. Reopen it in F1." Reads still work, and IF-11 to IF-13 return the facts as they are. 4. After a reopen, edits are allowed again and make new versions. The final snapshot still points to the profile version it used (DA-18), so the history can show it. 5. A copy to a later YA is allowed from a filed YA. 6. A change made offline for a YA that was filed on another device is refused when it syncs. The device shows "YA {y} was filed. Your change was not saved." and keeps the unsent values in the outbox as "Needs attention". | FR-3.7, NFR-9, DA-12, DA-18, [SD-F0-12](URS_SRS_F0_User_Profile.md#sd-f0-12) | [URS-F0-09](URS_SRS_F0_User_Profile.md#urs-f0-09) | [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) | [TC-F0-11](URS_SRS_F0_User_Profile.md#tc-f0-11), [TC-F0-12](URS_SRS_F0_User_Profile.md#tc-f0-12), [TC-F0-21](URS_SRS_F0_User_Profile.md#tc-f0-21) |
| <a id="srs-f0-11"></a>SRS-F0-11 | **Tax-year history list.** 1. One row per stored YA (every YA that has a rule set), newest first. 2. Columns: YA; rule status (Announced, Gazetted, Confirmed); Stage; Result; Saved calculations; Profile (state and completeness). 3. **Stage** ([SD-F0-11](URS_SRS_F0_User_Profile.md#sd-f0-11)): **Filed** when UserTaxYear.status is filed. Otherwise **Calculated** when IF-16 says income exists for the YA. Otherwise **In progress** when the YA has a profile row. Otherwise **Not started**. 4. **Result:** for Filed, the tax payable and total relief of the final snapshot, labelled "Final". For Calculated, the live estimate's tax payable and total relief, labelled "Estimate", with "based on announced rules" and "months entered so far" when the labels from F1 say so. For the other stages, a dash. 5. **Saved calculations:** the number of snapshots and the date of the latest, or "None". 6. A tap on a row opens the tax-year detail ([SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12)). 7. The list reads device data and works offline. While IF-16 has not answered, Result and Saved calculations show "Updating" and the other columns still show. 8. The list is a view of data F1 owns. F0 never calculates a figure. | owner prompt P-12, [SD-F0-11](URS_SRS_F0_User_Profile.md#sd-f0-11), DA-12 | [URS-F0-07](URS_SRS_F0_User_Profile.md#urs-f0-07) | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) | [TC-F0-14](URS_SRS_F0_User_Profile.md#tc-f0-14), [TC-F0-16](URS_SRS_F0_User_Profile.md#tc-f0-16) |
| <a id="srs-f0-12"></a>SRS-F0-12 | **Tax-year detail.** 1. Header: YA, stage, rule status. 2. **Profile used:** the facts and dependants with the age at the YA's end. For a filed YA this is the profile version named on the final snapshot (profile_id and profile_version_no from IF-16) and the dependants named on that snapshot (the dependant rows of IF-16, DA-29), so a dependant changed or removed after filing still shows as it was, headed "Profile as filed (version n, {date})". If the current profile now differs after a reopen, the line "Changed since filing: n facts" is added. For any other YA it is the current profile with an Edit link ([SRS-F0-05](URS_SRS_F0_User_Profile.md#srs-f0-05)). 3. **Saved calculations:** a table, newest first: date, trigger (Saved by you, Filed, Month-end), tax payable, total relief, chargeable income, Estimate or Final, and the profile version used. 4. **Actions:** "Open calculator", "Open spending", "Open dashboard" for this YA (IF-17), "Compare profile with another YA" ([SRS-F0-13](URS_SRS_F0_User_Profile.md#srs-f0-13)), and a link to F1 for "Mark as filed" or "Reopen" ([SRS-F1-21](URS_SRS_F1_Tax_Calculator.md#srs-f1-21)). F0 does not change the filed status. 5. A YA that is Not started shows "Nothing here yet" with "Create the profile for this YA" ([SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04)) and "Add income" (F1). | owner prompt P-12, DA-18, DA-29, FR-3.7 | [URS-F0-08](URS_SRS_F0_User_Profile.md#urs-f0-08), [URS-F0-09](URS_SRS_F0_User_Profile.md#urs-f0-09) | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) | [TC-F0-13](URS_SRS_F0_User_Profile.md#tc-f0-13), [TC-F0-15](URS_SRS_F0_User_Profile.md#tc-f0-15), [TC-F0-16](URS_SRS_F0_User_Profile.md#tc-f0-16), [TC-F0-28](URS_SRS_F0_User_Profile.md#tc-f0-28) |
| <a id="srs-f0-13"></a>SRS-F0-13 | **Compare two YAs.** The user picks YA A and YA B (default: this YA and the one before it). Facts: one row per question of B3.1 that is visible in at least one YA, with the value in A, the value in B, and the mark "Changed" (text and colour) when they differ; a fact not answered shows "Not answered". Dependants are matched by person_key: present in both (changed fields marked; ages shown as "16 to 17" for information, not counted as a change), only in A ("Not in YA B"), only in B ("Added in YA B"). A summary line counts changed facts, dependants added and dependants removed. A filed YA is shown as filed. Read only. | usage | [URS-F0-11](URS_SRS_F0_User_Profile.md#urs-f0-11) | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) | [TC-F0-17](URS_SRS_F0_User_Profile.md#tc-f0-17) |
| <a id="srs-f0-14"></a>SRS-F0-14 | **Change history of a profile.** The selected YA's profile and dependant versions, newest first. Each entry shows: date and time; who ("You", "Support: {name}" or "System"); the field label with the old and the new value (for a dependant, the nickname and field; "Added" or "Removed" for a dependant itself); and a source label: "You", "Support", "Copied from YA {s}" or "Applied from YA {y}". Entries come from comparing each version with the one before it. A fact cleared by [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02) shows "Cleared (question no longer shown)". Entries still in the outbox are marked "Not synced". The list is read only and nothing in it can be edited or deleted. | NFR-9, PRD section 5 | [URS-F0-10](URS_SRS_F0_User_Profile.md#urs-f0-10) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | [TC-F0-18](URS_SRS_F0_User_Profile.md#tc-f0-18) |

### B1.4 Interfaces, admin, offline, layout

| ID | Specification | Basis | URS | Flow | Test |
| --- | --- | --- | --- | --- | --- |
| <a id="srs-f0-15"></a>SRS-F0-15 | **Serving profile facts (IF-11, IF-12, IF-13) and EV-03.** 1. A feature asks for the profile of one YA. F0 returns: ya, profile_id, row_id, version_no, state, locked, completeness, complete (true or false), the facts (marital_status, spouse_has_income, spouse_is_disabled, pays_alimony, is_disabled, residency_status, has_first_home, first_home_spa_date, first_home_price, dependants_confirmed; null means a question that is open or not shown) and the dependants [dependant_id, row_id, person_key, display_name, type, date_of_birth, is_disabled, is_unmarried, education_level, age_at_period_end]. The receiver can compute the age at any other date from date_of_birth. F1 stores the row_id of every returned dependant on each saved calculation ([SRS-F1-19](URS_SRS_F1_Tax_Calculator.md#srs-f1-19), DA-29). 2. If the YA has no profile row, F0 first creates one ([SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04)), so the answer is never missing. If the user has no profile at all, F0 returns an empty profile with completeness 0, complete false and every fact null. F0 gives the same answer for a YA that has no rule set, and creates no row ([SD-F0-19](URS_SRS_F0_User_Profile.md#sd-f0-19)). 3. Removed dependants are not returned, except to F3 as beneficiaries of old expenses ([SRS-F3-02](URS_SRS_F3_Spending_Records.md#srs-f3-02)). 4. F0 raises EV-03 (ya, profile id, version) after every profile or dependant save, every copy and every apply to a later YA. A receiver recalculates only the YA in the event. 5. No feature writes profile data. 6. A receiver that gets complete = false shows the gate of [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03) and does not calculate with the facts. | FR-2.3, DA-16, DA-20, [SD-F0-19](URS_SRS_F0_User_Profile.md#sd-f0-19) | [URS-F0-05](URS_SRS_F0_User_Profile.md#urs-f0-05) | [FD-F0-02](URS_SRS_F0_User_Profile.md#fd-f0-02) | [TC-F0-07](URS_SRS_F0_User_Profile.md#tc-f0-07), [TC-F0-24](URS_SRS_F0_User_Profile.md#tc-f0-24), [TC-F0-32](URS_SRS_F0_User_Profile.md#tc-f0-32) |
| <a id="srs-f0-16"></a>SRS-F0-16 | **Admin support.** 1. An admin opens a user from the user list that F5 provides (IF-21, [SRS-F5-17](URS_SRS_F5_Account_Security.md#srs-f5-17)). The list of that user's YAs shows YA, rule status, profile state, completeness and a "Filed" lock flag. It shows no stage, no result and no saved calculations ([OI-F0-04](URS_SRS_F0_User_Profile.md#oi-f0-04)). 2. Support mode shows the banner "You are editing {name}'s profile for YA {y}". 3. The admin may change the account's name and language, profile facts and dependants of any YA that is not filed. The admin cannot mark a YA filed or reopen it, and cannot change the email or the password ([SD-F5-10](URS_SRS_F5_Account_Security.md#sd-f5-10)). 4. Saves follow [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), with updated_by = the admin id. The "later YAs" dialog is not offered to an admin: a support change applies to the edited YA only ([SD-F0-08](URS_SRS_F0_User_Profile.md#sd-f0-08)). 5. The owner sees, at the next open, the notice "Support changed {fields} in YA {y} on {date}" until dismissed, and the change history shows "Support: {name}". 6. Any request by an admin for IF-16, IF-06, IF-08 or IF-09 data is refused. | PRD section 8, NFR-6, PRD risk 6, [SD-F0-08](URS_SRS_F0_User_Profile.md#sd-f0-08) | [URS-F0-12](URS_SRS_F0_User_Profile.md#urs-f0-12) | [FD-F0-07](URS_SRS_F0_User_Profile.md#fd-f0-07) | [TC-F0-19](URS_SRS_F0_User_Profile.md#tc-f0-19) |
| <a id="srs-f0-17"></a>SRS-F0-17 | **Offline, sync and ids.** 1. All reads and writes use device data. 2. Saves go to the outbox and are sent in order for each profile; the server is idempotent by row_id: a retried save carries the same row_id and is stored once. 3. **Ids ([SD-F0-15](URS_SRS_F0_User_Profile.md#sd-f0-15)).** Every TaxpayerProfile row and every Dependant row has a row_id, a UUID v7 made on the device, and it is the primary key (DA-02, ADR-004). The profile_id is a UUID v5 of the text "profile:{user_id}:{year}" in the fixed namespace 7c1e4b52-3d0a-4a8e-9f6b-2a5d8e1c9b30 (approved by the owner on 08/12/2026, never changed) and is the same on every version, so two devices that create the same YA's profile create the same profile_id and the server merges their rows as versions ([SD-F0-09](URS_SRS_F0_User_Profile.md#sd-f0-09)). The dependant_id of a dependant copy is a UUID v5 of "{profile_id}:{person_key}"; the dependant_id of a dependant added by the user is a UUID v7 (DA-02). profile_id and dependant_id are ordinary columns, not primary keys. The server refuses a profile row whose profile_id is not the UUID v5 of its user_id and year, and any row whose row_id is not a valid UUID v7 ([SD-F0-17](URS_SRS_F0_User_Profile.md#sd-f0-17)). 4. When the same field is changed on two devices, the change with the later client edit time wins and both versions stay in the change history. When two rows with the same profile_id and version_no arrive from different devices, the server stores the second at the next free version_no, never renumbers a stored row, and marks as current the row with the later client edit time ([SD-F0-17](URS_SRS_F0_User_Profile.md#sd-f0-17)). 5. A write for a YA that was filed elsewhere is refused on sync ([SRS-F0-10](URS_SRS_F0_User_Profile.md#srs-f0-10)). 6. While the outbox holds profile writes, the screen shows the chip "Not synced". | NFR-2, DA-02, DA-28, [SD-F0-09](URS_SRS_F0_User_Profile.md#sd-f0-09), [SD-F0-15](URS_SRS_F0_User_Profile.md#sd-f0-15), [SD-F0-17](URS_SRS_F0_User_Profile.md#sd-f0-17) | [URS-F0-13](URS_SRS_F0_User_Profile.md#urs-f0-13) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | [TC-F0-20](URS_SRS_F0_User_Profile.md#tc-f0-20), [TC-F0-21](URS_SRS_F0_User_Profile.md#tc-f0-21), [TC-F0-29](URS_SRS_F0_User_Profile.md#tc-f0-29), [TC-F0-30](URS_SRS_F0_User_Profile.md#tc-f0-30) |
| <a id="srs-f0-18"></a>SRS-F0-18 | **Layout, language, accessibility, performance.** Single column at 360 px; targets at least 44 px; WCAG 2.1 AA: every status (Draft, Active, Filed, Incomplete, Complete, Changed) has text and not colour alone; the completeness bar has ARIA values; errors sit beside the field. Guided creation shows one question per screen. Labels in English and Bahasa Malaysia; dates DD/MM/YYYY; money "RM 1,449.00". Targets (NFR-5): the profile screen draws from device data in under 1 s; a save under 100 ms; the history list under 500 ms for up to 10 YAs. | NFR-5, NFR-11, NFR-12 | [URS-F0-04](URS_SRS_F0_User_Profile.md#urs-f0-04) | [FD-F0-01](URS_SRS_F0_User_Profile.md#fd-f0-01) | [TC-F0-23](URS_SRS_F0_User_Profile.md#tc-f0-23) |
| <a id="srs-f0-19"></a>SRS-F0-19 | **Account fields, identity, export and erase (links to F5).** 1. **Identity (IF-18).** F0 reads the signed-in user id, role and language from F5. Every F0 read or write is for that user's own data or, for a role of admin, under the support rules of [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16). A request with no valid session is refused. 2. **Account fields.** F0 owns User.name and User.language. The email, password, role and status belong to F5 ([SD-F5-13](URS_SRS_F5_Account_Security.md#sd-f5-13)). F0 shows the email read only with the link "Change email in Settings". A name or language edit is a versioned save ([SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08)); a language change redraws the screen within 200 ms. 3. **Export part (IF-19).** When F5 asks, F0 returns every row it owns for the user: every TaxpayerProfile version of every YA, every Dependant version (with person_key), the HouseholdLink rows and the account fields. Soft-deleted rows and old versions are included with their version fields. The part never holds another user's data. 4. **Erase (IF-20).** When F5 asks, F0 hard deletes every TaxpayerProfile, Dependant and HouseholdLink row of the user, clears the link on any other user's HouseholdLink row that names this user (the other user's row stays), and answers with the number of rows deleted per entity. The device cache of the profile data is removed at the next sign-in. If the request names a YA (ya, [SRS-F5-21](URS_SRS_F5_Account_Security.md#srs-f5-21)), F0 deletes only the TaxpayerProfile versions and the Dependant rows of that YA, keeps the HouseholdLink rows and answers with the counts. 5. **Events.** On EV-07 with status disabled or deletion_pending, and on EV-08, F0 stops sending its outbox and shows the notice defined in [SRS-F5-09](URS_SRS_F5_Account_Security.md#srs-f5-09). 6. **User list (IF-21).** Support mode ([SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16)) opens from the list F5 provides. F0 never lists users itself. | PRD sections 7 and 8, NFR-6, NFR-7, [SD-F5-13](URS_SRS_F5_Account_Security.md#sd-f5-13), DA-21, DA-30 | [URS-F0-14](URS_SRS_F0_User_Profile.md#urs-f0-14), [URS-F5-08](URS_SRS_F5_Account_Security.md#urs-f5-08), [URS-F5-09](URS_SRS_F5_Account_Security.md#urs-f5-09) | [FD-F0-02](URS_SRS_F0_User_Profile.md#fd-f0-02), [FD-F5-09](URS_SRS_F5_Account_Security.md#fd-f5-09) | [TC-F0-25](URS_SRS_F0_User_Profile.md#tc-f0-25), [TC-F0-31](URS_SRS_F0_User_Profile.md#tc-f0-31) |

## B2. Data specification

### B2.1 Fields F0 writes and reads

| Entity | F0 access | Fields | Notes |
| --- | --- | --- | --- |
| User | write (name, language); read (rest) | Written by F0: name, language (en or ms), audit fields. Read from F5 (IF-18): id, email, role (user, admin or system), status | F5 owns the email, password, role and status ([SD-F5-13](URS_SRS_F5_Account_Security.md#sd-f5-13)); F0 never writes them |
| TaxpayerProfile | write | row_id (UUID v7, primary key, DA-28), profile_id (UUID v5, the same on every version, DA-28, [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17)), user_id, year (DA-16), copied_from_year (DA-16), state (draft or active, DA-16), residency_status (resident or non_resident; non_resident is refused in R1, [SD-F0-04](URS_SRS_F0_User_Profile.md#sd-f0-04), [SD-F0-18](URS_SRS_F0_User_Profile.md#sd-f0-18)), marital_status (single, married, divorced, widowed), spouse_has_income, spouse_is_disabled (DA-13), pays_alimony (DA-13), is_disabled, joint_assessment (R2 hook, [SD-F0-07](URS_SRS_F0_User_Profile.md#sd-f0-07)), has_first_home (DA-20), first_home_spa_date, first_home_price_sen (DA-19), dependants_confirmed (DA-20), spouse_foreign_income_above_limit, is_pensionable_public_servant, first_home_earns_income (DA-26), version_no, is_current, deleted_at, deleted_by, created_at, created_by, updated_at, updated_by | One current row per user and year. Every fact may be null (DA-20). (profile_id, version_no) is unique |
| Dependant | write | row_id (UUID v7, primary key, DA-28), dependant_id (the same on every version of one dependant, DA-28), profile_id (the profile_id of its profile), person_key (DA-17), display_name (DA-17), type (child or parent), date_of_birth, is_disabled, is_unmarried, education_level ([SD-F0-10](URS_SRS_F0_User_Profile.md#sd-f0-10)), relief_shared, own_income_above_relief (DA-26), version and audit fields as above | Soft delete only. (dependant_id, version_no) is unique. F3 stores dependant_id as beneficiary_dependant_id (DA-15) |
| HouseholdLink | structure only | row_id (UUID v7, primary key, DA-30), user_id, linked_user_id, relationship, joint_assessment, link_status, version and audit fields as above | R1 holds the table and test data; no screen (R2). One current row for each (user_id, linked_user_id), a unique index where is_current is true ([SD-F0-20](URS_SRS_F0_User_Profile.md#sd-f0-20)) |
| UserTaxYear (DA-12) | read | user_id, year, status, filed_on | Owned by F1; F0 derives the lock from it |
| TaxEstimate | read through IF-16 | id, trigger, computed_at, figures, profile_id, profile_version_no (DA-18) | Owned by F1; insert only |
| TaxEstimateDependant (DA-29) | read through IF-16 | id (UUID v7), estimate_id, dependant_row_id | Owned by F1; insert only; one row for each dependant row that a saved calculation used |

### B2.2 Data additions

<a id="da-list"></a>
**DA-01 to DA-30: data additions the specification needs (identical in all six documents).** Each stays "proposed" until the owner approves it; then the PRD is updated. Since PRD revision 53 (23/11/2026) every one of them is approved and in the PRD data model, except DA-03, which is removed. On 13/11/2026 the owner approved DA-16 and DA-19. On 14/11/2026 he approved DA-20 with a change: every question is mandatory. On 23/11/2026 he approved DA-01 to DA-15 (PRD items 1 and 2); DA-03 is removed and DA-10 loses include_projection, because he chose no projection ([SD-F1-02](URS_SRS_F1_Tax_Calculator.md#sd-f1-02)). Later on 23/11/2026 he approved DA-17, DA-18 and DA-21 to DA-24; the account tables are built by phase (basic account in R1, the rest with the launch account and R3). On 25/11/2026 he approved DA-28 and DA-29 (ids of the profile rows and the dependants of a saved calculation) and on 26/11/2026 DA-30 (the key of HouseholdLink); all three are in the PRD data model since revision 54.

| ID | Entity and field | Why it is needed | Used by | Status |
| --- | --- | --- | --- | --- |
| DA-01 | Expense.do_not_claim (boolean, default false) | BR-2: the user can mark an expense "do not claim" | F3, F1, F4 | Approved 23/11/2026 |
| DA-02 | Every offline-created entity takes a client-generated UUID v7 as its primary key | Offline sync without duplicates (risk register); gives a stable, time-ordered tie-break for claim order | F3, F1 | Approved 23/11/2026 |
| DA-03 | (Removed) IncomeRecord.is_projected | Was for planned or overridden future months; not needed, because months not entered are never projected ([SD-F1-02](URS_SRS_F1_Tax_Calculator.md#sd-f1-02)) | none | Removed 23/11/2026 |
| DA-04 | ReliefRule.eligibility_rule (structured JSON test) next to the human-readable eligibility text | FR-2.3 filters by profile, so the test must be machine-readable | F2, F1, F3 | Approved 23/11/2026 |
| DA-05 | ReliefRule.cap_basis (fixed, per_dependant, tiered, percent_of_aggregate), ReliefRule.cap_percent_bp (for percent_of_aggregate; 10% = 1000) and new entity RuleTier (rule_id, tier_name, condition, cap) | Caps per child, caps that depend on a fact (first-home price band, education level) and the donation cap of 10% of aggregate income | F2, F1 | Approved 23/11/2026 |
| DA-06 | ReliefRule.claim_frequency (annual, once_every_n_ya, once_in_period), frequency_n, period_from_year, period_to_year, max_claim_years | BR-5 and the "up to 3 consecutive YAs" and "once within YA 2026 to YA 2027" conditions | F2, F3 | Approved 23/11/2026 |
| DA-07 | ReliefCategory.kind (relief, deduction) and ReliefCategory.amount_source (automatic, profile, income, spending) | Tells the system which feature supplies the amount | F2, F1, F3 | Approved 23/11/2026 |
| DA-08 | publish_state (draft, published) and change_set_id on TaxBand, ReliefRule, SubLimit, RuleTier, RebateRule, TaxYear | Publish gate (NFR-10): a change set is validated and tested as one unit | F2 | Approved 23/11/2026 |
| DA-09 | IncomeRecord.departure_levy_paid (money) | The departure-levy rebate has no input field in the PRD | F1 | Approved 23/11/2026 |
| DA-10 | TaxEstimate.is_estimate, trigger (user, filed, system) | Reproduce and label snapshots | F1, F4 | Approved 23/11/2026 (include_projection removed) |
| DA-11 | Receipt.file_name, Receipt.file_size, Receipt.upload_state (pending, uploaded, failed) | Admin works by file name and type only (PRD roles table); a receipt waiting to upload must still count as attached | F3 | Approved 23/11/2026 |
| DA-12 | New entity UserTaxYear (user_id, year, status open or filed, filed_on) | TaxYear is shared by all users, so "filed" cannot live there; FR-3.7 needs it per user | F1, F3, F4, F0 | Approved 23/11/2026 |
| DA-13 | TaxpayerProfile.spouse_is_disabled, TaxpayerProfile.pays_alimony | Disabled-spouse and alimony reliefs cannot be decided without them | F1, F2 | Approved 23/11/2026 |
| DA-14 | ReliefRule.needs_confirmation (boolean), notes (text), retired_on (date) | Mark unresolved values (decision 4); retire a rule instead of deleting it | F2 | Approved 23/11/2026 |
| DA-15 | ExpenseAllocation.beneficiary_dependant_id (nullable) | Parents' medical care and childcare depend on who the expense is for | F3, F2 | Approved 23/11/2026 |
| DA-16 | TaxpayerProfile.year (integer), copied_from_year (nullable integer), state (draft, active). One current row per user per YA. Dependants follow through Dependant.profile_id | The PRD holds one profile per user, but marital status, children and disability change between years and each YA must keep the facts it was calculated with (F-033) | F0, F1, F2, F3, F4 | Approved 13/11/2026 |
| DA-17 | Dependant.person_key (UUID shared by every yearly copy of the same person), Dependant.display_name (text; a nickname is enough) | History can follow one child across years, and an expense can name its beneficiary | F0, F3 | Approved 23/11/2026 |
| DA-18 | TaxEstimate.profile_id, TaxEstimate.profile_version_no | A saved calculation must show exactly which profile version it used | F1, F0 | Approved 23/11/2026 |
| DA-19 | TaxpayerProfile.first_home_price (money, nullable) | R06 has two tiers by home price (up to 500,000 and up to 750,000) and no field holds the price (F-036) | F0, F2 | Approved 13/11/2026 |
| DA-20 | TaxpayerProfile.has_first_home and dependants_confirmed (boolean). Every fact on TaxpayerProfile, and Dependant.is_disabled, is_unmarried and education_level, is null only while its question is open or not shown; every visible question is mandatory ([SD-F0-14](URS_SRS_F0_User_Profile.md#sd-f0-14)) | A profile is either Incomplete or Complete, and F1 to F4 stay behind the gate until it is Complete, so an unanswered fact is never read as "No" | F0, F1, F2, F3, F4 | Approved 14/11/2026 (changed from the proposal) |
| DA-21 | User.status (active, disabled, deletion_pending), User.email_verified_at, User.deletion_requested_at, User.deletion_due_on, User.last_sign_in_at | Email verification before first use, admin disable, the deletion grace period (NFR-6, NFR-7) | F5, F0 | Approved 23/11/2026 (deletion dates built with the launch account) |
| DA-22 | New entity Credential (user_id, password_hash, hash_algorithm, password_changed_at, failed_attempts, locked_until, totp_secret_encrypted, totp_enabled, recovery_codes_hash) and new entity Session (id, user_id, device_label, remembered, created_at, last_seen_at, expires_at, revoked_at, revoked_reason) | Password, two-factor login, the list of signed-in devices and session timeout (NFR-6) | F5 | Approved 23/11/2026 (R1: password and session fields; lock, two-factor and remembered with the launch account; device_label with R3) |
| DA-23 | New entity ConsentRecord (id, user_id, purpose, text_version, language, accepted_at, withdrawn_at) and new entity Invitation (id, code_hash, created_by, created_at, expires_at, used_by, used_at) | PDPA consent recorded at sign-up (NFR-7); invitation-only sign-up in R1 ([SD-F5-01](URS_SRS_F5_Account_Security.md#sd-f5-01)) | F5 | Approved 23/11/2026 (built in R1) |
| DA-24 | New entity DataRequest (id, user_id, type export, delete or delete_ya, ya, status, requested_at, ready_at, due_on, expires_at, file_ref) and new entity SecurityEvent (id, user_id, type, at, device_label, actor_id, reason, ip_address kept 30 days) | Export and deletion on request (NFR-7); the user's list of security events; the trail of admin actions on accounts | F5 | Approved 23/11/2026 (built with the launch account and R3) |
| DA-25 | SubLimit.eligibility_rule (structured test, as DA-04) and SubLimit.claim_frequency, frequency_n, period_from_year, period_to_year (as DA-06) | Some rules apply to one item of a category: once-only items in R12, the child's age by type of centre in R23, breastfeeding inside R07 from YA 2027 ([OI-F2-04](URS_SRS_F2_Relief_Categories.md#oi-f2-04)) | F2, F3 | Approved 23/11/2026 |
| DA-26 | TaxpayerProfile.spouse_foreign_income_above_limit, is_pensionable_public_servant, first_home_earns_income (booleans); Dependant.relief_shared, own_income_above_relief (booleans); TaxYear.efiling_deadline (date) | LHDN eligibility conditions for R03, R14, R06 and R20 to R22, and the e-Filing deadline next to the filing deadline (RES-003) | F0, F2 | Approved 23/11/2026 |
| DA-27 | New entity RuleTestRun (id, change_set_id, rows_hash, engine_version, passed, failed_tests, run_at, run_by) | The server has no tax engine, so it stores the result of the publish-gate tests that ran in the admin's browser and accepts Publish only for a passing run of the same draft ([SRS-F2-11](URS_SRS_F2_Relief_Categories.md#srs-f2-11), [SD-F2-10](URS_SRS_F2_Relief_Categories.md#sd-f2-10)) | F2 | Proposed (the gate design is approved, [SD-F2-10](URS_SRS_F2_Relief_Categories.md#sd-f2-10); the field list waits) |
| DA-28 | TaxpayerProfile.row_id and Dependant.row_id (UUID v7 made on the device; the primary key of every version row); TaxpayerProfile.profile_id (UUID v5 of the user and the YA, the same on every version) takes the place of TaxpayerProfile.id; Dependant.dependant_id (the same on every version of one dependant) takes the place of Dependant.id. ExpenseAllocation.beneficiary_dependant_id (DA-15) holds Dependant.dependant_id | A profile and a dependant keep one row for each version, so one id cannot be the primary key; the primary key stays a UUID v7 as DA-02 and ADR-004 say, and the UUID v5 lets two offline devices agree on one profile for a YA (F-086) | F0, F1, F3 | Approved 25/11/2026 (in the PRD since revision 54) |
| DA-29 | New entity TaxEstimateDependant (id, estimate_id, dependant_row_id, created_at, created_by), insert only: one row for each dependant row that a saved calculation used | DA-18 names the profile version of a saved calculation, but a dependant changes under its own version number; the exact dependant rows make the profile of a filed YA reproducible (F-087) | F1, F0 | Approved 25/11/2026 (in the PRD since revision 54) |
| DA-30 | HouseholdLink.row_id (UUID v7, primary key); HouseholdLink also carries version_no, is_current, deleted_at and deleted_by as the other versioned entities do; one current row for each (user_id, linked_user_id) | The table had no key (F-086); the PRD marks HouseholdLink as versioned | F0 | Approved 26/11/2026 (in the PRD since revision 54) |


### B2.3 Category codes

<a id="seed-catalogue"></a>
**Category codes (identical in all six documents; used by tests and by the category picker).** Caps are in RM. "Src" is the DA-07 amount source: A automatic, P profile, I income, S spending. Basis is the DA-05 cap basis. YA 2025 and YA 2026 values are Gazetted (Finance Act 2025) or Confirmed by LHDN (Public Ruling 5/2026); YA 2027 values are Announced (Budget 2027; Finance Bill 2026, first reading 16/11/2026). Checked on 23/11/2026 (RES-002). Item-level rules use sub-limit rows (DA-25, [OI-F2-04](URS_SRS_F2_Relief_Categories.md#oi-f2-04)).

| Code | Category | Group | Src | YA 2025 | YA 2026 | YA 2027 | Basis and sub-limits | Frequency |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| R01 | Individual and dependent relatives | Personal and family | A | 9,000 | 9,000 | 12,000 | fixed | annual |
| R02 | Disabled individual | Personal and family | P | 7,000 | 7,000 | 7,000 | fixed | annual |
| R03 | Spouse or alimony | Personal and family | P | 4,000 | 4,000 | 4,000 | fixed; not applicable when a non-disabled spouse has income from outside Malaysia above 4,000 (Q11, DA-26) | annual |
| R04 | Disabled spouse | Personal and family | P | 6,000 | 6,000 | 6,000 | fixed | annual |
| R05 | Education fees (self); from YA 2027 Education and Skills Training Fees | Education | S | 7,000 | 7,000 | 7,000 | fixed; sub-limit SKILLS 2,000 (YA 2025, YA 2026); from YA 2027 sub-limits TVET 3,000 (self or spouse) and COURSES_CLASSES 2,000 (non-employment courses for self or spouse and children's STEM, arts, language or religion classes) | annual |
| R06 | First-home loan interest | Housing | S | 7,000 or 5,000 | 7,000 or 5,000 | 7,000 or 5,000 | tiered by home price (profile fact first_home_price, DA-19): up to 500,000 gives 7,000; 500,001 to 750,000 gives 5,000; one unit only; not applicable when the home earns income (Q13, DA-26) | up to 3 consecutive YAs |
| R07 | Medical (self, spouse, child); from YA 2027 Health and Well-being | Medical and health | S | 10,000 | 10,000 | 10,000 | fixed; sub-limits VACC 1,000 (any NPRA-registered vaccine from YA 2026), DENTAL 1,000, CHECKUP 1,000, CHILD_LD (6,000 in YA 2025, 10,000 after), POSTNATAL 3,000 (YA 2027 only), BREASTFEEDING 1,000 (YA 2027 only, child 2 and below, once every 2 YAs, self or spouse) | annual |
| R08 | Parents or grandparents (medical and care) | Medical and health | S | 8,000 | 8,000 | 8,000 | fixed; sub-limit CHECKUP_VACC 1,000; YA 2027 covers all types of care | annual |
| R09 | Supporting equipment for disabled person | Medical and health | S | 6,000 | 6,000 | 6,000 | fixed | annual |
| R10 | Lifestyle | Lifestyle | S | 2,500 | 2,500 | 2,500 | fixed; YA 2027 moves skills courses to R05 and adds AI subscriptions and pet adoption, vaccination and neutering | annual |
| R11 | Sports (additional lifestyle) | Lifestyle | S | 1,000 | 1,000 | 1,000 | fixed; sub-limit SHOES 300 (YA 2027, inside the cap) | annual |
| R12 | EV charging, food waste composter or grinder, home CCTV | Green and safety | S | 2,500 | 2,500 | 2,500 | fixed; sub-limit rows (DA-25): EV_CHARGING (YA 2025 to YA 2027), COMPOSTER (once in YA 2025 to YA 2027), GRINDER and CCTV (from YA 2026, each once in YA 2026 or YA 2027) | per sub-limit (DA-25) |
| R13 | Domestic tourism | Lifestyle | S | none | 1,000 | 1,000 | fixed; YA 2026 and YA 2027 only (YA 2027 extension announced in Budget 2027) | annual |
| R14 | Employee EPF | Insurance and savings | I | 7,000 shared | 7,000 shared | 7,000 shared | member of group GRP-INS-EPF (group cap 7,000); category cap 4,000 for mandatory contributions (LHDN YA 2023 to YA 2025); not applicable to a pensionable public servant (Q12, DA-26), who keeps the R15 3,000 | annual |
| R15 | Life insurance and takaful | Insurance and savings | S | 7,000 shared | 7,000 shared | 7,000 shared | member of group GRP-INS-EPF (group cap 7,000); category cap 3,000 for life insurance, family takaful and additional voluntary EPF (LHDN YA 2023 to YA 2025; Finance Act 2025 for YA 2026); from YA 2026 a policy on the life of the individual's child counts | annual |
| R16 | PRS and deferred annuity | Insurance and savings | S | 3,000 | 3,000 | 3,000 | fixed | annual |
| R17 | Education and medical insurance | Insurance and savings | S | 4,000 (LHDN) | 4,000 (LHDN) | 4,000 (unchanged) | fixed; LHDN gives 4,000 from YA 2025 (3,000 for YA 2018 to YA 2024), confirmed for YA 2026 in Public Ruling 5/2026 | annual |
| R18 | SOCSO and EIS | Insurance and savings | I and S | 350 | 350 | 500 | fixed; YA 2027 sub-limits MANDATORY 350 (now also mandatory Lindung Kendiri), VOLUNTARY 150 (Lindung 24 Jam and the other Lindung Kendiri sectors) | annual |
| R19 | SSPN net savings | Insurance and savings | S | 8,000 | 8,000 | 8,000 | fixed; deposits minus withdrawals ([OI-F3-03](URS_SRS_F3_Spending_Records.md#oi-f3-03)) | annual |
| R20 | Child under 18 | Personal and family | P | 2,000 per child | 2,000 per child | 2,000 per child | per_dependant; a child with relief_shared counts 0.5 and a child with own_income_above_relief counts 0 (DA-26) | annual |
| R21 | Child 18 and above, full-time education | Personal and family | P | 2,000 or 8,000 per child | 2,000 or 8,000 per child | 2,000 or 8,000 per child | per_dependant and tiered by education level (8,000 for diploma and above in Malaysia, degree and above overseas); a child with relief_shared counts 0.5 and a child with own_income_above_relief counts 0 (DA-26) | annual |
| R22 | Disabled child | Personal and family | P | 8,000 per child | 8,000 per child | 8,000 per child | per_dependant; tier HIGHER_EDU adds 8,000 for a child 18 and above in higher education; a child with relief_shared counts 0.5 and a child with own_income_above_relief counts 0 (DA-26) | annual |
| R23 | Childcare or kindergarten fees | Childcare | S | 3,000 (child up to 6) | 3,000 (child up to 6, or 12 at a care centre) | 3,000 (child up to 6, or 12 at a care centre) | fixed; sub-limit rows (DA-25): TASKA_TADIKA (child 6 and below) and CARE_CENTRE (from YA 2026, child 12 and below, centre registered under the Care Centres Act 1993) | annual |
| R24 | Breastfeeding equipment | Childcare | S | 1,000 | 1,000 | none (moved into R07) | fixed; beneficiary child 2 and below; working mothers only; from YA 2027 the R07 sub-limit BREASTFEEDING | once every 2 YAs |
| D01 | Approved donations | Deductions | S | 10% of aggregate income | 10% of aggregate income | 10% of aggregate income | percent_of_aggregate, 10% of aggregate income before donations ([OI-F3-02](URS_SRS_F3_Spending_Records.md#oi-f3-02)) | annual |
| D02 | Professional body subscriptions | Deductions | S | no cap | no cap | no cap | actual cost | annual |

LHDN values for R14, R15 and R17 were read on 2026-11-12 from the hasil.gov.my tax reliefs page and its "Maximise your tax relief" leaflet (up to YA 2025). Every row was checked on 2026-11-23 against the Finance Act 2025, LHDN Public Ruling 5/2026 and the Budget 2027 tax measures (RES-002). Rebates are not categories. They are RebateRule rows: PERSONAL RM400 (chargeable income RM35,000 or below), SPOUSE RM400 (same threshold, when R03 applies), ZAKAT (ringgit for ringgit), DEPARTURE_LEVY (ringgit for ringgit).


## B3. Specification details

**B3.1 The questions** (the facts that F0 asks for; "Affects" tells the user, and the tests, which reliefs depend on the answer)

| Q | Question | Answers | Stored in | Shown when | Required | Affects |
| --- | --- | --- | --- | --- | --- | --- |
| Q1 | Are you a Malaysian tax resident for YA {y}? | Yes; No (not accepted in R1) | residency_status | always | Yes | R01 and every rate |
| Q2 | What is your marital status? | single, married, divorced, widowed | marital_status | always | Yes | R03, R04, spouse rebate |
| Q3 | Does your spouse have income? | Yes, No | spouse_has_income | married | Yes, when shown | R03, spouse rebate |
| Q4 | Is your spouse disabled? | Yes, No | spouse_is_disabled | married | Yes, when shown | R04 |
| Q5 | Do you pay alimony to a former spouse? | Yes, No | pays_alimony | divorced | Yes, when shown | R03 |
| Q6 | Are you disabled? | Yes, No | is_disabled | always | Yes | R02, R09 |
| Q7 | Who are your dependants? | a list of dependants, or "I have none" | Dependant rows, dependants_confirmed | always | Yes | R20, R21, R22, R07, R08, R23, R24 |
| Q8 | Do you have a first-home loan? | Yes, No | has_first_home | always | Yes | R06 |
| Q9 | When was the sale and purchase agreement (SPA) signed? | a date | first_home_spa_date | has_first_home is Yes | Yes, when shown | R06 |
| Q10 | What is the home price? | an amount in RM | first_home_price_sen | has_first_home is Yes | Yes, when shown | R06 tier |
| Q11 | Does your spouse have income from outside Malaysia of more than RM 4,000? | Yes, No | spouse_foreign_income_above_limit (DA-26) | married and spouse_is_disabled is No | Yes, when shown | R03 (no spouse relief when Yes; LHDN Form BE notes, G14) |
| Q12 | Are you a public servant under the pension scheme? | Yes, No | is_pensionable_public_servant (DA-26) | always | Yes | R14 (no EPF part when Yes; LHDN Form BE notes, G17) |
| Q13 | Is the home rented out or earning income? | Yes, No | first_home_earns_income (DA-26) | has_first_home is Yes | Yes, when shown | R06 (no relief when Yes; one unit only; LHDN Form BE notes, G22) |

Every visible question is mandatory ([SD-F0-14](URS_SRS_F0_User_Profile.md#sd-f0-14)). Q2 is a choice of status, not a yes or no question. A single person who has answered nothing has 6 visible questions (Q1, Q2, Q6, Q7, Q8, Q12). Married adds Q3 and Q4 (8 visible), and Q11 once Q4 is No (9 visible). Divorced adds Q5 (7 visible). "Yes" at Q8 adds Q9, Q10 and Q13. Q11 to Q13 were added on 23/11/2026 from LHDN's conditions (RES-003, DA-26).

**B3.2 Ages and one profile per YA** (test family: Aisyah, married, spouse has no income; three children, all unmarried; dependants list confirmed in YA 2026)

| Child | Date of birth | Age at 31/12/2026 | Age at 31/12/2027 | Age at 31/12/2028 | R20 (under 18) in YA 2026 | in YA 2027 | in YA 2028 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Aina | 15/03/2010 | 16 | 17 | 18 | Yes | Yes | No |
| Hakim | 31/12/2008 | 18 | 19 | 20 | No | No | No |
| Zara | 01/01/2009 | 17 | 18 | 19 | Yes | No | No |

R20 gives RM 2,000 per qualifying child, so the effective cap is RM 4,000.00 in YA 2026 (Aina and Zara), RM 2,000.00 in YA 2027 (Aina) and RM 0.00 in YA 2028 (no rule set exists for YA 2028 yet; shown for the age rule only). Hakim turns 18 on 31/12/2026 and is therefore 18 on the reference date; Zara turns 18 on 01/01/2027 and is 17 on 31/12/2026.

**B3.3 Tax-year history for the same user as F1's worked example** (single, resident; YA 2025 filed; YA 2026 the worked example; YA 2027 a copied profile with no income). Today is 13/11/2026. Figures are what F1 returns for these test data; F0 only displays them.

| YA | Rule status | Stage | Result | Saved calculations | Profile |
| --- | --- | --- | --- | --- | --- |
| 2027 | Announced | In progress | dash | None | Draft, copied from YA 2026; Incomplete, 5 of 6 answered until the dependants list is confirmed |
| 2026 | Announced | Calculated | Estimate: tax payable RM 1,449.00, total relief RM 22,850.00 | 2, latest 10/11/2026 | Active, Complete |
| 2025 | Confirmed | Filed (20/04/2026) | Final: tax payable RM 1,209.00, total relief RM 20,850.00 | 1, filed 20/04/2026 | Active, locked |

YA 2025 working: income RM 66,000.00 minus reliefs RM 20,850.00 gives chargeable income RM 45,150.00; tax RM 150.00 + RM 450.00 + RM 609.00 = RM 1,209.00 (no rebate above RM 35,000). YA 2026 is the F1 worked example ([TC-F1-05](URS_SRS_F1_Tax_Calculator.md#tc-f1-05)).

**B3.4 Copy forward and apply to later YAs** (Aisyah)

| Step | What happens | Result |
| --- | --- | --- |
| 1 | The user opens YA 2027 in F4 for the first time | Profile row for YA 2027: copied_from_year 2026, state draft, dependants_confirmed false, three dependants with new row_id and dependant_id values and the same person_key, created_by SYSTEM |
| 2 | F2 evaluates R20 for YA 2027 | F2 shows the gate "Complete your profile for YA 2027" and evaluates nothing, because dependants_confirmed is false |
| 3 | The user taps "These are all my dependants" | R20 applicable; effective cap RM 2,000.00 (Aina, 17) |
| 4 | In YA 2026 the user changes marital status from married to divorced | Spouse facts cleared in YA 2026; dialog offers YA 2027 (Draft), ticked |
| 5 | The user applies | YA 2027 marital status divorced (its value equalled the old value "married"); its spouse facts cleared; one EV-03 for 2026 and one for 2027 |

**B3.5 Sequence of an edit, apply to a later YA, recalculation and filing**

<a id="sq-f0-01"></a>
**[SQ-F0-01](URS_SRS_F0_User_Profile.md#sq-f0-01). Edit a fact, apply it to a later YA, recalculate, then mark the YA filed** (works from [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05), [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) and [FD-F0-02](URS_SRS_F0_User_Profile.md#fd-f0-02))

```mermaid
sequenceDiagram
  autonumber
  actor U as Taxpayer
  participant F0 as F0 Profile
  participant F1 as F1 Calculator
  participant F2 as F2 Rules
  participant F3 as F3 Spending
  participant F4 as F4 Dashboard
  U->>F0: Edit is_disabled in YA 2026, Save
  F0->>F0: Insert a new version on the device
  F0-->>U: Dialog: also apply to YA 2027?
  U->>F0: Tick YA 2027, Apply
  F0->>F0: Insert a new version for YA 2027
  F0-->>F1: EV-03 for YA 2026 and YA 2027
  F0-->>F2: EV-03
  F0-->>F3: EV-03
  F0-->>F4: EV-03
  F1->>F0: IF-12 read profile facts, YA 2026
  F0-->>F1: Facts, version n, locked false
  F1->>F2: IF-01 evaluated rules
  F2-->>F1: Applicable reliefs and caps
  F1-->>F4: EV-05 EstimateComputed
  U->>F1: Mark YA 2026 as filed
  F1-->>F0: EV-06 YearStatusChanged, 2026, filed
  F0-->>U: Profile of YA 2026 is now read only
```

## B4. Screen behaviour

| Block | Content | States |
| --- | --- | --- |
| Guided creation | One question per screen, Back, Next, help text with affected reliefs; no Skip | Residency "No": message and stay; leaving keeps answers |
| Gate screen (shown by F1, F2, F3 and F4) | Title "Complete your profile for YA {y}", the open questions, button "Answer the next question" | Shown while the YA's profile is Incomplete; gone when the last question is saved |
| Profile screen | YA selector, completeness card, notices, About you, Dependants, First home, footer links | Draft notice; Support notice; Filed banner and read only |
| Dependant form | Nickname, type, date of birth, disability, unmarried, education level; age at YA end | Errors beside the field; warnings below; 20 limit message |
| Apply to later years dialog | One tick box per later YA, labelled Draft, Active or Filed (greyed) | Result list with "Kept" lines |
| Tax-year history | Rows per [SRS-F0-11](URS_SRS_F0_User_Profile.md#srs-f0-11) | Updating; Not started rows still listed |
| Tax-year detail | Header, profile used, saved calculations, actions | Not started: "Nothing here yet" |
| Compare | Two YA pickers, fact rows, dependant rows, summary line | Same profile: "No differences" |
| Change history | Entries per [SRS-F0-14](URS_SRS_F0_User_Profile.md#srs-f0-14) | Not synced mark; empty: "No changes yet" |
| Admin support mode | Banner, profile editor, list without figures | Filed: view only |

## B5. Non-functional requirements that bind F0

| PRD ID | How it applies to F0 |
| --- | --- |
| NFR-2 | Works from device data offline; [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) |
| NFR-5 | [SRS-F0-18](URS_SRS_F0_User_Profile.md#srs-f0-18) |
| NFR-6 | Role-based access: an admin changes profile fields only; [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16); identity comes from F5, [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19) |
| NFR-7 | Data minimisation (nickname, no identity numbers); the profile's part of export and erase is [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19); consent and deletion rules are in F5 |
| NFR-9 | Versioned rows and change history; [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), [SRS-F0-14](URS_SRS_F0_User_Profile.md#srs-f0-14) |
| NFR-11 | Labels, RM, DD/MM/YYYY, English and Bahasa Malaysia; [SRS-F0-18](URS_SRS_F0_User_Profile.md#srs-f0-18) |
| NFR-12 | [SRS-F0-18](URS_SRS_F0_User_Profile.md#srs-f0-18) |

## B6. Traceability matrix

| URS | SRS | Flow | PRD | Tests |
| --- | --- | --- | --- | --- |
| <a id="urs-f0-01"></a>URS-F0-01 | [SRS-F0-01](URS_SRS_F0_User_Profile.md#srs-f0-01), [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02), [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03) | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) | FR-0.1, PRD sections 5 and 7, FR-2.3 | [TC-F0-01](URS_SRS_F0_User_Profile.md#tc-f0-01), [TC-F0-02](URS_SRS_F0_User_Profile.md#tc-f0-02), [TC-F0-03](URS_SRS_F0_User_Profile.md#tc-f0-03), [TC-F0-04](URS_SRS_F0_User_Profile.md#tc-f0-04) |
| <a id="urs-f0-02"></a>URS-F0-02 | [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02), [SRS-F0-06](URS_SRS_F0_User_Profile.md#srs-f0-06) | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) | FR-0.2, FR-2.3, BR-11 | [TC-F0-01](URS_SRS_F0_User_Profile.md#tc-f0-01), [TC-F0-04](URS_SRS_F0_User_Profile.md#tc-f0-04), [TC-F0-22](URS_SRS_F0_User_Profile.md#tc-f0-22), [TC-F0-27](URS_SRS_F0_User_Profile.md#tc-f0-27), [TC-F0-33](URS_SRS_F0_User_Profile.md#tc-f0-33) |
| <a id="urs-f0-03"></a>URS-F0-03 | [SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | FR-0.3, PRD section 5 | [TC-F0-05](URS_SRS_F0_User_Profile.md#tc-f0-05), [TC-F0-06](URS_SRS_F0_User_Profile.md#tc-f0-06) |
| <a id="urs-f0-04"></a>URS-F0-04 | [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03), [SRS-F0-05](URS_SRS_F0_User_Profile.md#srs-f0-05), [SRS-F0-18](URS_SRS_F0_User_Profile.md#srs-f0-18) | [FD-F0-01](URS_SRS_F0_User_Profile.md#fd-f0-01) | FR-0.4, FR-2.3 | [TC-F0-03](URS_SRS_F0_User_Profile.md#tc-f0-03), [TC-F0-12](URS_SRS_F0_User_Profile.md#tc-f0-12), [TC-F0-23](URS_SRS_F0_User_Profile.md#tc-f0-23) |
| <a id="urs-f0-05"></a>URS-F0-05 | [SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04), [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) | [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) | FR-0.1, F-033, BR-11 | [TC-F0-07](URS_SRS_F0_User_Profile.md#tc-f0-07), [TC-F0-08](URS_SRS_F0_User_Profile.md#tc-f0-08), [TC-F0-24](URS_SRS_F0_User_Profile.md#tc-f0-24), [TC-F0-32](URS_SRS_F0_User_Profile.md#tc-f0-32) |
| <a id="urs-f0-06"></a>URS-F0-06 | [SRS-F0-09](URS_SRS_F0_User_Profile.md#srs-f0-09) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | FR-0.5, usage | [TC-F0-09](URS_SRS_F0_User_Profile.md#tc-f0-09), [TC-F0-10](URS_SRS_F0_User_Profile.md#tc-f0-10) |
| <a id="urs-f0-07"></a>URS-F0-07 | [SRS-F0-11](URS_SRS_F0_User_Profile.md#srs-f0-11), [SRS-F1-23](URS_SRS_F1_Tax_Calculator.md#srs-f1-23) | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) | FR-0.6, owner prompt P-12 | [TC-F0-14](URS_SRS_F0_User_Profile.md#tc-f0-14), [TC-F0-16](URS_SRS_F0_User_Profile.md#tc-f0-16), [TC-F1-21](URS_SRS_F1_Tax_Calculator.md#tc-f1-21) |
| <a id="urs-f0-08"></a>URS-F0-08 | [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12) | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) | FR-0.6, owner prompt P-12 | [TC-F0-13](URS_SRS_F0_User_Profile.md#tc-f0-13), [TC-F0-15](URS_SRS_F0_User_Profile.md#tc-f0-15), [TC-F0-16](URS_SRS_F0_User_Profile.md#tc-f0-16), [TC-F0-28](URS_SRS_F0_User_Profile.md#tc-f0-28) |
| <a id="urs-f0-09"></a>URS-F0-09 | [SRS-F0-05](URS_SRS_F0_User_Profile.md#srs-f0-05), [SRS-F0-10](URS_SRS_F0_User_Profile.md#srs-f0-10), [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12), [SRS-F1-19](URS_SRS_F1_Tax_Calculator.md#srs-f1-19) | [FD-F0-04](URS_SRS_F0_User_Profile.md#fd-f0-04) | FR-0.5, FR-3.7, NFR-9 | [TC-F0-11](URS_SRS_F0_User_Profile.md#tc-f0-11), [TC-F0-12](URS_SRS_F0_User_Profile.md#tc-f0-12), [TC-F0-13](URS_SRS_F0_User_Profile.md#tc-f0-13), [TC-F0-21](URS_SRS_F0_User_Profile.md#tc-f0-21), [TC-F0-28](URS_SRS_F0_User_Profile.md#tc-f0-28) |
| <a id="urs-f0-10"></a>URS-F0-10 | [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), [SRS-F0-14](URS_SRS_F0_User_Profile.md#srs-f0-14) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | FR-0.7, NFR-9 | [TC-F0-18](URS_SRS_F0_User_Profile.md#tc-f0-18), [TC-F0-24](URS_SRS_F0_User_Profile.md#tc-f0-24) |
| <a id="urs-f0-11"></a>URS-F0-11 | [SRS-F0-13](URS_SRS_F0_User_Profile.md#srs-f0-13) | [FD-F0-06](URS_SRS_F0_User_Profile.md#fd-f0-06) | FR-0.4, usage | [TC-F0-17](URS_SRS_F0_User_Profile.md#tc-f0-17) |
| <a id="urs-f0-12"></a>URS-F0-12 | [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16) | [FD-F0-07](URS_SRS_F0_User_Profile.md#fd-f0-07) | FR-0.7, PRD section 8 | [TC-F0-19](URS_SRS_F0_User_Profile.md#tc-f0-19) |
| <a id="urs-f0-13"></a>URS-F0-13 | [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) | [FD-F0-05](URS_SRS_F0_User_Profile.md#fd-f0-05) | FR-0.8, NFR-2 | [TC-F0-18](URS_SRS_F0_User_Profile.md#tc-f0-18), [TC-F0-20](URS_SRS_F0_User_Profile.md#tc-f0-20), [TC-F0-21](URS_SRS_F0_User_Profile.md#tc-f0-21), [TC-F0-29](URS_SRS_F0_User_Profile.md#tc-f0-29), [TC-F0-30](URS_SRS_F0_User_Profile.md#tc-f0-30) |
| <a id="urs-f0-14"></a>URS-F0-14 | [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19) | [FD-F0-02](URS_SRS_F0_User_Profile.md#fd-f0-02) | FR-0.8, PRD sections 7 and 8, NFR-7 | [TC-F0-25](URS_SRS_F0_User_Profile.md#tc-f0-25), [TC-F0-31](URS_SRS_F0_User_Profile.md#tc-f0-31) |
| <a id="urs-f0-15"></a>URS-F0-15 | [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02), [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03) | [FD-F0-03](URS_SRS_F0_User_Profile.md#fd-f0-03) | FR-0.2, FR-2.3, BR-11 | [TC-F0-26](URS_SRS_F0_User_Profile.md#tc-f0-26) |

## B7. Test cases

Unless stated, the data is the test family in B3.2 (Aisyah) or the F1 worked example ([TC-F1-05](URS_SRS_F1_Tax_Calculator.md#tc-f1-05)).

| ID | Inputs | Expected | Checks |
| --- | --- | --- | --- |
| <a id="tc-f0-01"></a>TC-F0-01 | New user, name and language empty, first sign-in on 13/11/2026; at step 2 answer "No", then "Yes" | Guided creation starts at step 1 for YA 2026. "No" shows "R1 supports resident individuals only. Non-resident tax is not included." and the question stays not answered. "Yes" moves to step 3 | [SRS-F0-01](URS_SRS_F0_User_Profile.md#srs-f0-01), [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02) |
| <a id="tc-f0-02"></a>TC-F0-02 | Same user answers step 2 Yes and step 3 single, then leaves the app and returns | Answers kept. Status Incomplete, "2 of 6 answered, 33%", and no step has a Skip button. F1 shows the gate; "Answer the next question" opens question Q6 | [SRS-F0-01](URS_SRS_F0_User_Profile.md#srs-f0-01), [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03) |
| <a id="tc-f0-03"></a>TC-F0-03 | Married, spouse_has_income not answered; then answered No; then Q4 No, Q11 No, Q12 No, Q6, Q7 (I have no dependants) and Q8 No answered | First: Incomplete, spouse_has_income open. Then still Incomplete, "3 of 8 answered, 37%", while Q4, Q6, Q7, Q8 and Q12 are open (the gate shows in F1). Finally Complete, "9 of 9 answered, 100%" | [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03), [SRS-F0-05](URS_SRS_F0_User_Profile.md#srs-f0-05) |
| <a id="tc-f0-04"></a>TC-F0-04 | Married, spouse_has_income No, spouse_is_disabled Yes; change marital status to divorced | Spouse facts become null in the same version; message lists the two cleared answers; Q5 appears; change history shows "Cleared (question no longer shown)" twice | [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02) |
| <a id="tc-f0-05"></a>TC-F0-05 | Add a dependant with date of birth 01/01/1900; then a future date; then an empty nickname; then a 21st dependant | Each is an error and nothing is saved; the 21st shows the 20 limit message | [SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07) |
| <a id="tc-f0-06"></a>TC-F0-06 | The three children of B3.2; test ages for YA 2026, YA 2027 and YA 2028 and the R20 test | Ages and R20 results exactly as in B3.2; R20 effective cap RM 4,000.00 in YA 2026 and RM 2,000.00 in YA 2027 | [SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07) |
| <a id="tc-f0-07"></a>TC-F0-07 | Aisyah has an active YA 2026 profile; open YA 2027 in F4 for the first time | One new row: year 2027, copied_from_year 2026, state draft, dependants_confirmed false, three dependants with new row_id and dependant_id values and the same person_key, created_by SYSTEM; notice "Profile for YA 2027 was copied from YA 2026 on 13/11/2026. Check it."; F2 shows the gate "Complete your profile for YA 2027". After "These are all my dependants": R20 applicable, cap RM 2,000.00 | [SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04), [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) |
| <a id="tc-f0-08"></a>TC-F0-08 | Open YA 2027 a second time; then change a fact in YA 2026 and decline the dialog | No second row is created; YA 2027 is unchanged | [SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04) |
| <a id="tc-f0-09"></a>TC-F0-09 | YA 2026 marital status single to married; YA 2027 profile has marital status single (draft); YA 2025 is open | Dialog lists YA 2027 only, ticked (YA 2025 is earlier, so it is not listed). After Apply: YA 2027 marital status married; EV-03 raised for 2026 and 2027; each has a change-history entry, YA 2027's labelled "Applied from YA 2026" | [SRS-F0-09](URS_SRS_F0_User_Profile.md#srs-f0-09) |
| <a id="tc-f0-10"></a>TC-F0-10 | As [TC-F0-09](URS_SRS_F0_User_Profile.md#tc-f0-09), but YA 2027 marital status was set to widowed by hand | After Apply: YA 2027 stays widowed; result line "Kept: marital status in YA 2027 (you set a different answer)"; EV-03 only for 2026 | [SRS-F0-09](URS_SRS_F0_User_Profile.md#srs-f0-09) |
| <a id="tc-f0-11"></a>TC-F0-11 | YA 2025 is filed. Open its profile; try to change a fact; try the same through the interface and as an admin; then reopen the YA in F1 and change a fact | Read only with the banner "YA 2025 is filed. Reopen it in F1 to change this profile."; both attempts refused with the same message; after the reopen the change saves as version n + 1; the final snapshot still shows the earlier version; "Changed since filing: 1 fact" | [SRS-F0-10](URS_SRS_F0_User_Profile.md#srs-f0-10), [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12) |
| <a id="tc-f0-12"></a>TC-F0-12 | YA 2026 is open; in F1 mark it filed | EV-06 arrives; within 200 ms the profile screen of YA 2026 is read only and shows the Filed badge; after Reopen it is editable again | [SRS-F0-05](URS_SRS_F0_User_Profile.md#srs-f0-05), [SRS-F0-10](URS_SRS_F0_User_Profile.md#srs-f0-10) |
| <a id="tc-f0-13"></a>TC-F0-13 | Profile of the F1 worked example is at version 4; save an estimate; change a fact (version 5); save another | First TaxEstimate has profile_version_no 4, second 5; the tax-year detail lists both with "Profile version 4" and "Profile version 5" | [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12), [SRS-F1-19](URS_SRS_F1_Tax_Calculator.md#srs-f1-19) |
| <a id="tc-f0-14"></a>TC-F0-14 | Stored YAs as in B3.3 | List exactly as in B3.3: 2027 In progress; 2026 Calculated with Estimate 1,449.00 and 22,850.00 and 2 saved calculations, latest 10/11/2026; 2025 Filed on 20/04/2026 with Final 1,209.00 and 20,850.00 | [SRS-F0-11](URS_SRS_F0_User_Profile.md#srs-f0-11) |
| <a id="tc-f0-15"></a>TC-F0-15 | Open the detail of YA 2025 (filed) | "Profile as filed (version n, 20/04/2026)"; saved calculations: one row, trigger Filed, tax payable RM 1,209.00, chargeable income RM 45,150.00, Final; actions open F1, F3 and F4 for YA 2025 | [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12) |
| <a id="tc-f0-16"></a>TC-F0-16 | Open the detail of YA 2027 with no profile row and no income | Stage Not started; "Nothing here yet"; "Create the profile for this YA" creates a copy as in [TC-F0-07](URS_SRS_F0_User_Profile.md#tc-f0-07) | [SRS-F0-11](URS_SRS_F0_User_Profile.md#srs-f0-11), [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12) |
| <a id="tc-f0-17"></a>TC-F0-17 | Compare YA 2026 and YA 2027 after [TC-F0-07](URS_SRS_F0_User_Profile.md#tc-f0-07) | No facts changed; dependants matched by person_key; ages shown "16 to 17", "18 to 19", "17 to 18"; summary "0 facts changed, 0 dependants added, 0 removed" | [SRS-F0-13](URS_SRS_F0_User_Profile.md#srs-f0-13) |
| <a id="tc-f0-18"></a>TC-F0-18 | Three edits to YA 2026: one by the user, one by an admin, one made offline and still in the outbox; plus the copy that made YA 2027 | Change history lists each with who, when, field, old and new value; labels You, Support: {name}, Not synced, and for YA 2027 "Copied from YA 2026"; no entry can be edited or deleted | [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), [SRS-F0-14](URS_SRS_F0_User_Profile.md#srs-f0-14) |
| <a id="tc-f0-19"></a>TC-F0-19 | An admin opens Aisyah; tries to open YA 2026's figures; edits is_disabled in YA 2026; edits the filed YA 2025 | List shows YA, rule status, profile state, completeness and a Filed flag, with no stage or figures; the figures request is refused; the edit saves with updated_by = the admin id, with no later-years dialog; the YA 2025 edit is refused; the owner sees "Support changed is_disabled in YA 2026 on 13/11/2026" at the next open | [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16) |
| <a id="tc-f0-20"></a>TC-F0-20 | Two devices, both offline, each create the YA 2027 profile; then the same field is changed on both with different client times | After sync one profile exists (same profile_id, two row_id values merged as versions); the later client edit time wins; both versions appear in the change history | [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) |
| <a id="tc-f0-21"></a>TC-F0-21 | Device B edits YA 2026 offline; device A marks YA 2026 filed; device B syncs | The write is refused; B shows "YA 2026 was filed. Your change was not saved."; the values stay in the outbox as "Needs attention"; the profile is unchanged | [SRS-F0-10](URS_SRS_F0_User_Profile.md#srs-f0-10), [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) |
| <a id="tc-f0-22"></a>TC-F0-22 | first_home_spa_date 31/12/2024; first_home_price RM 800,000.00; first_home_price RM 0.00 | The first two save with their warnings; the third is an error and is not saved | [SRS-F0-06](URS_SRS_F0_User_Profile.md#srs-f0-06) |
| <a id="tc-f0-23"></a>TC-F0-23 | 360 px screen, language Bahasa Malaysia | Single column; no horizontal scroll; every status has text; completeness bar has ARIA values; labels in Bahasa Malaysia; dates DD/MM/YYYY | [SRS-F0-18](URS_SRS_F0_User_Profile.md#srs-f0-18) |
| <a id="tc-f0-24"></a>TC-F0-24 | F1 worked example (single, no dependants); set is_disabled to Yes in YA 2026 and apply to YA 2027 | One EV-03 for each YA; YA 2026: R02 relief RM 7,000.00 added, total relief RM 29,850.00, chargeable income RM 42,150.00, tax payable RM 1,029.00 (was RM 1,449.00); YA 2027's profile now has is_disabled Yes and its estimate is recalculated (no income is recorded, so it shows no tax figure); no other YA changes | [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) |
| <a id="tc-f0-25"></a>TC-F0-25 | Aisyah (YA 2025 filed, YA 2026 calculated, YA 2027 in progress; profile versions as in [TC-F0-18](URS_SRS_F0_User_Profile.md#tc-f0-18)) asks for an export; later she deletes her account; an admin tries to change her email | The export part holds every profile version of the three YAs and the dependants of each with their person_key, soft-deleted rows included, and no other user's data. When the grace period ends F0 deletes every profile, dependant and household-link row of Aisyah and returns counts equal to the rows exported (current rows and old versions). The admin's email change is refused with "The email can only be changed by the account owner"; the admin's name change is saved | [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19), [SRS-F0-16](URS_SRS_F0_User_Profile.md#srs-f0-16) |
| <a id="tc-f0-26"></a>TC-F0-26 | Aisyah's YA 2027 profile was copied and dependants_confirmed is false; open F1 and F2 for YA 2027, try to add an expense dated 15/03/2027 in F3, open F4 for YA 2027; then open the same screens for YA 2026; then in a new profile open Q2 | YA 2027: each of the four shows "Complete your profile for YA 2027" with the open question "Dependants", no figure, no relief status, and F3 refuses the expense; the profile screen and tax-year history still open. After "These are all my dependants" the gate lifts at once, offline. YA 2026 works normally. Q2 offers four choices (single, married, divorced, widowed) and no Yes or No; a dependant with is_unmarried open shows "Incomplete" and the confirm button is not offered | [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02), [SRS-F0-03](URS_SRS_F0_User_Profile.md#srs-f0-03), [SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07) |
| <a id="tc-f0-27"></a>TC-F0-27 | YA 2026, married: (a) Q4 spouse disabled Yes; (b) Q4 No; (c) Q8 Yes; (d) a child with relief_shared and own_income_above_relief open | (a) Q11 not shown. (b) Q11 shown and required. (c) Q9, Q10 and Q13 shown. (d) The dependant shows "Incomplete" and the list cannot be confirmed. Q12 is shown in every case | [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02), [SRS-F0-07](URS_SRS_F0_User_Profile.md#srs-f0-07) |
| <a id="tc-f0-28"></a>TC-F0-28 | Aisyah's YA 2026 profile is at version 4 with three dependants (Dependant versions 1, 2 and 1). Save an estimate and mark YA 2026 filed. Then change a child's education level (Dependant version 3), remove another dependant, and reopen the YA | The dependant save inserts a Dependant row with a new row_id and the same dependant_id and does not change the profile version (still 4). The final snapshot lists the row_id of the three dependant rows (TaxEstimateDependant). The tax-year detail of YA 2026 shows "Profile as filed (version 4, {date})" with the three dependants as they were, including the removed one and the old education level; the current profile screen shows the new values | [SRS-F0-08](URS_SRS_F0_User_Profile.md#srs-f0-08), [SRS-F0-12](URS_SRS_F0_User_Profile.md#srs-f0-12), [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15), [SRS-F1-19](URS_SRS_F1_Tax_Calculator.md#srs-f1-19) |
| <a id="tc-f0-29"></a>TC-F0-29 | The server receives (a) a profile row whose profile_id is the UUID v5 of its user and year and whose row_id is a UUID v7; (b) a profile row with a UUID v5 of another year; (c) a profile row with a random UUID v4 as profile_id; (d) a Dependant row whose row_id is a UUID v5 | (a) stored; (b) refused; (c) refused; (d) refused. The same row_id sent twice is stored once | [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) |
| <a id="tc-f0-30"></a>TC-F0-30 | Two devices, both offline, each save version 5 of the YA 2026 profile with a different change and different client edit times; both sync | Both rows are stored with the same profile_id; the first to arrive keeps version 5 and the second takes version 6; the row with the later client edit time is current; neither row is renumbered afterwards; both appear in the change history | [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) |
| <a id="tc-f0-31"></a>TC-F0-31 | Two HouseholdLink rows for the same (user_id, linked_user_id), both current; then a new version of one link | The second current row is refused by the database; the new version is stored with version_no + 1 and the old row is_current = false; the export part of F0 ([SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19)) holds the link with its versions | [SRS-F0-19](URS_SRS_F0_User_Profile.md#srs-f0-19) |
| <a id="tc-f0-32"></a>TC-F0-32 | Ask for the profile of YA 2028 (no rule set) through IF-13, and open the YA selector of F0 | No TaxpayerProfile row is created; F0 answers with an empty profile (completeness 0, complete false, every fact null); the selector lists YA 2025, YA 2026 and YA 2027 only | [SRS-F0-04](URS_SRS_F0_User_Profile.md#srs-f0-04), [SRS-F0-15](URS_SRS_F0_User_Profile.md#srs-f0-15) |
| <a id="tc-f0-33"></a>TC-F0-33 | Save residency_status resident; then try non_resident; then a value that is neither (for example "yes") | The first is stored; non_resident is refused in R1 ([SD-F0-04](URS_SRS_F0_User_Profile.md#sd-f0-04)); the third is refused by the validation and by the check constraint of the database | [SRS-F0-02](URS_SRS_F0_User_Profile.md#srs-f0-02) |

## B8. Specification decisions and open items

**Specification decisions (SD). Need the owner's yes or no.**

| ID | Decision | Why |
| --- | --- | --- |
| <a id="sd-f0-01"></a>SD-F0-01 | One profile per YA, copied forward from the nearest earlier YA (finding F-033, option 1). **Approved by the owner on 13/11/2026** | The PRD has one profile per user, so a change made today would silently rewrite the reliefs of an open earlier YA |
| <a id="sd-f0-02"></a>SD-F0-02 | The first profile is made for the current YA. A new YA gets a draft copy with dependants_confirmed reset to false | Keeps old years untouched and makes the user look at the dependants, whose ages change |
| <a id="sd-f0-03"></a>SD-F0-03 | The profile screen shows, for each answer, chips naming the reliefs it affects; completeness is a count of visible questions answered | The PRD gives no screen design for the profile |
| <a id="sd-f0-04"></a>SD-F0-04 | A residency answer of "No" is not accepted in R1 | The PRD puts non-resident tax out of scope for v1 |
| <a id="sd-f0-05"></a>SD-F0-05 | A change is offered to later unfiled YAs, ticked by default, and applies only where the later YA still holds the old or no answer | Saves retyping, and never overwrites an answer the user set on purpose |
| <a id="sd-f0-06"></a>SD-F0-06 | Data minimisation: nickname instead of legal name, no identity numbers, no addresses; marital status values single, married, divorced, widowed | Children's data is sensitive and PDPA purpose limitation applies (NFR-7) |
| <a id="sd-f0-07"></a>SD-F0-07 | joint_assessment is stored but has no control in R1 | PRD: joint assessment calculation and screens are R2 |
| <a id="sd-f0-08"></a>SD-F0-08 | An admin's change applies to the edited YA only, with no later-years dialog | The owner decides about later YAs; support should not spread changes |
| <a id="sd-f0-09"></a>SD-F0-09 | The profile_id is a deterministic UUID v5 per user and year (a column, not the primary key, [SD-F0-15](URS_SRS_F0_User_Profile.md#sd-f0-15)); every row, and every other new record, has a UUID v7 as its primary key (DA-02). The namespace of the UUID v5 ids is 7c1e4b52-3d0a-4a8e-9f6b-2a5d8e1c9b30, approved by the owner on 08/12/2026; it must never change, because every device and the server derive the same profile_id from it | Two offline devices must not create two profiles for one YA |
| <a id="sd-f0-10"></a>SD-F0-10 | education_level values: none, school, pre_university, diploma_or_above_my, degree_or_above_overseas, other. F2's R21 and R22 tier tests use these values | The PRD says "education level" without values; F2 needs exact ones |
| <a id="sd-f0-11"></a>SD-F0-11 | Stage is Filed, Calculated (income exists), In progress (profile exists), Not started. "Calculated" does not need a saved snapshot, because live runs are not stored ([SRS-F1-15](URS_SRS_F1_Tax_Calculator.md#srs-f1-15)) | The owner asked for years that were submitted or calculated; the PRD stores only snapshots |
| <a id="sd-f0-12"></a>SD-F0-12 | The lock is derived from UserTaxYear.status, not stored in the profile | One source of truth; no event ordering problem |
| <a id="sd-f0-13"></a>SD-F0-13 | A removed dependant stays on old expenses as "(removed)" and is not offered for new ones | Keeps the beneficiary link of recorded expenses intact |
| <a id="sd-f0-14"></a>SD-F0-14 | Every visible question is mandatory and the profile is a hard gate: until a YA's profile is Complete, F1 to F4 do not calculate, show reliefs or accept expenses for that YA. Marital status is a choice of four statuses. **Approved by the owner on 14/11/2026** (replaces the tri-state of DA-20) | The reliefs of a YA depend on these facts, so an unanswered fact must not be read as "No" |
| <a id="sd-f0-15"></a>SD-F0-15 | A profile row and a dependant row each have a row_id (UUID v7, made on the device) as the single primary key. profile_id (UUID v5) and dependant_id stay the same on every version and are ordinary columns. Dependant.profile_id is a link by value, with no foreign key, because profile_id is not unique across versions; TaxEstimate can use a composite foreign key on (profile_id, profile_version_no), which is unique. **Approved by the owner on 25/11/2026** (option C of finding F-086) | The primary key stays a UUID v7 as DA-02 and ADR-004 say, so the ADR does not change, and two offline devices still agree on one profile per user and YA |
| <a id="sd-f0-16"></a>SD-F0-16 | The profile and its dependants keep separate version numbers: a dependant save changes only the dependant's version_no. A saved calculation stores the profile version and the row_id of every dependant it used (TaxEstimateDependant, DA-29). **Approved by the owner on 25/11/2026** (option 2 of finding F-087) | The profile of a filed YA can be shown exactly as it was, with no clocks, and a dependant edit does not move the profile version |
| <a id="sd-f0-17"></a>SD-F0-17 | The server refuses a profile row whose profile_id is not the UUID v5 of its user and year, and any row whose row_id is not a UUID v7. When two devices send rows with the same profile_id and version_no, the server stores the second at the next free version_no and marks as current the row with the later client edit time. **Approved by the owner on 26/11/2026** | The server must check the ids it receives, and two offline devices will clash on version numbers. The later client edit time decides the current row, as [SRS-F0-17](URS_SRS_F0_User_Profile.md#srs-f0-17) point 4 already says |
| <a id="sd-f0-18"></a>SD-F0-18 | residency_status holds resident or non_resident (a check constraint). The app refuses non_resident in R1 ([SD-F0-04](URS_SRS_F0_User_Profile.md#sd-f0-04)); the value exists so that a later release needs no migration. **Approved by the owner on 26/11/2026** (option A of F-086) | Q1 is a Yes or No question and a check constraint needs a fixed list; the PRD names the field residency_status |
| <a id="sd-f0-19"></a>SD-F0-19 | F0 creates a profile row only for a YA that has a rule set, and TaxpayerProfile.year has no foreign key to TaxYear (TaxYear is versioned, so year is not unique there). For a YA with no rule set F0 creates nothing and answers with an empty profile. **Approved by the owner on 26/11/2026** (option A of F-086) | F3 already refuses a date in such a year and F1 and F4 show "No rules for YA {year}"; a profile for a year that no feature can use would only add rows |
| <a id="sd-f0-20"></a>SD-F0-20 | HouseholdLink has a row_id (UUID v7) as its primary key, one current row for each (user_id, linked_user_id) (a unique index where is_current is true), and the version and audit fields of the other versioned tables. **Approved by the owner on 26/11/2026** (option A of F-086; the PRD marks HouseholdLink as versioned) | The table had no key and ADR-004 item 3 says primary keys are uuid. R1 still holds the table and test data only |

**Open items (OI).**

| ID | Question | Proposed default until answered | Who |
| --- | --- | --- | --- |
| <a id="oi-f0-01"></a>OI-F0-01 | **Answered 2026-11-13 (version 0.2).** Sign-in, password, two-factor login, consent text, data export and account deletion (PRD sections 7 and 8, NFR-6, NFR-7): should they get their own document? | Yes. They are specified in F5 Account and security ([URS-F5-01](URS_SRS_F5_Account_Security.md#urs-f5-01) to [URS-F5-13](URS_SRS_F5_Account_Security.md#urs-f5-13)). The owner asked for it on 13/11/2026 ("as it a specification we need, later on this will help on development") | Owner |
| <a id="oi-f0-02"></a>OI-F0-02 | Should an admin's views of a user's profile be logged, not only edits? | Log edits only (PRD section 5) | Owner |
| <a id="oi-f0-03"></a>OI-F0-03 | How long is profile change history kept, and what happens to it when an account is deleted? | Kept for the life of the account and deleted with it when the deletion grace period ends ([SRS-F5-15](URS_SRS_F5_Account_Security.md#srs-f5-15)); the PDPA review confirms | Owner |
| <a id="oi-f0-04"></a>OI-F0-04 | **Answered 2026-11-13 (version 0.2).** May an admin see that a YA is filed (not the figures)? | Yes. The admin sees a "Filed" flag only. The admin sees no stage (Calculated, In progress) and no figures. Owner: "admin cannot see the figures of total assessment year submit, but can know the taxpayer already done it" | Owner |

# Documentation Agent — Instructions (user guide, user flows, backend flows, use cases · English + বাংলা)

> **Status: on standby.** Do **not** run this automatically. An agent follows this file only when the user asks
> for documentation, e.g. "docs বানাও", "generate docs for Catalog", "সব মডিউলের ইউজার ডক বানিয়ে দাও".
> Also read `agents/AGENT_INSTRUCTIONS.md` (general rules, reporting, PROGRESS_LOG). This file overrides its
> coding-specific steps (tests/build) because a docs task writes documentation only and **never changes code**.

---

## 1. Your job
Generate end-user and developer documentation **from the real code** of this repository, module by module, in
**English and Bangla**, following the exact format in §5. For each module you produce:
1. **User guide**: what the feature is, who uses it and where to find it.
2. **User flows**: step-by-step guides for each role (admin, vendor, customer, delivery man), with a flowchart.
3. **Use cases**: in the formal format of §5.5.
4. **Backend flow**: request → controller → service → database → events → notifications, with a sequence diagram.

## 2. Sources of truth (in this priority order)
1. **The code** (always wins). Collect facts with:
   - `php artisan route:list --json` → routes, names, middleware (filter by module prefix / controller namespace)
   - Controllers, FormRequests (validation rules = required fields), Policies (who can do what),
     Services/Actions (business rules), Events/Listeners/Notifications (what happens after), Enums (statuses)
   - Vue pages (`resources/js/**/Pages`, `modules/*/resources/js/Pages`) → screen names, buttons, form labels
   - `module.json`, menu registrations (`AdminMenu`, `VendorMenu`, module `menu()`), permissions lists
   - Settings keys actually read in code (`setting('...')`)
2. `docs/DATABASE_STRUCTURE.md` — tables/fields/statuses (cross-check with migrations).
3. `docs/BACKEND_DEVELOPMENT.md` (module catalog §2.3, business rules §5) and `docs/FRONTEND_DEVELOPMENT.md`.
4. Trackers + `docs/PROGRESS_LOG.md` → **which features are built**.

Rules:
- Document **only features whose tasks are `DONE`**. Planned-but-not-built features: one line under
  "Not available yet" (EN) / "এখনো চালু হয়নি" (BN), never step-by-step instructions.
- If code and plan disagree, document the **code**, and add a note to `docs/user-guide/DOCS_PROGRESS.md` → "Discrepancies".
- Never invent buttons, fields, URLs or rules. If you can't confirm something from code, leave it out.
- Do not edit any code or plan file (except the docs listed in §3 and a PROGRESS_LOG entry).

## 3. Output structure (create exactly this)
```
docs/user-guide/
  README.md                      # bilingual index: links to every module doc in en/ and bn/
  DOCS_PROGRESS.md               # tracker (§7) + discrepancies list
  glossary.md                    # EN ↔ BN term list (§6) — extend it, never contradict it
  en/
    getting-started.md           # login URLs, roles overview, panel navigation, language/currency switch
    roles-and-permissions.md     # role → what they can do (from seeded roles + permissions)
    modules/<module-key>.md      # one file per module key, e.g. core-catalog.md, cms.md, inventory.md
    faq.md
  bn/
    (same files and same names as en/)
  images/                        # screenshots if the user provides them (optional)
```
Module keys and the list of modules = `docs/BACKEND_DEVELOPMENT.md` §2.3 (file name: lower-case, `CORE-CATALOG` →
`core-catalog.md`, `MediaManager` → `media-manager.md`). Payment gateway modules can be combined in `payments.md`.

## 4. Process (per run)
1. Orient: read `agents/AGENT_INSTRUCTIONS.md`, this file, `docs/user-guide/DOCS_PROGRESS.md` (if it exists), last 5 PROGRESS_LOG entries.
2. Scope: modules the user named, or "all" = every module whose tasks are `DONE` and whose docs are missing or outdated
   (code changed after `Last generated` — compare with `git log -1 --format=%cs -- <module paths>`).
3. Collect facts for one module at a time (§2). Write a short fact list for yourself first: screens, routes,
   permissions, fields + validation, statuses + transitions, events/notifications, settings.
4. Write `en/modules/<key>.md` using the template in §5 **exactly** (same headings, same order).
5. Write `bn/modules/<key>.md` as a faithful Bangla version: same headings (translated), same tables, same use-case
   IDs, same Mermaid diagrams (translate node labels; keep IDs/route names/code in English).
6. Update `README.md` index, `glossary.md` (new terms), `DOCS_PROGRESS.md` row.
7. Self-check with the checklist in §8. Fix anything that fails.
8. Append a PROGRESS_LOG entry (task id `DOCS-<module-key>`), then report to the user in Bangla.
One module per session for small/free models; capable models may do several but must finish each one completely.

## 5. Module document template (copy the headings exactly)

~~~markdown
# <Module name> — <one-line purpose>
> Module key: `<KEY>` · Type: core | required | feature | payment | optional · Location: `app/...` or `modules/<Name>`
> Last generated: YYYY-MM-DD · Source commit: <short sha>

## 1. Overview
What it does (3–5 sentences, plain language). Who uses it. Where to find it:
| Panel | Menu path | URL |
|---|---|---|
| Admin | Products › All products | /admin/products |

## 2. Roles & permissions
| Role | Can do | Permission names |
|---|---|---|
| Admin | create, edit, delete, approve | `products.create`, … |

## 3. Screens
| Screen | URL | Route name | Purpose |
|---|---|---|---|

## 4. User flows
### 4.1 <Role>: <goal>   (e.g. "Vendor: add a new product")
**Before you start:** prerequisites.
1. Step (exact menu/button labels as they appear in the UI, in **bold**)
2. …
**Result:** what the user sees / what changes.
```mermaid
flowchart TD
  A[Open Products] --> B[Click Add product] --> C{Valid?}
  C -- yes --> D[Saved as Pending review]
  C -- no --> E[Show errors]
```
(Repeat 4.x for every important flow and every role that uses the module.)

## 5. Use cases
### UC-<KEY>-01 <Title>
| Field | Value |
|---|---|
| Actor | Vendor |
| Goal | … |
| Preconditions | logged in, vendor status active, … |
| Trigger | … |
| Main flow | 1. … 2. … 3. … |
| Alternative / exception flows | 2a. validation fails → … · 3a. approval required → … |
| Postconditions | product saved with status `pending_review`; admins notified |
| Business rules | BR-1 sale price < regular price · BR-2 … (from FormRequest / services) |
| Screens | Vendor › Products › Add |
| Routes | `vendor.products.store` (POST /vendor/products) |

## 6. Backend flow (for developers)
### 6.1 <Action>   (e.g. "Store product")
`POST /vendor/products` → middleware `web, panel, auth, panel.access:vendor` →
`Vendor\Catalog\ProductController@store` → `ProductRequest` (validation) → `ProductPolicy@create` →
`ProductService::create()` (DB transaction) → tables `products`, `category_product`, `mediables`, … →
event `ProductSubmitted` → listener `NotifyAdminsOfPendingProduct` (mail + database) → redirect with flash.
```mermaid
sequenceDiagram
  actor V as Vendor
  participant C as ProductController
  participant S as ProductService
  participant DB as MySQL
  V->>C: POST /vendor/products
  C->>S: create(data, vendor)
  S->>DB: insert products, category_product
  S-->>C: Product
  C-->>V: redirect + flash
```

## 7. Data
| Table | Key fields used | Notes |
|---|---|---|
Statuses (enum values with their meaning) and allowed transitions.

## 8. Settings that affect this module
| Setting (group.key) | Default | Effect | Where to change |
|---|---|---|---|

## 9. Notifications
| Event | Who receives | Channels | Template slug |
|---|---|---|---|

## 10. FAQ & troubleshooting
**Q:** … **A:** …

## 11. Not available yet
- Feature X (task B-xx not done)

## 12. Change history
| Date | Change |
|---|---|
~~~

Bangla file: identical structure; headings translated as in §6 (e.g. `## ৪. ইউজার ফ্লো`, `## ৫. ইউজ কেস`,
`## ৬. ব্যাকএন্ড ফ্লো (ডেভেলপারদের জন্য)`). Use-case IDs, route names, permission names, table names, code and URLs stay in English.

## 6. Language rules
**English:** simple, imperative ("Click **Save**"), short sentences, present tense, second person.
**বাংলা:** স্বাভাবিক কথ্য-মান বাংলা (চলিত রীতি), ছোট বাক্য, "আপনি" সম্বোধন। প্রথমবার কোনো টেকনিক্যাল শব্দ এলে
বাংলার পরে বন্ধনীতে ইংরেজি দিন — যেমন "অনুমোদন (Approval)"। UI-তে যে লেবেল দেখা যায় সেটা হুবহু রাখুন (বাংলা
ভাষা চালু থাকলে বাংলা লেবেল, না হলে ইংরেজি লেবেল **bold** করে)। সংখ্যা ইংরেজি অঙ্কে রাখুন (৳ 500 নয়, ৳500 লিখুন)।

Starter glossary (copy into `docs/user-guide/glossary.md`, then extend):
| English | বাংলা |
|---|---|
| Dashboard | ড্যাশবোর্ড |
| Product | পণ্য (প্রোডাক্ট) |
| Variation | ভ্যারিয়েশন (রূপভেদ) |
| Category | ক্যাটাগরি |
| Brand | ব্র্যান্ড |
| Attribute | অ্যাট্রিবিউট (বৈশিষ্ট্য) |
| Order | অর্ডার |
| Sub-order | সাব-অর্ডার (ভেন্ডরভিত্তিক অংশ) |
| Vendor / Seller | ভেন্ডর / বিক্রেতা |
| Customer | কাস্টমার (ক্রেতা) |
| Approval | অনুমোদন |
| Pending review | রিভিউয়ের অপেক্ষায় |
| Stock | স্টক (মজুদ) |
| Shipment | শিপমেন্ট (চালান) |
| Refund | রিফান্ড (টাকা ফেরত) |
| Withdrawal | উইথড্র (টাকা উত্তোলন) |
| Wallet / Balance | ওয়ালেট / ব্যালেন্স |
| Commission | কমিশন |
| Coupon | কুপন |
| Settings | সেটিংস |
| Permission / Role | অনুমতি (Permission) / রোল |
| Use case | ইউজ কেস (ব্যবহারের ক্ষেত্র) |
| User flow | ইউজার ফ্লো (ব্যবহারের ধাপ) |

## 7. `docs/user-guide/DOCS_PROGRESS.md` format
```markdown
| Module key | EN | BN | Last generated | Source commit | Notes |
|---|---|---|---|---|---|
| CORE-CATALOG | DONE | DONE | 2027-01-10 | a1b2c3d | |
| Inventory | TODO | TODO | | | module not built yet |

## Discrepancies (code vs plan)
- 2027-01-10 CORE-CATALOG: plan says X, code does Y → documented Y.
```
Status values: `TODO`, `DONE`, `OUTDATED` (code changed after generation), `SKIPPED` (module not built).

## 8. Self-check before marking a module DONE
- [ ] Every route of the module (`route:list`) appears in §3 Screens or §6 Backend flow.
- [ ] Every permission of the module appears in §2.
- [ ] Every status/enum value used by the module is explained in §7.
- [ ] Each role that has a menu item for this module has at least one user flow.
- [ ] Each create/update/delete/approve action has a use case with exception flows taken from validation rules.
- [ ] Mermaid blocks render (valid syntax: no unescaped parentheses in node labels — wrap labels in `["..."]`).
- [ ] EN and BN files have the same headings, tables, use-case IDs and diagrams.
- [ ] No feature from an unfinished task is described as available.
- [ ] Links in `docs/user-guide/README.md` work (relative paths).

## 9. How the user starts this agent (copy-paste prompts)
```
Read agents/AGENT_INSTRUCTIONS.md and docs/DOCS_INSTRUCTION.md. Generate the user documentation
(English and Bangla) for module CORE-CATALOG following the template exactly. Do not change any code.
```
```
Read agents/AGENT_INSTRUCTIONS.md and docs/DOCS_INSTRUCTION.md. Generate or update the docs for every module
whose tasks are DONE and whose docs are TODO or OUTDATED, one module at a time, and update DOCS_PROGRESS.md.
```
```
docs/DOCS_INSTRUCTION.md ফলো করে Inventory মডিউলের বাংলা ও ইংরেজি ইউজার ডক বানাও। কোড পরিবর্তন করবে না।
```

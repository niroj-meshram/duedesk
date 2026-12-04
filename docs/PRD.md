# DueDesk Helpdesk — MVP Product Requirements

Dec 2, 2026 · @Niroj

Status: v1.0, the source of truth for the MVP.

## 1. Overview

DueDesk is a multi-tenant helpdesk for B2B SaaS teams. It turns customer emails into tickets, routes each ticket to the right agent with automation rules, and tracks every ticket against an SLA clock that counts business hours only. This document is the single source of truth for the MVP. If something is not written here, it is not in scope; ask before building it.

**Product name:** DueDesk (keep the name in config, not hard-coded).

### The problem

- Support teams at small B2B companies answer customers from a shared Gmail inbox. Emails get lost, two people reply to the same customer, and nobody owns anything.
- Enterprise contracts promise response times (for example, "first reply within 4 business hours"). Teams miss these promises because nothing tracks them.
- Zendesk and Intercom solve this but are expensive per seat and heavy to set up.

### Who it is for

Support teams of 3–30 agents at B2B SaaS companies, agencies and dev-tool companies (10–200 employees).

### MVP goals

1. Every inbound email becomes a ticket with exactly one owner. No duplicates, no lost replies.
2. Every ticket has correct SLA deadlines that respect business hours, holidays, time zones and pauses.
3. Admins can automate routing with simple rules, without code.
4. Agents see changes live, without refreshing.
5. The product is deployable, demoable in under 2 minutes, and its code is clean enough to be reviewed by an engineering manager.

### Success criteria

- A reviewer can log in to the public demo, simulate an inbound email, and watch it get created, routed and timed in under 2 minutes.
- SLA calculations pass the full test suite in section 6, including DST and holiday cases.
- No tenant can read or change another tenant's data (proven by automated tests).
- Backend test coverage of domain services (SLA, rules, assignment, email ingestion) is 90% or higher.
- One command (`docker compose up`) starts the full local stack.

## 2. Users and roles

DueDesk has two kinds of people: **staff** who log in to a workspace, and **customers** who only email in. Each company that signs up is a **workspace** (tenant). A user belongs to one workspace in the MVP.

| Role | Who | Can do |
| --- | --- | --- |
| Owner | Person who created the workspace | Everything, including billing placeholder, deleting the workspace and transferring ownership. Exactly one per workspace. |
| Admin | Support manager | Manage users, teams, business hours, holidays, SLA policies, rules, saved replies, email channel. Work tickets. |
| Agent | Support person | View tickets of their teams, reply, add notes, change status, priority, assignee, tags. Use saved replies. |
| Light agent | Engineer or sales colleague | View tickets of their teams and add internal notes only. Cannot reply to customers or change fields. |
| Customer | End user of the workspace's product | Emails in and receives replies. No login in the MVP. |

### Permission matrix

| Action | Owner | Admin | Agent | Light agent |
| --- | --- | --- | --- | --- |
| View tickets (own teams) | Yes | Yes | Yes | Yes |
| View tickets (all teams) | Yes | Yes | No | No |
| Reply to customer | Yes | Yes | Yes | No |
| Add internal note | Yes | Yes | Yes | Yes |
| Change status, priority, tags | Yes | Yes | Yes | No |
| Assign or reassign | Yes | Yes | Yes | No |
| Merge tickets | Yes | Yes | No | No |
| Manage users and teams | Yes | Yes | No | No |
| Manage SLA, hours, holidays, rules | Yes | Yes | No | No |
| View dashboard | Yes | Yes | Own stats only | No |
| Delete workspace | Yes | No | No | No |

Permissions are enforced on the backend with Laravel Policies. Hiding a button in the UI is not enough; every endpoint must check the policy and return 403 when denied.

## 3. Scope

The MVP covers one channel (email), the ticket lifecycle, SLA tracking, a basic rules engine, live updates and a basic dashboard. Everything in the "out of scope" list is deliberately excluded; do not build it, even partially.

### In scope

- Workspace sign-up, login, password reset, user invitations
- Roles: owner, admin, agent, light agent
- Teams and team membership
- Inbound email to ticket (via Postmark inbound webhook), threading, duplicate protection, attachments
- Outbound replies by email, threaded correctly in the customer's mail client
- Ticket statuses, priorities, tags, assignment, internal notes, saved replies, merge
- Round-robin and least-busy assignment within a team
- SLA policies with conditions, per-priority targets, business hours, holidays, time zones, pause on waiting
- Breach warnings and escalation
- Automation rules (limited triggers, conditions and actions; see section 7)
- Real-time inbox and collision detection (Laravel Reverb)
- Notifications: in-app, email, Slack (incoming webhook)
- Basic dashboard: SLA met %, average first reply time, open tickets per agent
- Demo mode: seeded workspace, demo login, "Simulate inbound email" button
- Docker Compose local setup, CI, deployment to one server

### Out of scope (post-MVP)

- Live chat widget, WhatsApp, social or phone channels
- Customer portal or customer logins
- Knowledge base and help articles
- CSAT surveys
- Advanced reports, exports, custom report builder
- Billing and subscription payments for workspaces
- SSO (SAML, Google Workspace login), 2FA
- Users belonging to more than one workspace
- Custom ticket fields
- Public REST API for third parties and API keys
- Mobile apps
- All AI features (suggested replies, auto-triage, summaries, semantic search). The data model should not block them later, but no AI code is written in the MVP.

## 4. Glossary

| Term | Meaning |
| --- | --- |
| Workspace | One customer company of DueDesk (a tenant). All data belongs to exactly one workspace. |
| Ticket | One customer problem. Holds a thread of messages, a status, a priority, an assignee and SLA timers. |
| Message | One item in a ticket thread: a customer email, an agent reply, an internal note or a system event. |
| Requester | The customer who emailed in. Stored as a Contact. |
| Contact | A customer person, identified by email address. Belongs to an optional Company. |
| Company | A customer organisation. Holds the plan (for example Enterprise, Standard) used by SLA policies and rules. |
| SLA | Service Level Agreement: the promised time to first reply and to resolve. |
| SLA policy | A named set of targets per priority, plus the conditions that decide which tickets it applies to. |
| SLA timer | One running clock on one ticket (first reply or resolution) with a due time and a state. |
| Business hours | The working schedule of a workspace (days, open and close times, time zone). SLA timers only count time inside it. |
| Business minute | One minute inside business hours, not on a holiday. All SLA durations are in business minutes. |
| Breach | An SLA timer passing its due time before it was fulfilled. |
| Pause | Stopping an SLA timer while the ticket waits on the customer. |
| Rule | An automation: when a trigger happens and conditions match, run actions. |
| Saved reply | A reusable reply template (also called canned response). |
| Collision | Two agents viewing or replying to the same ticket at the same time. |

## 5. Functional requirements

Each requirement has an ID. Commits, pull requests and tests should reference these IDs (for example `FR-EM-04`).

### 5.1 Workspace and accounts (FR-WS)

- **FR-WS-01** A visitor can sign up with name, email, password and company name. This creates a workspace and makes them its Owner.
- **FR-WS-02** Each workspace gets a unique slug and a unique inbound address: `<slug>@inbound.<app-domain>`.
- **FR-WS-03** Users log in with email and password, and can reset their password by email.
- **FR-WS-04** Owners and admins invite users by email with a role and teams. The invite link expires after 7 days.
- **FR-WS-05** Owners and admins can change a user's role, deactivate a user and reactivate them. Deactivated users cannot log in and receive no new assignments; their open tickets are unassigned.
- **FR-WS-06** Workspace settings: name, time zone (default for business hours), support sender name and reply-to address.

### 5.2 Teams (FR-TM)

- **FR-TM-01** Admins create, rename and archive teams (for example Tier 1, Tier 2, Billing).
- **FR-TM-02** A user can be in several teams. Each team has an assignment mode: manual, round-robin or least-busy.
- **FR-TM-03** Each team can have one team lead, who receives breach escalations.
- **FR-TM-04** The workspace has one default team that receives tickets no rule routed elsewhere.

### 5.3 Inbound email (FR-EM)

- **FR-EM-01** DueDesk receives inbound emails through a Postmark inbound webhook. The endpoint verifies the request (basic auth secret in the URL) and returns 200 within 2 seconds; all processing happens on a queue.
- **FR-EM-02** The raw payload is stored first (`inbound_emails` table) with status `received`, then processed by a job. Failed processing sets status `failed` with the error and can be retried by an admin.
- **FR-EM-03** The workspace is found from the recipient address. Unknown recipients are stored and marked `rejected`.
- **FR-EM-04** **Duplicates:** if an email with the same `Message-ID` already exists for the workspace, it is ignored (status `duplicate`). Enforced by a unique database index, not only by code.
- **FR-EM-05** **Threading:** an email joins an existing ticket when (a) its `In-Reply-To` or `References` header matches a stored message ID, or (b) its subject contains the ticket token `[#1042]` and the sender is a participant of that ticket. Otherwise a new ticket is created.
- **FR-EM-06** The sender becomes a Contact (created if new). The Contact's company is matched by email domain if one exists.
- **FR-EM-07** Attachments up to 10 MB each and 25 MB total are stored on S3-compatible storage. Larger ones are dropped and a system note says so.
- **FR-EM-08** The email body is stored as sanitized HTML and as plain text. Quoted previous replies are stripped from the visible text where possible (keep the full original available behind a "show full email" toggle).
- **FR-EM-09** Auto-replies and bounces (headers `Auto-Submitted`, `X-Autoreply`, or from `mailer-daemon`) do not create tickets and do not reopen tickets.
- **FR-EM-10** A customer reply to a Resolved ticket within 7 days reopens it. A reply to a Closed ticket creates a new ticket that links to the old one.

### 5.4 Outbound email (FR-OUT)

- **FR-OUT-01** Agent replies are sent by email through Postmark on a queue, from the workspace's sender name and reply-to address.
- **FR-OUT-02** Each outbound email sets `Message-ID`, `In-Reply-To` and `References` so it threads in the customer's mail client, and puts `[#<number>]` in the subject.
- **FR-OUT-03** A failed send is retried 3 times with backoff. After that, the message shows "Not delivered" in the thread and the agent is notified.

### 5.5 Tickets (FR-TK)

- **FR-TK-01** Each ticket has a number unique within the workspace, starting at 1001 and never reused.
- **FR-TK-02** Statuses: **Open**, **Pending** (waiting on customer), **Resolved**, **Closed**. Priorities: **Low**, **Normal** (default), **High**, **Urgent**.
- **FR-TK-03** Allowed status changes: Open → Pending, Resolved; Pending → Open, Resolved; Resolved → Open, Closed. Closed is final. Any other change returns a 422 error.
- **FR-TK-04** Pending becomes Open automatically when the customer replies.
- **FR-TK-05** Resolved tickets become Closed automatically after 7 days with no customer reply (scheduled job).
- **FR-TK-06** Agents can reply, add internal notes, change status, priority, team, assignee and tags. One reply action can also set the status ("Send and set to Pending").
- **FR-TK-07** Internal notes are never emailed and never visible to the customer.
- **FR-TK-08** Every change is recorded as a system event in the thread and in the activity log: who, what, old value, new value, when.
- **FR-TK-09** Saved replies: admins create them; agents insert them into the reply box. Placeholders `{{contact.first_name}}`, `{{ticket.number}}` and `{{agent.first_name}}` are filled in.
- **FR-TK-10** Admins can merge ticket B into ticket A. B's messages move to A in time order, B becomes Closed with a note pointing to A, and B's SLA timers stop. Merge runs in one database transaction.
- **FR-TK-11** Agents can create a ticket manually for a contact (for example after a phone call). It sends an email to the contact only if the agent chooses to.

```mermaid
stateDiagram-v2
    [*] --> Open: email arrives / manual ticket
    Open --> Pending: agent asks customer
    Pending --> Open: customer replies
    Open --> Resolved: agent resolves
    Pending --> Resolved: agent resolves
    Resolved --> Open: customer replies within 7 days
    Resolved --> Closed: after 7 days with no reply
    Closed --> [*]
    note right of Pending: SLA timers paused
    note right of Closed: a later customer reply creates a new linked ticket
```

Only the Pending status pauses SLA timers; Closed is final, so a late customer reply opens a new linked ticket.

### 5.6 Assignment (FR-AS)

- **FR-AS-01** When a ticket enters a team with round-robin mode and has no assignee, it goes to the next active team member in order.
- **FR-AS-02** In least-busy mode it goes to the active member with the fewest Open and Pending tickets. Ties go to whoever was assigned least recently.
- **FR-AS-03** Only users marked "available" receive automatic assignments. Users can toggle their own availability.
- **FR-AS-04** Assignment uses a database row lock on the team's assignment state so two concurrent jobs can never assign the same position twice.
- **FR-AS-05** If no member is available, the ticket stays unassigned in the team queue and the team lead is notified.

### 5.7 SLA (FR-SLA)

Full rules are in section 6. In summary:

- **FR-SLA-01** Admins create SLA policies with conditions and targets per priority for first reply and resolution.
- **FR-SLA-02** Every new ticket gets the first matching policy, and its two timers.
- **FR-SLA-03** Timers count business minutes only, skip holidays, pause in Pending, and recalculate when priority or policy changes.
- **FR-SLA-04** Warnings before breach and escalation on breach, through in-app, email and Slack notifications.

### 5.8 Automation rules (FR-RU)

Full rules are in section 7. Admins build rules in the UI with triggers, conditions and actions; every run is logged.

### 5.9 Real-time (FR-RT)

- **FR-RT-01** The inbox list updates live when a ticket in the current view is created, assigned, changes status or priority, or receives a message.
- **FR-RT-02** The ticket page updates live when a new message, note or field change arrives.
- **FR-RT-03** Collision: the ticket page shows who else is viewing it, and shows "\<name> is replying…" while someone types in the reply box (sent at most once every 3 seconds).
- **FR-RT-04** If an agent sends a reply after a newer customer message has arrived, show a warning and ask them to confirm.

### 5.10 Notifications (FR-NT)

- **FR-NT-01** In-app notifications (bell icon with unread count) for: ticket assigned to me, customer replied on my ticket, SLA warning on my ticket, mention in an internal note (`@name`).
- **FR-NT-02** Email notifications for the same events; each user can switch email off per event type.
- **FR-NT-03** Slack: an admin adds a Slack incoming webhook URL. Rules and SLA escalations can post to it.

### 5.11 Dashboard (FR-DB)

- **FR-DB-01** For a chosen date range (today, 7 days, 30 days) and team: tickets created, tickets resolved, first-reply SLA met %, resolution SLA met %, median first reply time in business minutes, open tickets per agent.
- **FR-DB-02** Numbers are calculated from stored data by a nightly rollup plus a live calculation for today, cached for 5 minutes.
- **FR-DB-03** Agents see only their own numbers.

### 5.12 Demo mode (FR-DM)

- **FR-DM-01** A seeder creates a demo workspace with 4 users (one per role), 3 teams, 2 SLA policies, 3 rules, holidays and about 60 tickets in mixed states over the last 14 days.
- **FR-DM-02** The login page shows "Try the demo" buttons that log in as the demo admin or demo agent.
- **FR-DM-03** A "Simulate inbound email" button (demo workspace only) lets the user pick a sample customer and subject, and sends it through the same processing pipeline as a real webhook.
- **FR-DM-04** The demo workspace resets every night at 03:00 UTC. Outbound email in the demo workspace is never actually sent; it is logged instead.

## 6. SLA engine

The SLA engine is the most important part of the product and the part reviewers will read first. It must be correct, isolated in pure domain classes, and covered by the test cases below before any UI is built on it.

### 6.1 Policies

- A workspace has an ordered list of SLA policies. The **first policy whose conditions all match** a ticket applies.
- Conditions (all optional, combined with AND): company plan is one of \[...\], team is one of \[...\], ticket has tag one of \[...\].
- The last policy is the **Default** policy. It has no conditions and cannot be deleted or moved.
- Each policy has, per priority (Low, Normal, High, Urgent), a **first reply target** and a **resolution target** in business minutes. A blank target means no timer for that priority.
- Each policy references one business-hours schedule and has a **warn before** value in minutes (default 15).
- The policy is chosen when the ticket is created, and chosen again when the ticket's priority, team or tags change.

### 6.2 Business hours and holidays

- A schedule has an IANA time zone (for example `Europe/Berlin`, `Asia/Kolkata`) and, per weekday, either closed or one open interval (for example 09:00–18:00). Overnight intervals are not supported in the MVP.
- Holidays are full calendar days in the schedule's time zone. Partial-day holidays are post-MVP.
- The MVP UI edits one schedule per workspace. The schema allows several, so policies can later point to different schedules.
- All timestamps are stored in UTC. Business-time maths happens in the schedule's local time and is converted back to UTC. DST changes must never shift deadlines by an hour.

### 6.3 Timers

Each ticket can have two timers: **first reply** and **resolution**.

| Field | Meaning |
| --- | --- |
| `target_minutes` | Business minutes allowed, from the policy and priority |
| `elapsed_minutes` | Business minutes used up to `last_started_at` |
| `last_started_at` | When the timer last started or resumed (UTC) |
| `due_at` | Calculated deadline (UTC); null while paused |
| `status` | `active`, `paused`, `fulfilled`, `cancelled` |
| `warned_at`, `breached_at`, `fulfilled_at` | When each event happened; each is set once |

Rules:

1. **Start:** both timers start when the ticket is created. If that moment is outside business hours, counting begins at the next business minute.
2. **Due time:** `due_at = addBusinessMinutes(last_started_at, target_minutes − elapsed_minutes)`.
3. **First reply is fulfilled** by the first reply sent to the customer by a staff user. Internal notes, system events and automated emails do not count.
4. **Resolution is fulfilled** when the status changes to Resolved. If the ticket is reopened, the resolution timer becomes active again with its elapsed minutes kept. The first reply timer is not restarted.
5. **Pause:** when the status becomes Pending, every active timer adds `businessMinutesBetween(last_started_at, now)` to `elapsed_minutes`, sets `status = paused` and `due_at = null`.
6. **Resume:** when the status leaves Pending (customer replies or agent changes it), paused timers set `last_started_at = now`, `status = active` and recalculate `due_at`.
7. **Priority or policy change:** update `elapsed_minutes` to now, set `last_started_at = now`, take the new target and recalculate `due_at`. If the new target is already used up, the timer is breached immediately (`breached_at = now`).
8. **Breach** does not stop a timer. A breached first reply timer is still fulfilled by the next reply, so reports can show how late it was.
9. **Merge or Closed:** remaining active or paused timers become `cancelled`.

### 6.4 Warnings and breaches

- A scheduled job runs every minute. It finds active timers where `due_at ≤ now + warn_before` and `warned_at` is null, and where `due_at ≤ now` and `breached_at` is null.
- Each event is recorded with a conditional update (`UPDATE … WHERE warned_at IS NULL`) so a timer is never warned or breached twice, even if two schedulers overlap.
- Warning: notify the assignee (in-app + email). If unassigned, notify the team lead.
- Breach: notify the assignee and team lead, post to Slack if configured, fire the `SlaBreached` event (rules can react to it), and add a system event to the ticket.

### 6.5 Code structure

- `BusinessCalendar` (pure class, no database): built from a schedule and its holidays. Methods `addBusinessMinutes(CarbonImmutable $from, int $minutes): CarbonImmutable`, `businessMinutesBetween(CarbonImmutable $a, CarbonImmutable $b): int`, `isBusinessTime(CarbonImmutable $t): bool`, `nextBusinessMinute(CarbonImmutable $t): CarbonImmutable`.
- `SlaPolicyResolver`: picks the policy for a ticket.
- `SlaTimerService`: start, pause, resume, fulfil, retarget, cancel. Called only from domain event listeners, never from controllers.
- Calculations use second precision internally; targets are whole minutes; displayed times round to the minute.
- `addBusinessMinutes` must jump whole days and intervals, not loop minute by minute (a 5-business-day target must not run 7,200 loop iterations).

### 6.6 Worked examples (must pass as tests)

Schedule for all examples: Mon–Fri 09:00–18:00, `Europe/Berlin`, holiday 25 Dec 2026. Times are local.

| # | Situation | Target | Expected due time |
| --- | --- | --- | --- |
| 1 | Created Tue 1 Dec 10:00 | 30 min | Tue 1 Dec 10:30 |
| 2 | Created Tue 1 Dec 17:45 | 60 min | Wed 2 Dec 09:45 (15 min Tue + 45 min Wed) |
| 3 | Created Fri 4 Dec 20:00 (after hours) | 4 h | Mon 7 Dec 13:00 (counting starts Mon 09:00) |
| 4 | Created Thu 24 Dec 17:00, Fri 25 Dec is a holiday | 2 h | Mon 28 Dec 10:00 (1 h Thu + 1 h Mon) |
| 5 | Created Tue 1 Dec 09:00; Pending at 11:00; customer replies Wed 2 Dec 15:00 | 8 h resolution | Thu 3 Dec 12:00 (120 used, 360 left: 180 Wed + 180 Thu) |
| 6 | Created Fri 23 Oct 17:00 (DST ends Sun 25 Oct) | 2 h | Mon 26 Oct 10:00 local = 09:00 UTC (not 08:00 or 10:00 UTC) |
| 7 | Created Tue 1 Dec 09:00 as Normal (4 h); changed to High (60 min) at 09:20 | 60 min | Tue 1 Dec 10:00 |
| 8 | Created Tue 1 Dec 09:00 as Normal (4 h); changed to Urgent (30 min) at 10:00 | 30 min | Breached immediately at 10:00 |
| 9 | Created Sat 5 Dec 11:00 | 30 min | Mon 7 Dec 09:30 |
| 10 | Schedule `Asia/Kolkata` 09:30–18:30, created Mon 7 Dec 18:20 IST | 30 min | Tue 8 Dec 09:50 IST (10 min Mon + 20 min Tue) |

Also required: property-style tests that `businessMinutesBetween(a, addBusinessMinutes(a, n)) == n` for random `a` and `n`, and tests that the minute scheduler never sends a warning or breach twice.

## 7. Automation rules engine

A rule is "**When** a trigger happens, **if** conditions match, **then** run actions". Rules are stored as JSON, validated on save, run on a queue, and every run is logged. The MVP supports a fixed list of triggers, conditions and actions; no custom code or scripting.

### 7.1 Triggers

| Trigger | Fires when |
| --- | --- |
| `ticket.created` | A ticket is created (email or manual) |
| `message.customer_replied` | A customer email is added to an existing ticket |
| `ticket.updated` | Status, priority, team, assignee or tags change by a user |
| `sla.warning` | An SLA timer reaches its warning point |
| `sla.breached` | An SLA timer breaches |

### 7.2 Conditions

Each condition is `field`, `operator`, `value`. A rule matches when **all** conditions match, or **any** of them (chosen per rule).

| Field | Operators | Value |
| --- | --- | --- |
| Subject | contains, does not contain | text (case-insensitive) |
| Body | contains, does not contain | text |
| Requester email | is, ends with | text (for example `@northwind.de`) |
| Company plan | is, is one of | plan names |
| Priority | is, is one of, is at least | Low, Normal, High, Urgent |
| Status | is, is one of | statuses |
| Team | is, is one of, is not set | team IDs |
| Assignee | is, is not set | user ID |
| Tags | has, does not have | tag |
| Received during business hours | is | true / false |
| SLA timer type | is | first reply / resolution (only for `sla.*` triggers) |

### 7.3 Actions

| Action | Parameters |
| --- | --- |
| Assign to team | team ID (then team assignment mode runs) |
| Assign to agent | user ID |
| Set priority | priority |
| Set status | Open, Pending or Resolved |
| Add tag / remove tag | tag |
| Add internal note | text (placeholders allowed) |
| Notify | assignee, team lead, or a specific user; in-app and email |
| Post to Slack | message text (placeholders allowed) |

### 7.4 Execution

1. Rules have an order. For each trigger, enabled rules with that trigger are evaluated top to bottom.
2. Every matching rule runs, unless a rule has **Stop processing** checked; then later rules are skipped.
3. Rules run in a queued job dispatched after the triggering database transaction commits.
4. Actions go through the same domain services as the UI, so SLA timers, broadcasts and activity logs update exactly as if a person did it. The activity log shows "Rule: \<name>" as the actor.
5. One failing action does not stop the others; the error is logged in the rule run.

### 7.5 Loop prevention

- Changes made by rule actions **do not fire** `ticket.updated` rules. They still fire non-rule listeners (SLA, broadcasting, notifications).
- As a safety net, a ticket can have at most 20 rule runs per minute; extra runs are skipped and logged as `throttled`.

### 7.6 Storage and validation

Example of one stored rule:

```json
{
  "name": "Enterprise urgent to Tier 2",
  "trigger": "ticket.created",
  "match": "all",
  "conditions": [
    {"field": "company.plan", "operator": "in", "value": ["Enterprise"]},
    {"field": "priority", "operator": "is", "value": "urgent"}
  ],
  "actions": [
    {"type": "assign_team", "team_id": 2},
    {"type": "slack", "text": "Urgent Enterprise ticket #{{ticket.number}}: {{ticket.subject}}"}
  ],
  "stop_processing": false
}
```

- Each field, operator and action is a small PHP class registered in one place, with its own validation. Adding a new condition later means adding one class.
- Saving a rule validates every condition and action. Referenced teams, users and tags must exist in the same workspace. An invalid rule returns 422 with a message per row.
- If a referenced team or user is later deleted, the rule is disabled and admins see a warning.

### 7.7 Rule run log

Every evaluation writes a row: rule, ticket, trigger, matched (yes/no), actions run, errors, duration in ms. The ticket page shows rule runs in its activity. Admins can open a rule and see its last 50 runs.

## 8. Screens and UX

The app must look and feel like a commercial SaaS product: clean, fast, consistent. Reference mockups for the inbox, ticket page and SLA settings are in the [Helpdesk mockups canvas](https://claude.ai/artifact/LZE5KaMUfkdBnvJGjy2kbE); match their layout and information, not necessarily every pixel.

### 8.1 Screen list

| # | Screen | Who | Key contents |
| --- | --- | --- | --- |
| 1 | Sign up, log in, forgot password, accept invite | All | Simple forms; "Try the demo" buttons on login |
| 2 | Inbox | Agents and above | Left: views and teams with counts. Main: ticket list with priority, SLA badge, assignee, updated time. Filters, sort, bulk assign and bulk status change. |
| 3 | Ticket page | Agents and above | Header with number, subject, status, priority, assignee selects. Thread of messages, notes and system events. Reply box with Reply / Internal note tabs, saved replies, attachments, "Send and set to Pending". Right panel: SLA timers with progress bars, contact and company, team, tags, activity. Collision indicator. |
| 4 | New ticket | Agents and above | Contact search or create, subject, body, priority, team |
| 5 | Contacts and companies | Agents and above | List, search, detail with past tickets; edit company plan |
| 6 | Dashboard | Admin, owner; agent sees own | Stat cards and simple charts for FR-DB-01 |
| 7 | Settings: workspace | Admin, owner | Name, time zone, sender name, inbound address with copy button and setup help |
| 8 | Settings: users and teams | Admin, owner | Invite, roles, deactivate; teams with members, lead, assignment mode |
| 9 | Settings: SLA policies | Admin, owner | Ordered list (drag to reorder), condition editor, targets per priority, warn before |
| 10 | Settings: business hours and holidays | Admin, owner | Time zone, per-day hours, holiday list |
| 11 | Settings: automation rules | Admin, owner | Ordered list with on/off toggles; builder with trigger, condition rows and action rows; last runs |
| 12 | Settings: saved replies, Slack | Admin, owner | Saved reply editor with placeholders; Slack webhook URL with "Send test" |
| 13 | Notifications panel and profile | All | Bell dropdown; profile, password, availability toggle, email preferences |

### 8.2 Inbox views

Built-in views: My tickets, Unassigned, Breaching soon (due in under 60 min or breached), Pending, All open, Resolved. Each team also appears as a view. Counts update live. Default sort: SLA due soonest, then oldest.

### 8.3 SLA badge rules

| State | Badge | Colour |
| --- | --- | --- |
| Due in more than warn-before | "Reply in 3h 20m" | Neutral grey |
| Within warn-before | "Reply due in 14 min" | Orange |
| Breached | "Breached 6 min ago" | Red |
| Paused | "Paused" | Dashed outline |
| Fulfilled | "Met" or "Missed by 12 min" | Green or red text |

The badge shows the timer that is due soonest. Countdowns update every 30 seconds on the client without a server call; the server stays the source of truth.

### 8.4 UX rules

- Keyboard shortcuts on inbox and ticket page: `j`/`k` next/previous ticket, `r` reply, `n` note, `a` assign to me, `e` resolve, `/` search, `?` shortcut help.
- Every list has empty, loading and error states. No blank screens.
- Every form shows server validation errors next to the field.
- Optimistic updates for status, priority and assignee changes, rolled back with a toast if the server rejects them.
- Dates show in the viewing user's time zone, with the exact time on hover.
- Responsive down to 768 px wide (tablet). Phone layouts are not required but nothing may break.
- Accessibility: real buttons and labels, visible focus, colour is never the only signal (badges have text), contrast 4.5:1 for text.

## 9. Data model

PostgreSQL 16. Every workspace-owned table has a non-null `workspace_id` with a foreign key and an index, and every Eloquent model on such a table uses a `BelongsToWorkspace` trait with a global scope. All primary keys are `bigint`; public URLs use the ticket number, never internal IDs of other tenants. Timestamps are `timestamptz` in UTC.

| Table | Key fields | Notes |
| --- | --- | --- |
| `workspaces` | name, slug (unique), timezone, sender\_name, reply\_to, next\_ticket\_number, slack\_webhook\_url (encrypted), is\_demo | One per company |
| `users` | workspace\_id, name, email (unique), password, role, is\_active, is\_available, timezone, notification\_prefs (json) | Role enum: owner, admin, agent, light\_agent |
| `invitations` | workspace\_id, email, role, team\_ids (json), token (hashed), expires\_at, accepted\_at |  |
| `teams` | workspace\_id, name, lead\_user\_id, assignment\_mode, is\_default, archived\_at |  |
| `team_user` | team\_id, user\_id | Pivot |
| `team_assignment_states` | team\_id (unique), last\_assigned\_user\_id, updated\_at | Row locked during assignment |
| `companies` | workspace\_id, name, domain, plan | Unique (workspace\_id, domain) |
| `contacts` | workspace\_id, company\_id, name, email | Unique (workspace\_id, email) |
| `tickets` | workspace\_id, number, subject, status, priority, contact\_id, team\_id, assignee\_id, sla\_policy\_id, merged\_into\_id, first\_replied\_at, resolved\_at, closed\_at, last\_customer\_message\_at | Unique (workspace\_id, number); indexes on (workspace\_id, status, team\_id), (workspace\_id, assignee\_id, status) |
| `messages` | workspace\_id, ticket\_id, type, author\_type, author\_id, body\_html, body\_text, email\_message\_id, in\_reply\_to, delivery\_status | type: customer, reply, note, system. Unique (workspace\_id, email\_message\_id) where not null |
| `attachments` | workspace\_id, message\_id, filename, mime, size, storage\_path | Private storage, signed URLs |
| `inbound_emails` | workspace\_id (nullable), provider\_message\_id, raw\_payload (jsonb), status, error, processed\_at | Status: received, processed, duplicate, rejected, failed |
| `tags` / `ticket_tag` | workspace\_id, name / ticket\_id, tag\_id | Unique (workspace\_id, name) |
| `business_hours_schedules` | workspace\_id, name, timezone, week (jsonb: per-day open/close or closed) |  |
| `holidays` | schedule\_id, date, name | Unique (schedule\_id, date) |
| `sla_policies` | workspace\_id, name, position, conditions (jsonb), schedule\_id, warn\_before\_minutes, is\_default |  |
| `sla_targets` | sla\_policy\_id, priority, first\_reply\_minutes, resolution\_minutes | Unique (policy, priority) |
| `sla_timers` | workspace\_id, ticket\_id, type, target\_minutes, elapsed\_minutes, last\_started\_at, due\_at, status, warned\_at, breached\_at, fulfilled\_at | Unique (ticket\_id, type); index (status, due\_at) for the scheduler |
| `automation_rules` | workspace\_id, name, position, trigger, match, conditions (jsonb), actions (jsonb), stop\_processing, is\_enabled, disabled\_reason |  |
| `rule_runs` | workspace\_id, rule\_id, ticket\_id, trigger, matched, actions\_result (jsonb), error, duration\_ms, created\_at | Pruned after 30 days |
| `saved_replies` | workspace\_id, title, body, created\_by |  |
| `activity_log` | workspace\_id, ticket\_id, actor\_type, actor\_id, action, old\_values (jsonb), new\_values (jsonb), created\_at | Append-only |
| `notifications` | Laravel default table | Database channel |
| `daily_stats` | workspace\_id, team\_id, user\_id, date, created, resolved, frt\_met, frt\_total, res\_met, res\_total, frt\_median\_minutes | Nightly rollup |

Rules:

- Billing data is not needed in the MVP; `companies.plan` is a free-text label used by SLA policies and rules.
- Soft deletes are not used for tickets or messages. Users are deactivated, not deleted.
- Every multi-row write (ticket creation from email, merge, assignment, status change with timers) runs in a database transaction.
- Leave room for AI later: keep `body_text` clean (quotes stripped), and do not block adding a `message_embeddings` table with pgvector.

## 10. API and integrations

The frontend is a React single-page app that talks to a versioned REST API under `/api/v1`. Authentication uses Laravel Sanctum SPA cookie sessions. The API is documented in an OpenAPI 3 file kept in the repo and generated or checked in CI.

### 10.1 Conventions

- JSON only, `snake_case` fields, ISO 8601 UTC timestamps.
- Responses use Laravel API Resources: `{ "data": …, "meta": … }`.
- Lists use cursor pagination (`?cursor=`, 25 per page) and filters as query parameters (`?status=open&team_id=2&assignee=me&sort=sla_due`).
- Errors: `{ "message": "…", "errors": { "field": ["…"] } }` with 401, 403, 404, 409 (stale update), 422 (validation), 429 (rate limit).
- Ticket updates send `updated_at` from the client; if the ticket changed since, return 409 so the UI can refresh.
- Validation lives in Form Request classes; authorization in Policies; business logic in Actions or Services, never in controllers.
- Rate limits: 60 requests per minute per user for the API; 10 per minute per IP for login and password reset.

### 10.2 Endpoints

| Area | Endpoints |
| --- | --- |
| Auth | `POST /auth/register`, `POST /login`, `POST /logout`, `POST /forgot-password`, `POST /reset-password`, `POST /invitations/{token}/accept`, `GET /me`, `PATCH /me` |
| Tickets | `GET /tickets`, `POST /tickets`, `GET /tickets/{number}`, `PATCH /tickets/{number}`, `POST /tickets/{number}/merge`, `POST /tickets/bulk` |
| Messages | `GET /tickets/{number}/messages`, `POST /tickets/{number}/replies`, `POST /tickets/{number}/notes`, `POST /attachments` (upload, returns ID) |
| Activity | `GET /tickets/{number}/activity` (events and rule runs) |
| Contacts | `GET /contacts`, `POST /contacts`, `GET /contacts/{id}`, `PATCH /contacts/{id}`, same for `/companies` |
| Views | `GET /views/counts` |
| Users and teams | `GET/POST /users`, `PATCH /users/{id}`, `POST /invitations`, `DELETE /invitations/{id}`, `GET/POST /teams`, `PATCH /teams/{id}` |
| SLA | `GET/POST /sla-policies`, `PATCH/DELETE /sla-policies/{id}`, `POST /sla-policies/reorder`, `GET/PATCH /business-hours/{id}`, `GET/POST /holidays`, `DELETE /holidays/{id}` |
| Rules | `GET/POST /rules`, `PATCH/DELETE /rules/{id}`, `POST /rules/reorder`, `GET /rules/{id}/runs`, `GET /rules/schema` (fields, operators and actions for the builder) |
| Saved replies | `GET/POST /saved-replies`, `PATCH/DELETE /saved-replies/{id}` |
| Dashboard | `GET /dashboard?range=7d&team_id=` |
| Notifications | `GET /notifications`, `POST /notifications/read` |
| Settings | `GET/PATCH /workspace`, `POST /workspace/slack/test` |
| Demo | `POST /demo/inbound-email` (demo workspace only) |

### 10.3 Inbound webhook

- `POST /webhooks/postmark/inbound/{secret}` (outside `/api/v1`, no session). Wrong secret returns 404.
- Saves the payload to `inbound_emails`, dispatches `ProcessInboundEmail`, returns 200. Never returns 5xx for a duplicate.
- The `/demo/inbound-email` endpoint builds a Postmark-shaped payload and uses the same job, so demo and production share one code path.

### 10.4 Outbound integrations

- **Postmark** for outbound email (Laravel mail driver). Local development uses Mailpit.
- **Slack incoming webhook** for rule actions and escalations. Sent on a queue; failures are logged, never block anything.

### 10.5 Real-time channels (Laravel Reverb)

| Channel | Type | Who can join | Events |
| --- | --- | --- | --- |
| `workspace.{id}.inbox` | Private | Staff of that workspace | `TicketCreated`, `TicketUpdated`, `ViewCountsChanged` |
| `ticket.{id}` | Presence | Staff allowed to view the ticket | `MessageAdded`, `TicketUpdated`; presence members = who is viewing; client whisper `typing` |
| `user.{id}` | Private | That user | `NotificationCreated` |

Broadcast payloads carry IDs and the small set of fields the list needs, never message bodies; the client fetches details over the API. Channel authorization reuses the same Policies as the API.

## 11. Technical and non-functional requirements

DueDesk is a **modular monolith**: one Laravel app, one React app, one database. No microservices, no event bus beyond Laravel's own queues and events. Choose boring, well-known tools.

### 11.1 Stack

| Layer | Choice |
| --- | --- |
| Backend | Latest stable Laravel at project start, PHP 8.3 or newer |
| Database | PostgreSQL 16 |
| Cache, queues, broadcasting state | Redis 7, Laravel Horizon for queue monitoring |
| Real-time | Laravel Reverb + Laravel Echo |
| Frontend | React 19, TypeScript (strict), Vite, React Router, TanStack Query, Tailwind CSS, shadcn/ui components |
| Email | Postmark (inbound and outbound); Mailpit locally |
| File storage | S3-compatible (MinIO locally, any S3 provider in production) |
| Backend tests | Pest, with PHPStan/Larastan level 8 and Laravel Pint |
| Frontend tests | Vitest + React Testing Library; Playwright for end-to-end |
| CI | GitHub Actions |

### 11.2 Code organisation

- Backend domain folders: `app/Domain/{Workspaces, Tickets, Email, Assignment, Sla, Rules, Notifications, Reporting}`. Each holds its models, actions, events, listeners, jobs and policies.
- Controllers are thin: validate (Form Request), authorize (Policy), call one Action, return a Resource.
- Domain events (`TicketCreated`, `MessageReceived`, `TicketStatusChanged`, `TicketPriorityChanged`, `SlaWarning`, `SlaBreached`) connect modules. Listeners that do slow work are queued.
- Frontend: `src/features/{inbox, ticket, settings, dashboard, auth}`, shared UI in `src/components`, API client and types in `src/api`. API types generated from the OpenAPI file.

### 11.3 Security

- **Tenant isolation:** global scope on every tenant model, plus a test suite that creates two workspaces and proves every API endpoint returns 404 or 403 for the other workspace's records.
- Email HTML is sanitized on save (allow-list of tags, no scripts, no remote styles) and rendered in a sandboxed iframe or a sanitized container.
- Attachments are private; downloads use signed URLs valid for 5 minutes.
- Secrets (Slack webhook, webhook secret) are encrypted at rest with Laravel encryption.
- Passwords hashed with bcrypt or argon2; rate-limited login; CSRF protection via Sanctum.
- No secrets in the repository; `.env.example` lists every variable.

### 11.4 Performance targets

| Measure | Target |
| --- | --- |
| Inbox list API, workspace with 50,000 tickets | p95 under 300 ms |
| Webhook acknowledgement | under 2 s |
| Email received to ticket visible in inbox | under 10 s |
| SLA minute job with 10,000 active timers | under 5 s |
| Ticket page first load | under 1.5 s on a normal connection |

A seeder command `php artisan duedesk:seed-load` creates 50,000 tickets to check these. No N+1 queries: enable `Model::preventLazyLoading()` outside production.

### 11.5 Local development

`docker compose up` starts: app (PHP), web server, PostgreSQL, Redis, queue worker (Horizon), scheduler, Reverb, Mailpit, MinIO and the Vite dev server. A `make setup` (or `composer setup`) command installs dependencies, migrates and seeds the demo workspace. A new developer must be running in under 10 minutes by following the README.

### 11.6 CI

Every pull request runs: Pint (style), Larastan, Pest with coverage report, ESLint, TypeScript check, Vitest, frontend build, and Playwright for 3 flows (log in as demo agent; simulate email and reply; change priority and see SLA update). Main must stay green.

### 11.7 Deployment

- One Linux server (for example a 4 GB VPS) running the same Docker Compose setup with production settings, behind Caddy or Nginx with HTTPS. Laravel Forge is an acceptable alternative.
- Deploys run from GitHub Actions on merge to main, with zero-downtime migrations where possible.
- Daily database backups kept for 7 days. Error tracking with Sentry (free tier). A `/health` endpoint checks database, Redis and queue.
- Public URLs: the app on `app.<domain>`, inbound mail on `inbound.<domain>`.

## 12. Milestones and acceptance criteria

The MVP is about 140 hours of work in six milestones, delivered in this order. Each milestone ends with a deployed build on staging and a short demo video (2–3 minutes). Payment or sign-off happens per milestone against its acceptance criteria.

| # | Milestone | Estimate | Covers |
| --- | --- | --- | --- |
| M1 | Foundation | 20 h | Repo, Docker, CI, auth, workspaces, roles, invitations, teams, tenancy scope |
| M2 | Email and tickets | 30 h | Inbound and outbound email, tickets, messages, notes, saved replies, activity log, inbox and ticket page |
| M3 | SLA engine | 25 h | Business calendar, policies, timers, scheduler, warnings, badges, SLA and hours settings |
| M4 | Assignment and rules | 25 h | Round-robin and least-busy with locks, rules engine, rule builder, run log |
| M5 | Real-time and notifications | 15 h | Reverb channels, live inbox, presence and typing, in-app, email and Slack notifications |
| M6 | Dashboard, demo and launch | 25 h | Dashboard, merge, shortcuts, demo seed and simulator, load check, production deploy, docs |

### M1 Foundation

- [ ] `docker compose up` plus one setup command runs the app locally with all services
- [ ] Sign up creates a workspace and owner; login, logout and password reset work
- [ ] Invitations with role and teams work end to end, including expiry
- [ ] Policies enforce the permission matrix in section 2, with tests per role
- [ ] Tenant isolation test suite exists and runs in CI
- [ ] CI runs Pint, Larastan level 8, Pest, ESLint, TypeScript and the frontend build

### M2 Email and tickets

- [ ] A real email to the workspace inbound address becomes a ticket within 10 seconds
- [ ] Replies thread correctly in both directions (tested with Gmail and Outlook)
- [ ] Sending the same webhook twice creates one ticket (test)
- [ ] Auto-replies and bounces are ignored (test)
- [ ] Status transitions follow FR-TK-03; invalid ones return 422 (test)
- [ ] Internal notes are never emailed (test)
- [ ] Inbox and ticket page match the reference mockups' layout

### M3 SLA engine

- [ ] All 10 worked examples in section 6.6 pass as tests, plus the property test
- [ ] Pause, resume, priority change and reopen behave as in section 6.3 (tests)
- [ ] The minute job warns and breaches each timer exactly once (test with two overlapping runs)
- [ ] SLA badges in the inbox and timers on the ticket page show the right state and colour
- [ ] Admins can manage policies, targets, business hours and holidays in the UI

### M4 Assignment and rules

- [ ] 100 tickets created concurrently into a round-robin team of 4 are split 25/25/25/25 (test)
- [ ] Least-busy mode picks the member with fewest open tickets (test)
- [ ] Admins can build, reorder, enable and disable rules with every trigger, condition and action in section 7
- [ ] Invalid rules are rejected with per-row errors
- [ ] Rule actions do not trigger `ticket.updated` rules (loop test)
- [ ] Rule runs show on the ticket activity and on the rule page

### M5 Real-time and notifications

- [ ] Two browsers: a ticket created or changed in one appears in the other within 2 seconds without refresh
- [ ] Presence shows who is viewing; typing indicator appears and clears
- [ ] Reply warning when a newer customer message arrived (FR-RT-04)
- [ ] In-app bell, email and Slack notifications fire for the events in FR-NT, and email preferences are respected

### M6 Dashboard, demo and launch

- [ ] Dashboard numbers match a hand-checked dataset (test)
- [ ] Merge works and is transactional (test)
- [ ] Keyboard shortcuts from section 8.4 work
- [ ] Demo workspace seeds, resets nightly, and "Simulate inbound email" works from the UI
- [ ] Load seeder of 50,000 tickets meets the targets in section 11.4
- [ ] Production is live on HTTPS with backups, Sentry and `/health`
- [ ] README, architecture notes and decision records are complete (section 13)

### Definition of done (every task)

Code reviewed and merged to main, CI green, tests for new behaviour, no new Larastan errors, migrations reversible, API changes reflected in the OpenAPI file, and the feature works on staging.

## 13. Deliverables, working rules and open questions

### 13.1 Deliverables

- Source code in the product owner's GitHub repository (the owner owns all code and IP).
- `README.md`: what DueDesk is, screenshots, live demo link and demo logins, local setup in under 10 minutes, how to run tests.
- `docs/ARCHITECTURE.md`: modules, request flow, email pipeline, SLA engine, rules engine, real-time, with one diagram.
- `docs/adr/`: short decision records (context, decision, alternatives, consequences) for at least: single-database multi-tenancy; REST SPA vs Inertia; how SLA timers are stored and recalculated; JSON rules engine design and loop prevention; assignment locking; Postmark as email provider.
- OpenAPI 3 file for `/api/v1`.
- Production deployment, staging deployment and a deployment runbook.
- A 2–3 minute demo video per milestone, and a final 5-minute walkthrough.

### 13.2 Working rules for the engineer

- Work in feature branches; open small pull requests (ideally under 400 changed lines) that reference requirement IDs. The owner reviews within 48 hours.
- Commit messages follow Conventional Commits (`feat(sla): pause timers on pending (FR-SLA-03)`).
- Pre-approved packages: Sanctum, Reverb, Horizon, Pest, Larastan, Pint, the rest of the stack in 11.1, HTMLPurifier (or `mews/purifier`), Postmark mailer, shadcn/ui, TanStack Query, React Router. Any other dependency needs written approval first.
- AI coding tools are allowed for boilerplate. The engineer must understand and be able to explain every line merged, and the SLA, rules, assignment and email-threading logic must be reviewed line by line.
- No code copied from projects with incompatible licences (GPL, AGPL).
- When this document is unclear or wrong, ask in writing before building. Decisions are added to section 13.4 so the document stays the source of truth.
- Weekly written update: done, next, blockers, hours used versus estimate.

### 13.3 Open questions

- [ ] Domain for the live app (product name decided: DueDesk)
- [ ] Postmark confirmed as email provider, or Mailgun instead
- [ ] Hosting provider and budget for the VPS and S3 storage
- [ ] Brand colours and logo, or use the neutral style from the mockups
- [ ] Fixed price per milestone or hourly with a cap

### 13.4 Decision log

| Date | Decision | Why |
| --- | --- | --- |
| 2 Dec 2026 | Email is the only channel in the MVP | Keeps scope achievable; threading is the hard part worth showing |
| 2 Dec 2026 | Single database with `workspace_id` scoping for multi-tenancy | Simplest to run and test for a small product; isolation proven by tests |
| 2 Dec 2026 | React SPA with a REST API, not Inertia | The API itself is part of what the product must demonstrate |
| 2 Dec 2026 | No AI features in the MVP | Build the core product first; AI follows after launch |
| 2 Dec 2026 | Frontend lint uses oxlint instead of ESLint (PRD 11.6) | Already set up in the skeleton, faster, and avoids extra packages |
| 2 Dec 2026 | Backend tests run on PostgreSQL (`duedesk_testing`), not SQLite | Tests must use the same database as production |

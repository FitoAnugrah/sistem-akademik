# AI Agent Rules — Academic System

## RULE 0 — READ FIRST

Before editing code, read:
1. `README.md`
2. `PRD.md`
3. `TECH-STACK.md`
4. `ARCHITECTURE.md`
5. `TODO.md`
6. Relevant domain document.

## RULE 1 — DO NOT INVENT BUSINESS RULES

When a business rule is missing:
- use the smallest safe assumption,
- document it in `ASSUMPTIONS.md`,
- do not silently implement complex rules.

Examples:
- maximum SKS
- minimum grade prerequisite
- KRS approval chain
- late-payment rules
- refund policy

## RULE 2 — BACKEND OWNS BUSINESS LOGIC

Frontend is not the security boundary.

Critical rules belong in Laravel:
- authorization
- KRS eligibility
- credit calculation
- payment state
- invoice totals
- document ownership

## RULE 3 — API CONTRACT FIRST

Before changing an endpoint:
- update `API-SPEC.md`,
- implement backend,
- update frontend client/types,
- add/update tests.

## RULE 4 — PAYMENT IS HIGH RISK

Never:
- trust frontend payment status,
- mark paid from redirect alone,
- expose gateway secret,
- skip signature verification,
- ignore duplicate webhook,
- accept amount without validation.

## RULE 5 — NO LARGE REFACTOR WITHOUT REASON

Do not rewrite working modules just because a different pattern is preferred.

Prefer incremental changes.

## RULE 6 — REUSABILITY

Before creating a component:
- check existing component library.
- use shared components.
- avoid copy-paste UI.

## RULE 7 — TYPES

Frontend:
- TypeScript strict mode.
- Avoid `any`.
- API response types explicit.

Backend:
- typed request/response contracts where appropriate.
- Use Form Requests for validation.

## RULE 8 — DATABASE

- Migration first.
- FK constraints.
- Indexes for common filters.
- Transactions for multi-table writes.
- Never modify production DB manually when a migration can express it.

## RULE 9 — UX STATES

Every async interaction needs:
- loading
- success
- error
- empty
- disabled/pending state as relevant.

## RULE 10 — ACCESSIBILITY

Use semantic HTML.
Buttons are buttons.
Links are links.
Inputs have labels.
Focus states visible.

## RULE 11 — SECURITY

Never:
- commit secrets,
- log passwords/tokens,
- bypass policies,
- expose private files,
- use wildcard credentialed CORS.

## RULE 12 — FILES

User documents are private by default.

## RULE 13 — TEST BEFORE CLAIMING DONE

Agent must run the narrowest relevant tests, then broader tests when possible.

Never write:
"Done" or "working" if the code has not been validated.

## RULE 14 — KEEP TODO UPDATED

After completing a task, update `TODO.md`.

## RULE 15 — GIT

Commit messages should describe intent:
- `feat(krs): add schedule conflict validation`
- `fix(payment): ignore duplicate webhook`
- `test(grades): cover cumulative GPA`

## RULE 16 — DEPENDENCIES

Do not add dependencies casually.
Before adding:
1. verify need,
2. prefer existing dependency,
3. check maintenance/security,
4. document reason.

## RULE 17 — PRODUCTION SAFETY

Never run destructive commands against production without explicit instruction.
Never execute:
- DROP DATABASE
- destructive migration reset
- force-push
- mass delete
against production as part of normal feature work.

## RULE 18 — COMMUNICATION

When reporting work:
- list changed files,
- summarize behavior,
- report tests run,
- report known limitations,
- update next TODO.

## RULE 19 — DEFAULT ASSUMPTION

When user asks to "buatkan", implement the narrowest complete feature consistent with these docs.

Do not expand scope without reason.

## RULE 20 — SOURCE OF TRUTH

Priority:
1. User explicit instruction
2. Current repository code/config
3. This `RULES.md`
4. `PRD.md`
5. Other design docs
6. Agent preference

When docs conflict with actual configured dependency versions, inspect lockfiles/package manifests before coding.

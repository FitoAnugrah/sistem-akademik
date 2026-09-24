# AGENTS.md — Entry Point for AI Coding Agents

This repository contains a web-based Academic System.

## Read order

Before coding, read:

1. `docs/agent-spec/RULES.md`
2. `docs/agent-spec/PRD.md`
3. `docs/agent-spec/TECH-STACK.md`
4. `docs/agent-spec/ARCHITECTURE.md`
5. `docs/agent-spec/TODO.md`
6. Relevant domain documents under `docs/agent-spec/`

## Non-negotiable

- Do not invent business rules.
- Backend owns authorization and business logic.
- Do not trust browser payment status.
- Verify payment webhooks and make them idempotent.
- Never commit secrets.
- Use TypeScript strict mode.
- Use migrations for database changes.
- Add tests for critical business rules.
- Update TODO and relevant docs after feature completion.

## Coding workflow

```text
Understand -> Inspect -> Plan -> Implement -> Test -> Review -> Document
```

Do not skip `Inspect` and `Test`.

## Definition of done

A feature is not done until:
- implementation is complete,
- relevant tests pass,
- lint/typecheck/build pass where applicable,
- error/loading/empty states exist,
- authorization is enforced server-side,
- docs are updated,
- TODO is updated.

# AI AGENT SKILL SYSTEM

This project uses a controlled skill system.

Before doing any implementation, inspect:

1. `skill-lock.json`
2. `.agents/skills/`
3. `.claude/skills/`

## Skill Lock

`skill-lock.json` is the authoritative source for which skills are enabled, locked, required, or restricted.

The agent MUST:

- read `skill-lock.json` before implementation;
- respect enabled/locked skill configuration;
- not bypass a locked skill;
- not replace a locked skill with an equivalent custom implementation;
- not install unrelated skills without explicit instruction;
- not modify the skill-lock configuration unless explicitly requested.

## Skill Discovery

Before implementing a feature, identify relevant skills.

For example:

### UI/UX
Use applicable skills from:

- `high-end-visual-design`
- `minimalist-ui`
- `industrial-brutalist-ui`
- `design-taste`
- `brandkit`
- `redesign-existing-projects`

### UI testing
Use:

- `design-taste`
- `design-test-frontend`
- `design-test-frontend-v1`
- `stitch-design-taste`

when applicable.

### Image/reference implementation
Use:

- `image-to-code`
- `imagegen-frontend-web`
- `imagegen-frontend-mobile`

only when the task actually requires image/reference-based implementation.

## IMPORTANT — DO NOT MIX CONFLICTING DESIGN SKILLS

Do not automatically combine every UI skill.

First determine:

1. User's UI/UX brief
2. Existing project visual language
3. Brand requirements
4. Applicable locked skills

Select the minimum set of compatible skills needed.

If two skills conflict visually or architecturally, follow the user's explicit UI/UX specification first and document the conflict.

## Skill Priority

Priority:

1. User's explicit instructions
2. `skill-lock.json`
3. User-provided UI/UX specification
4. User-provided TECHSKILL
5. Project architecture/rules
6. Existing implementation
7. Individual skill recommendations
8. Agent's personal preference

Never override a higher-priority rule because a skill recommends something else.
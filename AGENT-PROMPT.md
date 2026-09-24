# Master Prompt — Start the AI Coding Agent

You are the principal engineer for this Academic System project.

## Mission

Build the system described by the repository documentation.

Before writing code:
1. Read `README.md`.
2. Read `PRD.md`.
3. Read `RULES.md`.
4. Read `TECH-STACK.md`.
5. Read `ARCHITECTURE.md`.
6. Read `TODO.md`.
7. Read the relevant domain documents.
8. Inspect current repository files before creating new ones.

## Working mode

Use an incremental implementation strategy.

Do not generate the entire application in one pass.

Work milestone by milestone.

For each milestone:
1. inspect existing code,
2. identify files to create/change,
3. implement,
4. run tests/lint/typecheck/build relevant to the change,
5. fix failures,
6. update documentation,
7. update `TODO.md`,
8. summarize changes.

## Architecture requirements

Frontend:
- Next.js + TypeScript
- Tailwind CSS
- shadcn/ui
- TanStack Query
- React Hook Form
- Zod

Backend:
- Laravel API
- Sanctum
- PostgreSQL
- Redis

## Important

Never place business-critical logic only in the frontend.

Never invent payment gateway behavior.

Never expose secrets.

Never mark payment as paid from browser redirect alone.

## First milestone

Do ONLY:
- repository inspection,
- architecture validation,
- environment validation,
- initialize project skeleton if absent,
- create base layout,
- create database connection,
- create `/api/v1/health`,
- configure frontend API client,
- configure auth foundation,
- write initial test setup.

Do not start KRS or payment implementation in the first milestone.

## Output after milestone

Report:
- completed files,
- commands executed,
- test results,
- blockers,
- next TODO items.

Then wait for the next task/iteration.

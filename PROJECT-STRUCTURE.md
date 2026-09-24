# Recommended Repository Structure

```text
academic-system/
├── apps/
│   └── web/                       # Next.js
│       ├── app/
│       ├── components/
│       ├── features/
│       │   ├── auth/
│       │   ├── dashboard/
│       │   ├── students/
│       │   ├── schedules/
│       │   ├── krs/
│       │   ├── grades/
│       │   ├── billing/
│       │   ├── payments/
│       │   ├── documents/
│       │   └── notifications/
│       ├── lib/
│       │   ├── api/
│       │   ├── auth/
│       │   └── utils/
│       ├── hooks/
│       ├── types/
│       └── tests/
│
├── services/
│   └── api/                       # Laravel
│       ├── app/
│       │   ├── Domain/
│       │   │   ├── Auth/
│       │   │   ├── Students/
│       │   │   ├── Academics/
│       │   │   ├── Krs/
│       │   │   ├── Grades/
│       │   │   ├── Billing/
│       │   │   ├── Payments/
│       │   │   ├── Documents/
│       │   │   └── Notifications/
│       │   ├── Http/
│       │   ├── Models/
│       │   ├── Policies/
│       │   └── Jobs/
│       ├── database/
│       │   ├── migrations/
│       │   ├── seeders/
│       │   └── factories/
│       ├── routes/
│       │   └── api.php
│       └── tests/
│
├── docs/
│   └── agent-spec/
│       ├── README.md
│       ├── PRD.md
│       ├── UI-UX-BRIEF.md
│       ├── TECH-STACK.md
│       ├── ARCHITECTURE.md
│       ├── DATABASE-DESIGN.md
│       ├── API-SPEC.md
│       ├── PAYMENT-INTEGRATION.md
│       ├── SECURITY.md
│       ├── TESTING.md
│       ├── RULES.md
│       ├── TODO.md
│       ├── AGENT-PROMPT.md
│       └── ACCEPTANCE-CRITERIA.md
│
├── infra/
│   ├── nginx/
│   └── docker/
│
├── .env.example
├── docker-compose.yml
├── package.json / pnpm-workspace.yaml
└── README.md
```

## Boundary rule

`services/api` owns:
- database
- business rules
- authorization
- payment integration
- documents access

`apps/web` owns:
- rendering
- interaction
- client state
- presentation validation

Do not query PostgreSQL directly from the frontend.

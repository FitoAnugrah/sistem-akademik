# TECH SKILL MATRIX

This is the technical skill checklist for the project and the AI agent.

## Frontend

### Next.js
Required:
- App Router
- Server/client component boundaries
- Route groups
- Loading/error boundaries
- Metadata
- Middleware/proxy strategy as appropriate
- Image optimization where relevant

### TypeScript
Required:
- strict mode
- explicit types
- discriminated unions for status models
- no unnecessary `any`
- API DTO types
- typed utility functions

### Tailwind CSS
Required:
- design tokens
- responsive utilities
- no scattered arbitrary values unless justified

### shadcn/ui
Required:
- reusable components
- composable primitives
- consistent variants
- accessibility

### TanStack Query
Use for:
- API server state
- caching
- invalidation
- mutations
- pagination

Do not duplicate server state in global client state without reason.

### React Hook Form + Zod
Use for:
- login
- profile
- course selection
- invoice/payment forms
- admin CRUD forms

## Backend

### Laravel
Required:
- Routes
- Controllers
- Form Requests
- Policies
- API Resources
- Services
- Jobs
- Events/listeners when useful
- Notifications
- Scheduler
- Queue
- Database transactions

### PHP
Required:
- typed properties
- return types
- enums where useful
- small services
- dependency injection

## Database

### PostgreSQL
Required:
- foreign keys
- unique constraints
- indexes
- transactions
- appropriate numeric money types
- migrations
- seeders
- factories

Avoid storing everything as JSON.

Use JSON only for:
- flexible provider payloads
- notification metadata
- audit snapshots where appropriate

## Payment Engineering

Required:
- adapter pattern
- normalized payment status
- webhook signature verification
- event idempotency
- amount/currency verification
- reconciliation
- safe retry
- timeout handling

## Security Engineering

Required:
- secure session
- CSRF
- CORS allowlist
- RBAC/policies
- rate limiting
- private file storage
- audit logging
- secret management

## DevOps

Required:
- Docker Compose local
- Nginx reverse proxy
- environment-based configuration
- CI
- migrations during deploy
- queue worker
- scheduler
- backup strategy

## Git

Use:
- feature branches
- small commits
- conventional commit style where possible

Examples:
- `feat(krs): add credit limit validation`
- `fix(payment): make webhook idempotent`
- `test(grades): add GPA calculation coverage`
- `docs(api): update payment callback contract`

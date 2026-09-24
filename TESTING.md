# Testing Strategy

## Pyramid

```text
        E2E
      /-----\
     Integration
   /-----------\
      Unit
```

## Backend

Use:
- PHPUnit/Pest as selected by Laravel setup.
- Feature tests for API workflows.
- Unit tests for pure business logic.

Required scenarios:
- auth
- authorization
- KRS rules
- prerequisite
- schedule conflict
- credit limit
- grade calculations
- invoice totals
- payment status transitions
- webhook idempotency
- signature validation
- document authorization

## Frontend

Test:
- form validation
- loading/error state
- permission-based UI
- KRS selection
- payment state rendering

## E2E

At minimum:
1. Login student.
2. Open dashboard.
3. View schedule.
4. Add course to KRS.
5. Submit KRS.
6. View grades.
7. Open invoice.
8. Start payment.
9. Simulate payment success.
10. See updated payment status.
11. Download document.

## Payment test matrix

| Case | Expected |
|---|---|
| Valid success webhook | Paid |
| Duplicate webhook | No duplicate mutation |
| Invalid signature | Rejected |
| Wrong amount | Not paid + anomaly |
| Expired | Expired |
| Failed | Failed |
| Provider timeout | Retry/reconciliation |
| Duplicate payment request | One transaction |

## Quality gates

Before merge:
- lint passes
- typecheck passes
- backend tests pass
- frontend tests pass
- build passes
- migration works from clean database
- no secrets detected

# AGENTS.md — FlagLoop

## Project Overview
Feature flag management tool for internal engineering team (client: Loopwise, ~25 engineers).
MVP scope, limited budget — do not add features beyond what's listed below.

## Stack
- Backend: Laravel 11 (PHP 8.2+)
- Database: PostgreSQL
- Cache/Queue: Redis
- Frontend: Blade + Livewire + Tailwind CSS (no separate SPA)
- Notifications: Laravel Notification (Slack webhook)

## Conventions
- Follow PSR-12 for all PHP code.
- Put business logic in `app/Services` (e.g. `FlagEvaluationService`, `AuditLogService`).
  Do not put business logic directly in controllers or models.
- Use Laravel Queue for anything async.
- Table names: snake_case, plural (e.g. `flags`, `webhook_logs`).
- All flag evaluation logic must be deterministic (hash-based), never random.

## Test & Validation Commands
Run these before considering any task complete:
```
php artisan test
./vendor/bin/pint --test
```
If a new feature touches flag evaluation logic, a PHPUnit test verifying determinism
(same flag_key + user_id always returns the same result) is required, not optional.

## Strict Non-Goals (do not implement even if it seems like a natural addition)
- Statistical A/B testing / significance calculation
- Multi-tenant or reseller/billing features
- Official per-language SDKs (Node.js/Python packages) — REST API + code examples only
- Granular role-based permissions — all internal users have equal dashboard access for MVP

## Notes for the Agent
- The `/api/v1/evaluate` endpoint must respond in under 100ms. Use Redis cache
  (TTL 10s) for evaluation results, invalidate on any flag change.
- Rollout percentage must use a deterministic hash (e.g. crc32("{flag_key}:{user_id}") % 100),
  not `rand()` or similar.
- When a task's requirements are ambiguous, prefer the simplest implementation consistent
  with the Non-Goals above rather than guessing at a more complex one.

# FlagLoop

A feature flag management tool for small-to-mid-sized engineering teams — toggle features on and off without redeploying, roll out gradually by percentage, target specific user segments, and keep a full audit trail of every change.

> **Status:** Portfolio project, built around a simulated Upwork client brief (fictional client: "Loopwise," a Series A startup with ~25 engineers). See the [Case Study](#case-study) section below for full context on the problem and the technical decisions behind it.

---

## Demo

**Flags Dashboard**
![FlagLoop dashboard](docs/screenshot-dashboard.png)

**Audit Log**
![Audit log](docs/screenshot-audit-log.png)

---

## Features

- **Flag management** — create, toggle on/off, edit, soft delete
- **Percentage rollout** — gradual rollout from 0-100%, deterministic per user (the same user always gets the same result for a given rollout percentage)
- **Targeting rules** — scope a flag to a specific segment (email domain, explicit user ID list)
- **Audit log** — records who changed what, when, with before/after values
- **REST API** — a single `/api/v1/evaluate` endpoint callable from any language (Node.js, Python, etc.), authenticated with a per-environment API key
- **Caching layer** — flag evaluations are cached in Redis to keep API latency low under frequent calls

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11 (PHP 8.2+) |
| Database | PostgreSQL |
| Cache & Queue | Redis |
| Frontend | Blade + Livewire + Tailwind CSS |
| Notifications | Laravel Notification (Slack webhook) |

---

## Local Setup

```bash
git clone https://github.com/<username>/flagloop.git
cd flagloop
composer install
cp .env.example .env
php artisan key:generate
```

Configure `.env`:
```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=flagloop
DB_USERNAME=postgres
DB_PASSWORD=your_password

CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

Run migrations and start the server:
```bash
php artisan migrate
php artisan serve
```

## API Documentation

See [API_DOCS.md](API_DOCS.md) for example requests to the `/api/v1/evaluate` endpoint from Node.js and Python.

---

## Case Study

### The Problem

Small engineering teams often manage feature flags through hardcoded environment variables — every time a feature needs to be turned on or off, someone has to change the code and redeploy. This creates two concrete problems:

1. **Slow incident response.** If a newly shipped feature turns out to be buggy in production, disabling it requires a full redeploy cycle (often 15-30 minutes), when the situation calls for a response measured in seconds.
2. **No audit trail.** Because flags are scattered across configuration files, it's hard to answer a simple question like "who turned off flag X yesterday, and why?"

Enterprise solutions like LaunchDarkly solve this well, but they're over-featured and expensive for a small team that really just needs three things: toggling, gradual rollout, and an audit trail.

### Technical Decisions and Rationale

**Why Laravel instead of Node.js?**
The dashboard and the REST API can live in a single codebase, which sped up development for an MVP-sized scope. The trade-off: if the `/evaluate` endpoint later needs to handle extreme scale (thousands of calls per second), this architecture may eventually need to be split into a leaner, dedicated service.

**Why a deterministic hash for rollout percentage instead of random selection?**
This was the single most critical decision in the project. A naive rollout check (`rand() < percentage`) would give the same user a different result on every request — a user could see a new feature appear and disappear for no reason they could perceive. The fix: evaluation is computed from a hash of the combined `flag_key` and `user_id` (`crc32("{flag_key}:{user_id}") % 100`), compared against the rollout percentage. The result is deterministic — the same user always gets the same outcome, as long as the rollout percentage itself hasn't changed. This was written as a required unit test before the feature was considered done, not left as an unverified assumption.

**Why are targeting rules evaluated before the rollout percentage?**
The evaluation order is deliberately fixed: targeting rules (e.g., an internal email domain) are checked first, with rollout percentage as the fallback. This guarantees the internal team can always access a new feature for testing, regardless of what percentage of the public rollout is currently active.

**Why cache in Redis with a short TTL (10 seconds) instead of no caching at all?**
The `/evaluate` endpoint is designed to be called by other applications every time they render a feature-gated UI element — potentially very frequently. Hitting PostgreSQL directly on every call would quickly become a bottleneck. A 10-second cache is a deliberate compromise: short enough that flag changes feel close to real-time, long enough to meaningfully reduce database load.

### Trade-offs (and Why They Were Made)

Written explicitly into the PRD from the start, and deliberately left out to keep the MVP scope realistic:

- **No statistical A/B testing** (confidence intervals, significance testing) — outside the needs of a small team that just needs on/off toggles and gradual rollout.
- **No official per-language SDKs** — a plain REST API plus code examples was enough; maintaining separate Node.js/Python SDKs wasn't a worthwhile investment for a small internal team.
- **No granular role-based permissions** — all dashboard users have equal access in this MVP; this would only be added in response to an actual need, not assumed upfront.

### What I'd Do Differently If This Were Taken Further

- Add multi-region checks and redundancy if this were pushed toward real production use
- Build a public status page for non-technical stakeholder visibility
- Add PDF export of flag usage reports for compliance documentation

---

## License

MIT
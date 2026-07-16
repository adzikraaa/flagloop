# FlagLoop API — Evaluate

## Endpoint

```
POST /api/v1/evaluate
Content-Type: application/json
Authorization: Bearer {api_key}
```

## Request Body

| Field        | Type   | Required | Description                                        |
|--------------|--------|----------|----------------------------------------------------|
| `flag_key`   | string | yes      | Unique key of the feature flag                     |
| `user_id`    | string | yes      | Identifier for the user being evaluated            |
| `attributes` | object | no       | Optional attributes (e.g. `email` for domain rule) |

## Response (200)

```json
{
  "flag_key": "new_checkout",
  "enabled": true
}
```

## Error Responses

**401 — Missing or invalid API key**

```json
{
  "error": "Unauthenticated",
  "message": "Missing API key. Provide a Bearer token in the Authorization header."
}
```

**404 — Flag not found**

```json
{
  "error": "Not Found",
  "message": "Flag \"nonexistent\" not found."
}
```

**422 — Validation error**

```json
{
  "message": "The flag_key field is required. (and 1 more error)",
  "errors": {
    "flag_key": ["The flag_key field is required."],
    "user_id": ["The user_id field is required."]
  }
}
```

---

## Node.js — fetch

```js
const API_KEY = 'sk_abc123';
const BASE_URL = 'https://flags.loopwise.dev';

async function evaluateFlag(flagKey, userId, attributes = {}) {
  try {
    const res = await fetch(`${BASE_URL}/api/v1/evaluate`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${API_KEY}`,
      },
      body: JSON.stringify({
        flag_key: flagKey,
        user_id: userId,
        attributes,
      }),
    });

    if (!res.ok) {
      // 404 flag not found → default to false
      if (res.status === 404) return false;
      // Other errors → throw so catch can handle
      throw new Error(`API error: ${res.status} ${res.statusText}`);
    }

    const data = await res.json();
    return data.enabled;
  } catch (err) {
    console.error('Flag evaluation failed, falling back to default:', err.message);
    return true; // fallback — change to false if safer for your case
  }
}

// Usage
const enabled = await evaluateFlag('new_checkout', 'user-42', { email: 'alice@company.com' });
if (enabled) {
  // show new feature
}
```

## Node.js — axios

```js
import axios from 'axios';

const API_KEY = 'sk_abc123';
const client = axios.create({
  baseURL: 'https://flags.loopwise.dev',
  headers: { 'Authorization': `Bearer ${API_KEY}` },
});

async function evaluateFlag(flagKey, userId, attributes = {}) {
  try {
    const { data } = await client.post('/api/v1/evaluate', {
      flag_key: flagKey,
      user_id: userId,
      attributes,
    });
    return data.enabled;
  } catch (err) {
    if (err.response?.status === 404) return false;
    console.error('Flag evaluation failed, falling back to default:', err.message);
    return true; // fallback
  }
}
```

## Python — requests

```py
import requests

API_KEY = 'sk_abc123'
BASE_URL = 'https://flags.loopwise.dev'

def evaluate_flag(flag_key: str, user_id: str, attributes: dict | None = None) -> bool:
    try:
        res = requests.post(
            f'{BASE_URL}/api/v1/evaluate',
            json={
                'flag_key': flag_key,
                'user_id': user_id,
                'attributes': attributes or {},
            },
            headers={
                'Authorization': f'Bearer {API_KEY}',
                'Content-Type': 'application/json',
            },
            timeout=5,
        )

        if res.status_code == 404:
            return False

        res.raise_for_status()
        return res.json()['enabled']

    except requests.RequestException as e:
        print(f'Flag evaluation failed, falling back to default: {e}')
        return True  # fallback

# Usage
enabled = evaluate_flag('new_checkout', 'user-42', {'email': 'alice@company.com'})
if enabled:
    print('Feature is active')
```

## Testing with curl

```bash
curl -s https://flags.loopwise.dev/api/v1/evaluate \
  -H "Authorization: Bearer sk_abc123" \
  -H "Content-Type: application/json" \
  -d '{"flag_key":"new_checkout","user_id":"user-42","attributes":{"email":"alice@company.com"}}'
```

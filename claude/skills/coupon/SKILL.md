---
name: coupon
description: Review and create a fixed-amount or percentage coupon for the connected Paysum store.
argument-hint: "[code, discount, expiry, usage limit]"
disable-model-invocation: true
---

Use the Paysum store MCP server. Check `get_store` for the intended store, currency and access. Stop on a mismatch. If either the store or coupon lookup is unavailable, explain what access is missing and leave the store unchanged.

First finish the availability check. Do not send a write in the same batch as a lookup. Use `list_coupons` without an active filter. Compare trimmed, uppercase codes on each page. Use the returned offset and limit to continue up to total.

- **Match, including inactive** — Stop. Report the existing terms. Never call `create_coupon` to test availability, reserve the name or replace an old code.
- **Incomplete lookup** — Report that availability is unknown. Leave the store unchanged.
- **Historical guarantee** — Current listings can omit deleted and loyalty codes. If the code must never have existed, require independent history before creating it.
- **No match** — Confirm the code, type, value, activation, dates with timezone and usage limits. Fixed amounts use the store currency. Resolve ambiguity. An explicit approval of the same terms is sufficient.

Only after the last page shows no match and terms are approved, call `create_coupon` once. Use `percentage` or `fixed`. Omit unset optional fields. For unlimited total uses, omit `usage_limit` and verify the returned limit is null. A zero cap can prevent redemption. Report the returned `coupon`. On a conflict, refresh and report the conflict even when no match is visible. Do not retry.

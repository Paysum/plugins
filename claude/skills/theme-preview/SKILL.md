---
name: theme-preview
description: Create a temporary link for the connected Paysum store's current theme draft.
disable-model-invocation: true
---

Use `get_store` on the Paysum store MCP server before making a link. Match the requested store. On mismatch, identify the connected and intended stores, stop and request the correct connection.

For the requested draft, call `preview_theme` once. Share the returned `url` in this conversation with the store name and `expires_at`. Explain that the four-hour link follows draft changes. Leave the theme and live storefront unchanged. Never publish to fix a preview. On failure report the affected store and error without inventing a URL.

Creating the link does not check the draft build. If the merchant requests a rendering check, open the link only in an authorized preview tool. Report the visible result or explain why rendering remains unverified. Keep the link private.

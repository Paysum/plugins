---
name: coupon
description: Review and create a fixed-amount or percentage coupon for the connected Paysum store.
argument-hint: "[code, discount, expiry, usage limit]"
disable-model-invocation: true
---

Use the Paysum plugin's store MCP server. Call `get_store` to verify the store and identify its currency. Use `list_coupons` to find an existing matching code if needed.

Before creating the coupon, summarize the proposed code, type, amount, activation state, and any dates or usage limits. Use the store currency for fixed discounts. Resolve ambiguous amounts or dates with the merchant and confirm before calling `create_coupon`. Report the saved code and its terms from the result.

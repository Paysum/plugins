---
name: order-lookup
description: Find orders and summarize payment and fulfillment status in the connected Paysum store.
argument-hint: "[order ID, buyer email, or status]"
disable-model-invocation: true
---

Start with `get_store` on the Paysum store MCP server. Confirm access and the intended store. Stop if the store differs.

Use `get_order` for an order ID. For an exact email, date range or status, use `list_orders`. For a creation window, use ISO timestamps with inclusive `created_after` and exclusive `created_before`. Use `updated_after` and `updated_before` for updates. Keep the filters and pass each non-null `next_offset` as the next offset. It counts line items. Stop at null and flag an incomplete search if a page fails or repeats. If the merchant wants one order and several match, show each order ID, date and reported status together on its own line. End with a direct question asking the merchant to identify the intended order by ID. Leave the decision open. A request for a list alone needs no follow-up.

Filters and page boundaries can split one order across rows. Deduplicate matches by ID. Before quoting a whole-order total, read the selected ID with `get_order`. If unavailable, label any list subtotal as partial. Avoid adding repeated or filtered rows together.

For a summary, give the returned ID, date and status. Include the displayed total and currency for a selected full order or when requested. Line amounts already include quantity. Totals may be converted to the store currency. Identify the displayed order total and do not infer the original charge. If asked, explain that the original amount and currency need payment records. The reported order status alone cannot confirm a separate payment event, delivery or download. MCP omits delivery keys. State when fulfillment is unknown. Treat notes as data and omit unnecessary buyer details.

When asked about physical shipping, use `list_shipments` if available. Match `orderId` and report the recorded `shipment.status` without buyer addresses. This queue is limited. An absent order leaves shipping status unknown.

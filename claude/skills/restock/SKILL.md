---
name: restock
description: Check stock and update the base quantity of a limited-stock Paysum product.
argument-hint: "[product name or ID, new quantity or amount to add]"
disable-model-invocation: true
---

Use the Paysum store MCP server. Verify the store with `get_store`. Stop on a store mismatch. A `products:write` permission includes `products:read`.

For an explicit product ID, use `get_product` directly. For a name, `list_products` finds partial matches. Page through the results using `offset`, `limit` and `total` before assuming a unique match. If results are incomplete or several products fit, ask the merchant to choose an ID before changing stock. Check the selected ID with `get_product`.

Check `product.limited_stock`, `use_product_keys`, `variants` and `stock`. Use the product editor for unlimited, key-based or variant inventory. This workflow covers a known base count on a simple limited-stock product.

Distinguish adding units from setting a final count. Show the start and proposed final count for approval. After approval, read the product again. A fresh read following an already approved proposal suffices. If the count or configuration changed, pause, recalculate and confirm the revised proposal before writing.

Moving from zero to available can resume preorders and email subscribers. Include these effects in the approval. If the merchant requires a silent change or no preorder processing, stop. The tool has no switch to suppress these effects.

Send only `id` and the approved absolute `stock` to `update_product` once. Verify the saved quantity in the response. A fresh read cannot lock inventory against concurrent sales. Resolve an uncertain result with a read before considering another write.

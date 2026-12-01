---
name: restock
description: Check stock and update the base quantity of a limited-stock Paysum product.
argument-hint: "[product name or ID, new quantity or amount to add]"
disable-model-invocation: true
---

Use the Paysum plugin's store MCP server. Call `get_store` to verify the store, then `get_product` or `list_products` to identify the product. Ask the merchant to choose if more than one product matches.

Read the current quantity and inventory configuration. This workflow updates the base quantity for simple products using limited stock. Direct the merchant to the product editor for variant stock, unlimited inventory, or key-based delivery.

Show the current quantity and proposed final quantity. Once the merchant confirms, reread the product. If the quantity or inventory configuration changed, show the revised information and reconfirm. Send only `id` and the confirmed `stock` to `update_product`. Report the resulting quantity from the response.

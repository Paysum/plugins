# Paysum for Claude Code

The plugin connects Claude Code to one Paysum store. It adds five workflows powered by the store's existing MCP tools.

## Install

In a Claude Code session, add the Paysum marketplace and install the plugin.

```text
/plugin marketplace add Paysum/plugins
/plugin install paysum@paysum
```

For a local checkout, start Claude Code with `claude --plugin-dir ./claude` from the plugin repository instead.

Create a scoped Store API key in **Integrations → API keys**. Set `PAYSUM_API_KEY` in the environment that launches Claude Code. Open `/mcp` to check the connection. Product and order lookup can use a read-only key. Use only the scopes required by each workflow. Coupon creation can use the narrower create permission. A key with coupons:write already covers both coupon reads and creation.

## Workflows

| Command | Required scopes |
| --- | --- |
| `/paysum:sales` | `analytics:read` |
| `/paysum:order-lookup` | `store:read`, `orders:read` |
| `/paysum:restock` | `store:read`, `products:write` |
| `/paysum:coupon` | `store:read`, `coupons:read`, `coupons:create` |
| `/paysum:theme-preview` | `store:read`, `themes:write` |

Sales can identify a named store with `store:read`. Physical shipping details also need `shipments:read`. The `products:write` scope includes `products:read`. Restocking a sold-out product can resume preorders and notify subscribers.

The API key determines which tools can change store data. To use another store, start a new Claude Code session with that store's key. [Paysum MCP setup](https://docs.paysum.io/mcp/clients)

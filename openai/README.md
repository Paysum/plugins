# Paysum for ChatGPT

Run `sh package.sh` here to build the submission ZIP in the Paysum workspace. The package contains only the two manifests, logo and sales workflow. It uses a public client with S256 PKCE. Never include merchant credentials or a client secret.

## Before submission

1. Check that the public issuer and protected resource discovery endpoints return JSON and match the endpoints in mcp.json. Confirm the dashboard callback matches the exact registered ChatGPT redirect URI.
2. Connect a dedicated demo store with OAuth. Select sales analytics, store read access and permission to edit the store profile. Leave customer and order access off.
3. Ask “Graph my sales for the last seven days.” Check the currency, paid orders and totals against the dashboard. Switch the metric to average order value.
4. Ask for the current store name. Confirm a temporary rename of the demo store, verify it in the dashboard and restore the original name. Confirm the assistant cannot list customers.
5. Revoke the grant in API keys and verify subsequent calls require sign-in. Validate the package in the OpenAI portal before submitting it.

The OpenAI authentication extension is required by the [packaging guide](https://developers.openai.com/plugins/build/plugins). The generic Agent Plugins 1.0.0 MCP schema rejects this extension. Portal validation is still required.

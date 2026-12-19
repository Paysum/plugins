#!/bin/sh
set -eu
cd "$(dirname "$0")"
python3 - <<'PY'
from pathlib import Path
import json
from zipfile import ZipFile, ZIP_DEFLATED

manifest = json.loads(Path("plugin.json").read_text())
server = json.loads(Path("mcp.json").read_text())["mcpServers"]["store"]
auth = server["extensions"]["com.openai"]["auth"]
assert server["url"] == auth["resource"] == "https://paysum.io/api/mcp"
assert auth["authorizationUrl"] == "https://dashboard.paysum.io/oauth/authorize"
assert auth["tokenUrl"] == "https://paysum.io/api/oauth-apps/token"
assert auth["type"] == "oauth"
assert auth["client"] == dict(mode="provided", clientId="pca_paysum_chatgpt", tokenEndpointAuthMethod="none")
assert "analytics:read" in auth["defaultScopes"]
assert "store:read" in auth["baseScopes"]
output = Path("../../paysum-openai.zip")
with ZipFile(output, "w", ZIP_DEFLATED) as bundle:
    for name in ("plugin.json", "mcp.json", "assets/logo.png"):
        bundle.write(name)
    bundle.write("../claude/skills/sales/SKILL.md", "skills/sales/SKILL.md")
with ZipFile(output) as bundle:
    assert bundle.testzip() is None
print(manifest["name"], manifest["version"], output.resolve())
PY

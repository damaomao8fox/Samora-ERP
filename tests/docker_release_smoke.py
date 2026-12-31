"""Fresh-install Linux/amd64 Compose acceptance test (Python stdlib only).

Run from the source checkout after loading *both* offline images:
    python3 tests/docker_release_smoke.py --compose-file /path/to/bundle/compose.yaml
Does not build, pull, publish or reuse installations. Exit 0 only after persistence checks.
"""
import argparse
import json
import os
import secrets
import socket
import subprocess
import sys
import tempfile
from decimal import Decimal
from pathlib import Path
from urllib.parse import urlencode, urlsplit

sys.dont_write_bytecode = True
HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE / "Feature"))
from account_registration_http import Browser, Inputs, redirect_path  # HTTP helper only

INV = "/dashboard/inventory/warehouses"
MODULES = "/dashboard/modules"
TODO = "/dashboard/todo"


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def run(cmd, *, label, env, data=None, timeout=90):
    result = subprocess.run(cmd, input=data, capture_output=True, text=True, env=env, timeout=timeout)
    # Never echo full command, compose config, generated credentials, app logs, or signed URLs.
    if result.returncode:
        raise RuntimeError(f"{label}: exit {result.returncode}")
    return result.stdout


def guard_config(config, project, port):
    require(config.get("name") == project and set(config["services"]) == {"app", "db"},
            "unexpected compose project/services")
    for service, spec in config["services"].items():
        require(not any(spec.get(k) for k in ("build", "container_name", "network_mode", "privileged",
                                               "devices", "volumes_from", "env_file")),
                "unexpected fixed/external resource or source build")
        require(spec.get("platform", "linux/amd64") == "linux/amd64", "unexpected image platform")
        for mount in spec.get("volumes", []):
            require(mount["type"] == "volume" and mount.get("source") in config["volumes"],
                    "refusing a bind mount or unnamed data volume")
        ports = spec.get("ports", [])
        if service == "db":
            require(not ports, "database port must not be published")
        else:
            require(len(ports) == 1 and ports[0].get("host_ip") == "127.0.0.1"
                    and str(ports[0].get("published")) == str(port) and ports[0]["target"] == 80,
                    "expected a single loopback web port")
    require(config["volumes"], "missing persistent volumes")
    for resource in ("networks", "volumes"):
        for key, spec in config.get(resource, {}).items():
            require(not spec.get("external") and spec.get("name") == project + "_" + key
                    and not spec.get("driver_opts"), "refusing non-project resources")


def http_test(base, php, compose, marker, stage):
    def state():
        return php("state")

    def page(browser, path, marker_text=None):
        status, _, body = browser.fetch(path)
        require(status == 200, f"{path}: expected HTTP 200, got {status}")
        if marker_text:
            require(marker_text in body, f"{path}: expected page content missing")
        return body

    def redirected(response, path, label):
        require(redirect_path(response) == path, f"{label}: unexpected redirect")

    def login(email, password, landing):
        browser = Browser(base)
        redirected(browser.submit("/login", {"email": email, "password": password}), landing, "login")
        page(browser, landing)
        return browser

    initial = state()
    require(initial["migrations"] > 0 and initial["pending"] == 0 and initial["users"] == 0
            and initial["company"] > 0 and initial["main"] and not initial["collaboration"]
            and not initial["desktop"], "expected fully migrated fresh web database and baseline data")
    require(initial["mail"] in ("array", "log"), "fixture may not send verification mail externally")
    guest = Browser(base)
    page(guest, "/login", "_token")
    page(guest, "/")
    for path, expected in [("/css/app.css", "css"), ("/js/app.js", ("javascript", "ecmascript"))]:
        status, headers, body = guest.fetch(path)
        types = (expected,) if isinstance(expected, str) else expected
        require(status == 200 and len(body) > 100 and any(v in headers.get("Content-Type", "").lower() for v in types),
                f"{path}: expected compiled frontend asset")

    owner, member = (f"{prefix}-{marker}@example.test" for prefix in ("owner", "member"))
    owner_password, member_password = (secrets.token_urlsafe(30) for _ in range(2))
    stage("First administrator setup and login")
    compose("exec", "-T", "app", "php", "docker/create-admin.php", "--name=QA Owner",
            "--email=" + owner, "--password-stdin", data=owner_password + "\n", label="first admin setup")
    admin = login(owner, owner_password, "/dashboard")

    stage("Warehouse receipt and admin-only optional module")
    page(admin, INV, "MAIN")
    code = "QA-" + marker.upper()
    redirected(admin.submit(INV, {"code": code, "name": "Warehouse " + marker}), INV, "warehouse creation")
    page(admin, INV, code)
    product = php("product")  # one fresh fixture SKU, not an imported customer record
    query = INV + "?" + urlencode({"warehouse_id": initial["main"], "item": product, "mode": "receive"})
    inputs = Inputs(page(admin, query)).fields
    fields = {name: inputs[name] for name in ("_token", "warehouse_id", "product_id", "kind", "operation_key")}
    fields.update(quantity="3.25", reason="QA receipt")
    for _ in range(2):  # an identical retry must not double-credit stock
        redirected(admin.fetch("/dashboard/inventory/movements", fields, query), INV, "warehouse receipt")
    page(admin, MODULES)
    require(admin.fetch(TODO)[0] == 404, "optional collaboration should be off initially")
    redirected(admin.submit(MODULES + "/collaboration", {"enabled": "1"}, MODULES), MODULES, "module switch")
    page(admin, TODO)

    stage("Ordinary registration, signed verification route and RBAC")
    standard = Browser(base)
    redirected(standard.submit("/register", {"name": "QA Member", "email": member, "account_type": "standard",
               "password": member_password, "password_confirmation": member_password}), "/email/verify", "registration")
    page(standard, "/email/verify")
    # Generate a normal signed verification URL for *this fixture only*: no SMTP delivery claim.
    signed = urlsplit(php("verification"))
    require((signed.scheme, signed.netloc) == ("http", urlsplit(base).netloc)
            and signed.path.startswith("/email/verify/"), "invalid signed URL origin")
    redirected(standard.fetch(signed.path + "?" + signed.query), "/user/profile", "email verification")
    page(standard, "/user/profile")
    for path in (MODULES, INV):
        require(standard.fetch(path)[0] == 403, f"ordinary unassigned member must not access {path}")

    before = state()
    require(before["users"] == 2 and before["warehouse"] and before["collaboration"]
            and before["receipts"] == 1 and Decimal(str(before["quantity"])) == Decimal("3.25"),
            "required application changes did not persist to MySQL")
    stage("Recreate both containers with existing test volumes; verify persistence")
    compose("down", label="recreate/down")
    compose("up", "-d", "--wait", "--wait-timeout", "360", "--pull", "never", "--no-build",
            label="recreate/up", timeout=425)
    require(state() == before, "database or baseline data changed on recreation")
    page(admin, MODULES)  # same authenticated session exercises storage + stable APP_KEY
    page(login(owner, owner_password, "/dashboard"), INV, code)
    page(admin, TODO)
    regular = login(member, member_password, "/user/profile")
    require(regular.fetch(INV)[0] == 403, "ordinary access changed on restart")
    print(f"PASS: {before['migrations']} migrations; login, registration, compiled assets, core inventory, "
          "permissions, module settings, MySQL data and session survived container recreation.", flush=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--compose-file", required=True, type=Path)
    args = parser.parse_args()
    manifest = args.compose_file.resolve(strict=True)
    init = manifest.parent / "docker/init-env.sh"
    require(init.is_file(), "offline bundle lacks docker/init-env.sh")
    marker = secrets.token_hex(8)
    project = "samoraqa" + marker
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    base = f"http://127.0.0.1:{port}"
    # Do not import external .env, host ERP secrets, production mail or image overrides.
    env = {k: os.environ[k] for k in ("PATH", "HOME", "USER", "TMPDIR", "LANG", "XDG_RUNTIME_DIR",
                                        "DOCKER_CONFIG") if k in os.environ}
    env.update(SAMORA_HTTP_PORT=str(port), APP_URL=base, MAIL_MAILER="log", MAIL_LOG_CHANNEL="single")
    stage = lambda msg: print("QA:", msg, flush=True)
    with tempfile.TemporaryDirectory(prefix=project) as workspace:
        envfile = str(Path(workspace) / ".env.docker")
        run(["sh", str(init), envfile], label="generate private fixture config", env=env)
        def compose(*args, label, data=None, timeout=90):
            return run(["docker", "compose", "--project-name", project, "--env-file", envfile,
                        "-f", str(manifest), *args], data=data, env=env, label=label, timeout=timeout)
        def php(operation):
            # CLI stdin is PHP source, not a bind mount; no tests need to be in the product image.
            source = (HERE / "docker_release_state.php").read_text(encoding="utf-8")
            raw = compose("exec", "-T", "app", "php", "--", operation, marker, data=source, label=operation)
            return json.loads(raw)
        for resource, opts in (("ps", ["-aq"]), ("volume", ["ls", "-q"]), ("network", ["ls", "-q"])):
            existing = run(["docker", resource, *opts, "--filter", "label=com.docker.compose.project=" + project],
                           label="isolation preflight", env=env)
            require(not existing.strip(), "refusing to touch a pre-existing test project")
        cfg = json.loads(compose("config", "--format", "json", label="validate offline compose"))
        guard_config(cfg, project, port)
        for resource in ("volume", "network"):
            for spec in cfg.get({"volume": "volumes", "network": "networks"}[resource], {}).values():
                names = run(["docker", resource, "ls", "--filter", "name=" + spec["name"], "--format", "{{.Name}}"],
                            label="check physical resource name", env=env).splitlines()
                require(spec["name"] not in names, "refusing to reuse a pre-existing volume/network")
        for spec in cfg["services"].values():
            arch = run(["docker", "image", "inspect", "--format", "{{.Os}}/{{.Architecture}}", spec["image"]],
                       env=env, label="check preloaded offline image").strip()
            require(arch == "linux/amd64", "expected preloaded linux/amd64 image")
        stage("Isolated clean start from preloaded images, no build or pull")
        try:
            compose("up", "-d", "--wait", "--wait-timeout", "360", "--pull", "never", "--no-build",
                    label="initial/up", timeout=425)
            http_test(base, php, compose, marker, stage)
        finally:
            # Only these random project-prefixed, previously absent volumes were allowed above.
            compose("down", "--volumes", label="remove disposable test project", timeout=120)


if __name__ == "__main__":
    try:
        main()
    except subprocess.TimeoutExpired:
        sys.exit("QA failed: operation timed out")
    except Exception as exc:
        # Avoid unintentional disclosure via URL/headers/error response bodies.
        if isinstance(exc, (RuntimeError, AssertionError)):
            sys.exit(f"QA failed: {exc}")
        sys.exit(f"QA failed: {type(exc).__name__}")

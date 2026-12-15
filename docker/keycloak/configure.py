#!/usr/bin/env python3
"""Configure the imported local realm using runtime environment variables."""

import json
import os
import subprocess
import sys


def required(name):
    value = os.environ.get(name)
    if not value:
        raise SystemExit(f"{name} is required")
    return value


container = os.environ.get("KEYCLOAK_CONTAINER", "keycloak")
admin_user = required("KC_BOOTSTRAP_ADMIN_USERNAME")
admin_password = required("KC_BOOTSTRAP_ADMIN_PASSWORD")
api_secret = required("KEYCLOAK_API_CLIENT_SECRET")
smtp_host = required("KEYCLOAK_SMTP_HOST")
smtp_port = os.environ.get("KEYCLOAK_SMTP_PORT", "1025")
smtp_from = required("KEYCLOAK_SMTP_FROM")
smtp_user = os.environ.get("KEYCLOAK_SMTP_USER", "")
smtp_password = os.environ.get("KEYCLOAK_SMTP_PASSWORD", "")
if bool(smtp_user) != bool(smtp_password):
    raise SystemExit("KEYCLOAK_SMTP_USER and KEYCLOAK_SMTP_PASSWORD must be supplied together")

config_file = "/tmp/laravel-layer-kcadm-config.json"
base = ["docker", "exec", "-i", "-e", "KC_CLI_PASSWORD", container, "/opt/keycloak/bin/kcadm.sh"]
os.environ["KC_CLI_PASSWORD"] = admin_password


def run(arguments, payload=None):
    result = subprocess.run(
        base + arguments + ["--config", config_file],
        input=json.dumps(payload) if payload is not None else None,
        text=True,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if result.returncode:
        print(f"Keycloak configuration failed during {arguments[0]}", file=sys.stderr)
        raise SystemExit(result.returncode)
    return result.stdout


try:
    run(["config", "credentials", "--server", "http://localhost:8080", "--realm", "master",
         "--user", admin_user])
    clients = json.loads(run(["get", "clients", "-r", "laravel-layer", "-q",
                              "clientId=laravel-layer-api", "--fields", "id,clientId"]))
    matching = [client for client in clients if client["clientId"] == "laravel-layer-api"]
    if len(matching) != 1:
        raise SystemExit("Expected exactly one laravel-layer-api client")
    run(["update", f"clients/{matching[0]['id']}", "-r", "laravel-layer", "-f", "-"],
        {"secret": api_secret})
    smtp = {
        "host": smtp_host,
        "port": smtp_port,
        "from": smtp_from,
        "auth": "true" if smtp_user else "false",
        "starttls": os.environ.get("KEYCLOAK_SMTP_STARTTLS", "false"),
        "ssl": os.environ.get("KEYCLOAK_SMTP_SSL", "false"),
    }
    if smtp_user:
        smtp.update({"user": smtp_user, "password": smtp_password})
    realm = json.loads(run(["get", "realms/laravel-layer"]))
    realm["smtpServer"] = smtp
    run(["update", "realms/laravel-layer", "-f", "-"], realm)
    print("Keycloak client and SMTP configured.")
finally:
    subprocess.run(["docker", "exec", container, "rm", "-f", config_file],
                   stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=False)

#!/usr/bin/env python3
"""Set keys from a .env file as GitHub Actions secrets or variables without printing values.

Classify each key by its use in workflows:
  - `secrets.NAME` in YAML -> secret
  - `vars.NAME` in YAML    -> variable
  - not referenced        -> ignored (unless --all is set, then it becomes a secret)

Accept comments, `export `, single or double quotes, quoted multiline values,
and unquoted PEM blocks (-----BEGIN ...----- through -----END ...-----).

Dry run by default: list only names, destinations, and scopes. Use --apply to write.

Secrets are stored at repository scope unless `--env-secret NAME=environment` is used.
Create the environment first: gh api -X PUT repos/owner/repo/environments/<environment>.

--fingerprint NAME derives the public key and fingerprints (MD5 and SHA256) from a
private key in .env without printing or retaining the private key on disk. It uses
a private temporary directory and a 0600 file, then deletes both immediately;
ssh-keygen cannot read a private key from stdin.

Usage:
  env-to-gh.py .env -R owner/repo [--workflows .github/workflows] [--apply]
               [--secret NAME ...] [--var NAME ...] [--env-secret NAME=environment ...] [--all]
  env-to-gh.py .env --fingerprint SSH_PRIVATE_KEY
"""
import argparse
import pathlib
import re
import os
import subprocess
import sys
import tempfile

KEY_PATTERN = re.compile(r"^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=(.*)$")


def parse_env(text):
    lines = text.splitlines()
    result = {}
    i = 0
    while i < len(lines):
        line = lines[i]
        i += 1
        if not line.strip() or line.lstrip().startswith("#"):
            continue
        m = KEY_PATTERN.match(line)
        if not m:
            raise ValueError(f"line {i}: unrecognized format (content omitted)")
        name, remainder = m.group(1), m.group(2).strip()

        if remainder[:1] in ("'", '"'):
            quote = remainder[0]
            body = remainder[1:]
            parts = []
            while True:
                end = body.find(quote)
                if end != -1:
                    parts.append(body[:end])
                    break
                parts.append(body)
                if i >= len(lines):
                    raise ValueError(f"{name}: unclosed quotes")
                body = lines[i]
                i += 1
            value = "\n".join(parts)
            if quote == '"':
                value = value.replace("\\n", "\n")
        elif remainder.startswith("-----BEGIN"):
            parts = [remainder]
            while not parts[-1].strip().startswith("-----END"):
                if i >= len(lines):
                    raise ValueError(f"{name}: PEM block without -----END")
                parts.append(lines[i].strip())
                i += 1
            value = "\n".join(parts)
        else:
            value = re.sub(r"\s+#.*$", "", remainder)

        if "-----BEGIN" in value and not value.endswith("\n"):
            value += "\n"  # ssh/openssl require a trailing newline in the key
        result[name] = value
    return result


def usage_in_workflows(directory):
    secrets, variables = set(), set()
    p = pathlib.Path(directory)
    if not p.is_dir():
        return secrets, variables
    for file in list(p.glob("*.yml")) + list(p.glob("*.yaml")):
        text = file.read_text(encoding="utf-8")
        secrets |= set(re.findall(r"secrets\.([A-Za-z0-9_]+)", text))
        variables |= set(re.findall(r"vars\.([A-Za-z0-9_]+)", text))
    secrets.discard("GITHUB_TOKEN")
    return secrets, variables


def fingerprint(value):
    with tempfile.TemporaryDirectory() as d:
        os.chmod(d, 0o700)
        path = os.path.join(d, "k")
        fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
        with os.fdopen(fd, "w") as f:
            f.write(value)
        r = subprocess.run(["ssh-keygen", "-y", "-P", "", "-f", path], capture_output=True, text=True)
    if r.returncode != 0:
        sys.exit("could not derive the public key: the key has a passphrase or an invalid format")
    pub = r.stdout.strip()
    print("public:", pub)
    for alg in ("md5", "sha256"):
        fp = subprocess.run(["ssh-keygen", "-l", "-E", alg, "-f", "-"], input=pub + "\n", capture_output=True, text=True)
        print(f"{alg}:", fp.stdout.split()[1] if fp.returncode == 0 else "error")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("env")
    ap.add_argument("-R", "--repo")
    ap.add_argument("--workflows", default=".github/workflows")
    ap.add_argument("--apply", "--aplicar", action="store_true")
    ap.add_argument("--secret", action="append", default=[], help="force NAME to be a secret")
    ap.add_argument("--var", action="append", default=[], help="force NAME to be a variable")
    ap.add_argument("--env-secret", action="append", default=[], metavar="NAME=ENVIRONMENT",
                    help="store secret NAME in environment ENVIRONMENT")
    ap.add_argument("--all", "--todos", action="store_true", help="unreferenced keys become secrets")
    ap.add_argument("--fingerprint", metavar="NAME", help="only show the public key and fingerprints for NAME")
    a = ap.parse_args()

    try:
        env = parse_env(pathlib.Path(a.env).read_text(encoding="utf-8"))
    except ValueError as e:
        sys.exit(f"error reading {a.env}: {e}")

    if a.fingerprint:
        if a.fingerprint not in env:
            sys.exit(f"{a.fingerprint} does not exist in {a.env}")
        fingerprint(env[a.fingerprint])
        return
    if not a.repo:
        sys.exit("missing -R owner/repo")
    environments = {}
    for item in a.env_secret:
        name, _, amb = item.partition("=")
        if not amb:
            sys.exit(f"--env-secret expects NAME=environment, got {item}")
        environments[name] = amb

    used_secrets, used_variables = usage_in_workflows(a.workflows)
    plan = []
    for name, value in env.items():
        if name in a.var:
            destination = "variable"
        elif name in a.secret:
            destination = "secret"
        elif name in used_variables:
            destination = "variable"
        elif name in used_secrets:
            destination = "secret"
        elif a.all:
            destination = "secret"
        else:
            destination = "ignored"
        obs = []
        if "\n" in value.rstrip("\n"):
            obs.append("multiline")
        if not value:
            obs.append("EMPTY")
        if destination == "secret" and name in environments:
            scope = f"env:{environments[name]}"
        elif destination == "ignored":
            scope = "-"
        else:
            scope = "repo"
        plan.append((name, destination, scope, ", ".join(obs)))

    width = max([len(p[0]) for p in plan] + [4])
    print(f"{'NAME'.ljust(width)}  DESTINATION   SCOPE         NOTES")
    for name, destination, scope, obs in plan:
        print(f"{name.ljust(width)}  {destination.ljust(8)}  {scope.ljust(13)}  {obs}")

    missing = sorted((used_secrets | used_variables) - set(env))
    if missing:
        print("\nReferenced in workflows but absent from .env (set them another way):")
        for n in missing:
            print(f"  - {n} ({'variable' if n in used_variables else 'secret'})")

    if not a.apply:
        print("\n(dry run — nothing was written; use --apply)")
        return

    failures = 0
    for name, destination, scope, obs in plan:
        if destination == "ignored":
            continue
        if "EMPTY" in obs:
            print(f"skipping {name}: empty value")
            continue
        value = env[name]
        if destination == "secret":
            cmd = ["gh", "secret", "set", name, "-R", a.repo]
            if scope.startswith("env:"):
                cmd += ["--env", scope[4:]]
            r = subprocess.run(cmd, input=value, text=True, capture_output=True)
        else:
            cmd = ["gh", "variable", "set", name, "-R", a.repo, "--body", value]
            r = subprocess.run(cmd, text=True, capture_output=True)
        if r.returncode == 0:
            print(f"ok    {destination:8}  {scope:13}  {name}")
        else:
            failures += 1
            # gh stderr does not contain the value
            print(f"FAILED {destination:8}  {name}: {r.stderr.strip()}")
    sys.exit(1 if failures else 0)


if __name__ == "__main__":
    main()

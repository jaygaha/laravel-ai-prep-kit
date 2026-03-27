# Security Policy

## Supported Versions

| Version | Supported          |
|---------|--------------------|
| 1.x     | :white_check_mark: |

## Reporting a Vulnerability

If you discover a security vulnerability within Laravel AI Prep Kit, please report it responsibly.

**Do NOT open a public GitHub issue.**

Instead, please email **jaygaha@gmail.com** with:

- A description of the vulnerability
- Steps to reproduce it
- Any potential impact assessment

You will receive an acknowledgement within **48 hours**, and we aim to provide a fix or mitigation within **7 days** depending on severity.

## Scope

This package runs as a **dev-only CLI tool** (`--dev` dependency). It does not handle user input at runtime or expose any HTTP endpoints. However, we take all security reports seriously, especially those related to:

- Code generation that could introduce vulnerabilities in consumer projects
- Path traversal in file scanning or stub generation
- Command injection via process execution (Pint, Larastan, Rector)
- Unsafe deserialization or file operations

## Disclosure Policy

We follow coordinated disclosure. Once a fix is released, we will:

1. Credit the reporter (unless they prefer anonymity)
2. Publish a security advisory via GitHub
3. Release a patched version

Thank you for helping keep Laravel AI Prep Kit secure.

# Security Policy

## Reporting a Vulnerability

If you discover a security vulnerability in Flowboard, please **do not** open a public GitHub issue.

Instead, report it privately using GitHub Security Advisories:

- Go to the repository's **Security** tab and click **Report a vulnerability**.

Please include:

- A clear description of the vulnerability and its potential impact.
- Steps to reproduce or a minimal proof of concept.
- Any affected endpoints, roles, or configuration details.

## Security Practices

Flowboard enforces automated security checks on every pull request, push to `main`, and weekly scheduled runs:

- **Secret scanning** (Gitleaks) to prevent credentials from entering Git history.
- **Dependency auditing** (`composer audit`, GitHub Dependency Review, and weekly Dependabot updates).
- **Static analysis (SAST)** via Semgrep (PHP, OWASP Top 10, Dockerfile, GitHub Actions) with SARIF reporting to GitHub Code Scanning.
- **Container & IaC scanning** via Trivy against the hardened multi-stage production `Dockerfile` and Compose files.
- **Automated functional & authorization tests** (PHPUnit against PostgreSQL 16).

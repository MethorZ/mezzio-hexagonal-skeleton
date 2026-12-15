# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 3.x     | :white_check_mark: |
| < 3.0   | :x:                |

Security fixes are released for the latest 3.x version only. Projects created from the skeleton
do not update automatically: compare your project with the [CHANGELOG](CHANGELOG.md) and apply
the relevant changes yourself.

## Reporting a Vulnerability

We take security vulnerabilities seriously. If you discover a security issue, please report it responsibly.

### How to Report

1. **Do NOT** create a public GitHub issue for security vulnerabilities
2. Report it privately through GitHub:
   [Report a vulnerability](https://github.com/MethorZ/mezzio-hexagonal-skeleton/security/advisories/new)
   (Security tab of the repository, "Report a vulnerability")
3. Include:
   - Description of the vulnerability
   - Steps to reproduce
   - Potential impact
   - Suggested fix (if any)

### What to Expect

- **Acknowledgment**: Within 48 hours
- **Initial Assessment**: Within 7 days
- **Resolution Timeline**: Depends on severity (critical: ASAP, high: 30 days, medium: 90 days)

### After Resolution

- Security fixes will be released as patch versions
- Credit will be given to reporters (unless anonymity is requested)
- A security advisory will be published for significant vulnerabilities

## Security Best Practices

When building on this skeleton:

- **Keep dependencies updated** - Run `composer update` and `composer audit` regularly
- **Keep secrets out of git** - `.env` and `.env.prod` are git-ignored; `setup.sh` generates unique development passwords
- **Use `.env.prod` for production** - `docker-compose.prod.yml` refuses to start without its required values
- **Terminate TLS in front of the container** - then enable HSTS in `docker/backend/nginx-security-headers.conf`
- **Validate all input** - Handlers receive untrusted HTTP data

## Known Security Considerations

- **Production container** - Runs as `www-data` with a read-only root filesystem, no Linux capabilities and `no-new-privileges`; Composer is not part of the image
- **Development container** - Runs as root and mounts the source code; never expose it publicly
- **Database port** - The development database is bound to `127.0.0.1` only

## Contact

- **Security Issues**: [Private vulnerability report](https://github.com/MethorZ/mezzio-hexagonal-skeleton/security/advisories/new)
- **General Issues**: [GitHub Issues](https://github.com/MethorZ/mezzio-hexagonal-skeleton/issues)

---

Thank you for helping keep this project secure!

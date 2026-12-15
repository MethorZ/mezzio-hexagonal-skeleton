# Contributing to MethorZ Mezzio Hexagonal Skeleton

Thank you for considering contributing to this project!

## Code of Conduct

Please be respectful and professional when contributing. We expect all contributors to:
- Be welcoming and inclusive
- Respect differing viewpoints and experiences
- Accept constructive criticism gracefully
- Focus on what is best for the community

## How to Contribute

### Reporting Bugs

Before submitting a bug report:
1. Check the [existing issues](https://github.com/MethorZ/mezzio-hexagonal-skeleton/issues) to avoid duplicates
2. Use the latest version of the skeleton
3. Verify the bug is reproducible

When reporting bugs, please include:
- PHP, Docker and Docker Compose versions
- Skeleton version
- Architecture (minimal or hexagonal) and the optional packages you selected
- Minimal reproduction steps
- Expected vs actual behavior
- Error messages or stack traces

Security issues: see [SECURITY.md](SECURITY.md), never a public issue.

### Suggesting Features

Feature suggestions are welcome! Please:
1. Check if it's already been suggested
2. Explain the use case clearly
3. Provide examples if possible
4. Consider implementation complexity

### Pull Requests

#### Before Submitting

1. **Fork the repository** and create a feature branch:
   ```bash
   git checkout -b feature/your-feature-name
   ```

2. **Install dependencies** (from the repository root, installs into `backend/vendor`):
   ```bash
   composer install
   ```

3. **Make your changes** following our coding standards

4. **Run quality checks** - all must pass:
   ```bash
   composer check    # PHPCS + PHPStan Level 9 + PHPUnit
   composer audit    # Known vulnerabilities in dependencies
   ```

#### Coding Standards

- **PSR-12** coding style with Slevomat rules
- **PHPStan Level 9** type safety (0 errors required)
- **PHP 8.5** features encouraged (the skeleton supports `~8.5.13 || ~8.6.0`)
- **Type hints** on all parameters and return types
- **Readonly properties** where appropriate
- **Strict types** declaration in every file
- **Hexagonal dependency rule**: Domain depends on nothing, Application only on Domain,
  Infrastructure (including each module's `ConfigProvider`) on both

#### Code Quality Requirements

All pull requests must:
- Pass PHPStan Level 9 (0 errors)
- Pass all unit tests (100%)
- Add tests for new functionality
- Update documentation if needed
- Follow existing code patterns

#### Testing

- **Write tests** for all new features
- **Update tests** when modifying existing features
- **Installer changes** need a test in `backend/src/SkeletonInstaller/Tests/`, and a manual run of the
  installer for the minimal and the hexagonal architecture
- Follow the **AAA pattern** (Arrange, Act, Assert)

#### Commit Messages

Use clear, descriptive commit messages:
- Start with a verb (Add, Fix, Update, Remove, Refactor)
- Keep the subject line under 72 characters
- Use present tense ("Add feature" not "Added feature")
- Reference issues if applicable (#123)

Good examples:
```
Add Redis cache option to the installer
Fix autoloading of hexagonal modules
Update README with production deployment steps (#42)
```

#### Pull Request Process

1. **Update documentation** - README, CHANGELOG, code comments
2. **Run quality checks** - Ensure all pass
3. **Create PR** with clear description
4. **Wait for review** - Address feedback promptly

### Development Workflow

```bash
# Install dependencies
composer install

# Run tests
composer test

# Check code style
composer cs-check

# Fix code style
composer cs-fix

# Run static analysis
composer analyze

# Run all quality checks
composer check
```

### Project Structure

```
backend/
├── bin/                  # CLI scripts
├── config/               # Mezzio configuration
├── public/               # Web root (index.php)
└── src/
    ├── App/              # Minimal example application
    └── SkeletonInstaller/
        ├── Composer/     # Composer script entry point
        ├── Resources/    # Templates copied into new projects
        └── Tests/        # Installer tests
docker/                   # Dockerfiles, nginx, PHP and supervisor configuration
scripts/                  # Development, test and build scripts
```

## Questions?

- **Issues**: [GitHub Issues](https://github.com/MethorZ/mezzio-hexagonal-skeleton/issues)
- **Discussions**: [GitHub Discussions](https://github.com/MethorZ/mezzio-hexagonal-skeleton/discussions)

## License

By contributing, you agree that your contributions will be licensed under the license of this project (see [LICENSE.md](LICENSE.md)).

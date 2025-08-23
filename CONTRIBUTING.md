# Contributing to AI-Powered Journal Article Generator

Thank you for your interest in contributing to the AI-Powered Journal Article Generator! This document provides guidelines and information for contributors.

## Table of Contents

- [Code of Conduct](#code-of-conduct)
- [Getting Started](#getting-started)
- [Development Setup](#development-setup)
- [Contributing Guidelines](#contributing-guidelines)
- [Code Standards](#code-standards)
- [Testing](#testing)
- [Pull Request Process](#pull-request-process)
- [Reporting Issues](#reporting-issues)
- [Feature Requests](#feature-requests)
- [Community](#community)

## Code of Conduct

This project is committed to providing a welcoming and inclusive environment for all contributors. By participating, you agree to abide by our Code of Conduct.

### Our Standards

- Be respectful and inclusive
- Use welcoming and inclusive language
- Be collaborative and constructive
- Focus on what is best for the community
- Show empathy towards other community members

### Unacceptable Behavior

- Harassment, discrimination, or bullying
- Trolling, insulting, or derogatory comments
- Publishing others' private information
- Other conduct that could be considered inappropriate

## Getting Started

### Prerequisites

Before contributing, ensure you have:

- PHP 7.4 or higher
- Git
- A web server (Apache/Nginx) or Docker
- Google Gemini API key (for testing)
- **No Composer required!** 🎉

### Fork and Clone

1. Fork the repository on GitHub
2. Clone your fork locally:
   ```bash
   git clone https://github.com/yourusername/ai-journal-generator.git
   cd ai-journal-generator
   ```
3. Add the upstream remote:
   ```bash
   git remote add upstream https://github.com/original-owner/ai-journal-generator.git
   ```

## Development Setup

### Quick Setup (No Composer Required)

1. **Install dependencies:**
   ```bash
   make install
   # or run manually:
   # chmod +x install.sh && ./install.sh
   ```

2. **Set up the application:**
   ```bash
   make setup
   ```

3. **Configure the application:**
   - Edit `config.php` with your Gemini API key
   - Adjust other settings as needed

4. **Download libraries manually** (optional, for full functionality):
   ```bash
   # See libraries.md for detailed instructions
   php setup_libs.php
   php test_libs.php
   ```

5. **Start development server:**
   ```bash
   make dev-server
   ```

### Docker Setup

1. **Build containers:**
   ```bash
   make docker-build
   ```

2. **Start services:**
   ```bash
   make docker-run
   ```

3. **View logs:**
   ```bash
   make logs
   ```

### Environment Variables

1. **Set up environment:**
   ```bash
   make env-setup
   ```

2. **Update .env file** with your configuration

## Contributing Guidelines

### Types of Contributions

We welcome various types of contributions:

- **Bug fixes** - Fix issues and improve stability
- **Feature development** - Add new functionality
- **Documentation** - Improve guides and documentation
- **Testing** - Add tests and improve coverage
- **Code review** - Review and improve code quality
- **Performance optimization** - Improve speed and efficiency
- **Security enhancements** - Strengthen security measures

### Contribution Workflow

1. **Create an issue** for bugs or feature requests
2. **Fork the repository** and create a feature branch
3. **Make your changes** following our coding standards
4. **Test your changes** thoroughly
5. **Submit a pull request** with a clear description

### Branch Naming Convention

Use descriptive branch names:

- `feature/feature-name` - For new features
- `bugfix/issue-description` - For bug fixes
- `hotfix/critical-fix` - For urgent fixes
- `docs/documentation-update` - For documentation changes
- `refactor/code-improvement` - For code refactoring

## Code Standards

### PHP Standards

- Follow [PSR-12](https://www.php-fig.org/psr/psr-12/) coding standards
- Use meaningful variable and function names
- Add comprehensive comments for complex logic
- Include proper error handling
- Use type hints where possible

### JavaScript Standards

- Use ES6+ features
- Follow consistent naming conventions
- Add JSDoc comments for functions
- Handle errors gracefully
- Use async/await for asynchronous operations

### CSS Standards

- Use BEM methodology for class naming
- Organize styles logically
- Include responsive design considerations
- Use CSS variables for consistency
- Minimize specificity conflicts

### HTML Standards

- Use semantic HTML5 elements
- Ensure accessibility compliance
- Include proper ARIA labels
- Validate HTML structure
- Optimize for SEO

### General Guidelines

- **Keep it simple** - Write clear, readable code
- **Don't repeat yourself** - Use functions and classes
- **Test thoroughly** - Ensure functionality works
- **Document changes** - Update relevant documentation
- **Consider security** - Validate all inputs

## Testing

### Running Tests

```bash
# Run all tests
make test

# Check code quality
make quality

# Run security checks
make security

# Check performance
make performance
```

### Test Coverage

- **Unit tests** for individual functions
- **Integration tests** for API endpoints
- **Frontend tests** for user interactions
- **Security tests** for vulnerabilities
- **Performance tests** for optimization

### Writing Tests

- Test both success and failure cases
- Use descriptive test names
- Mock external dependencies
- Ensure tests are independent
- Maintain test data consistency

## Pull Request Process

### Before Submitting

1. **Ensure code quality:**
   - Run all tests: `make test`
   - Check code style: `make quality`
   - Verify security: `make security`

2. **Update documentation:**
   - Update README if needed
   - Add inline code comments
   - Update changelog
   - Include usage examples

3. **Test thoroughly:**
   - Test on different browsers
   - Test with various input types
   - Verify error handling
   - Check performance impact

### Pull Request Template

```markdown
## Description
Brief description of changes

## Type of Change
- [ ] Bug fix
- [ ] New feature
- [ ] Documentation update
- [ ] Code refactoring
- [ ] Performance improvement
- [ ] Security enhancement

## Testing
- [ ] Unit tests pass
- [ ] Integration tests pass
- [ ] Manual testing completed
- [ ] Cross-browser testing done

## Checklist
- [ ] Code follows style guidelines
- [ ] Self-review completed
- [ ] Documentation updated
- [ ] Changelog updated
- [ ] No breaking changes

## Screenshots (if applicable)
Add screenshots for UI changes

## Additional Notes
Any additional information
```

### Review Process

1. **Automated checks** must pass
2. **Code review** by maintainers
3. **Testing verification** by contributors
4. **Documentation review** for completeness
5. **Final approval** before merging

## Reporting Issues

### Bug Reports

When reporting bugs, include:

- **Clear description** of the problem
- **Steps to reproduce** the issue
- **Expected vs. actual behavior**
- **Environment details** (OS, browser, PHP version)
- **Error messages** and logs
- **Screenshots** if applicable

### Issue Template

```markdown
## Bug Description
Clear description of the bug

## Steps to Reproduce
1. Step one
2. Step two
3. Step three

## Expected Behavior
What should happen

## Actual Behavior
What actually happens

## Environment
- OS: [e.g., Ubuntu 20.04]
- PHP Version: [e.g., 8.1]
- Browser: [e.g., Chrome 96]
- Application Version: [e.g., 1.0.0]

## Error Messages
Any error messages or logs

## Additional Information
Any other relevant details
```

## Feature Requests

### Feature Request Guidelines

- **Describe the problem** you're solving
- **Explain the solution** you're proposing
- **Consider alternatives** and trade-offs
- **Provide examples** of similar features
- **Discuss implementation** approach

### Feature Request Template

```markdown
## Problem Statement
Clear description of the problem

## Proposed Solution
Description of the proposed feature

## Use Cases
Examples of how this would be used

## Alternatives Considered
Other approaches that were considered

## Implementation Notes
Technical considerations and approach

## Impact
How this affects existing functionality
```

## Community

### Communication Channels

- **GitHub Issues** - For bugs and feature requests
- **GitHub Discussions** - For questions and ideas
- **Pull Requests** - For code contributions
- **Documentation** - For guides and tutorials

### Getting Help

- Check the [README.md](README.md) first
- Search existing issues and discussions
- Ask questions in GitHub Discussions
- Join our community chat (if available)

### Recognition

Contributors are recognized through:

- **Contributor list** in README
- **Release notes** in changelog
- **GitHub contributors** page
- **Community acknowledgments**

## Development Tools

### Recommended Tools

- **IDE/Editor**: VS Code, PHPStorm, Sublime Text
- **Version Control**: Git with GitHub
- **Testing**: PHPUnit, Jest, Browser DevTools
- **Code Quality**: PHP_CodeSniffer, ESLint, Stylelint
- **Documentation**: Markdown, JSDoc, PHPDoc

### Development Commands

```bash
# Development server
make dev-server

# Install dependencies
make install

# Run tests
make test

# Code quality checks
make quality

# Docker operations
make docker-build
make docker-run
make docker-stop

# Maintenance
make backup
make logs
make status
```

## License

By contributing, you agree that your contributions will be licensed under the same license as the project (MIT License).

## Questions?

If you have questions about contributing:

1. Check the documentation
2. Search existing issues
3. Ask in GitHub Discussions
4. Contact the maintainers

Thank you for contributing to the AI-Powered Journal Article Generator! 🚀
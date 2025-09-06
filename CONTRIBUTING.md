# 🤝 Contributing to GetThis.World

Thank you for your interest in contributing to GetThis.World! This document provides guidelines and instructions for contributing to the project.

## 🌟 How to Contribute

### 🐛 Reporting Bugs

Before submitting a bug report:
- Check the [existing issues](https://github.com/your-username/getthis-world/issues) to see if it's already reported
- Make sure you're using the latest version
- Test the issue on a clean installation

When submitting a bug report, please include:
- **Clear title**: A concise description of the issue
- **Steps to reproduce**: Detailed steps to reproduce the behavior
- **Expected behavior**: What you expected to happen
- **Actual behavior**: What actually happened
- **Environment details**:
  - PHP version
  - MySQL version
  - Operating system
  - Web server (Apache/Nginx)
- **Screenshots**: If applicable
- **Error logs**: Relevant error messages

### 💡 Suggesting Enhancements

Enhancement suggestions are welcome! Please:
- Check if the feature is already requested in [issues](https://github.com/your-username/getthis-world/issues)
- Provide a clear description of the feature
- Explain why this feature would be useful
- Consider the scope and complexity

### 🔧 Code Contributions

#### Getting Started

1. **Fork the repository**
   ```bash
   git clone https://github.com/your-username/getthis-world.git
   cd getthis-world
   ```

2. **Set up development environment**
   ```bash
   cp .env.example .env
   # Edit .env with your local settings
   php -S localhost:8000
   ```

3. **Create a feature branch**
   ```bash
   git checkout -b feature/amazing-feature
   ```

#### Development Guidelines

**PHP Code Standards:**
- Follow [PSR-12](https://www.php-fig.org/psr/psr-12/) coding standards
- Use meaningful variable and function names
- Add PHPDoc comments for functions and classes
- Keep functions focused and small (under 50 lines when possible)

**JavaScript Standards:**
- Use ES6+ features
- Follow consistent naming conventions (camelCase)
- Add comments for complex logic
- Keep functions pure when possible

**CSS/HTML Standards:**
- Use semantic HTML5 elements
- Follow BEM methodology for CSS classes
- Ensure responsive design
- Maintain accessibility standards (WCAG 2.1)

**Database:**
- Use prepared statements for all queries
- Follow consistent naming conventions (snake_case)
- Add proper indexes for performance
- Include migration scripts for schema changes

#### Code Examples

**PHP Function Example:**
```php
/**
 * Get business ideas with filtering and pagination
 * 
 * @param string $country Country code filter
 * @param string $industry Industry slug filter
 * @param bool $trending Show only trending ideas
 * @param int $limit Maximum number of results
 * @param int $offset Pagination offset
 * @return array Array of business ideas
 */
public function getIdeas($country = '', $industry = '', $trending = false, $limit = 12, $offset = 0) {
    try {
        $sql = "SELECT bi.*, c.name as country_name 
                FROM business_ideas bi 
                JOIN countries c ON bi.country_id = c.id 
                WHERE bi.status = 'approved'";
        
        $params = [];
        
        if (!empty($country)) {
            $sql .= " AND c.code = ?";
            $params[] = $country;
        }
        
        // ... rest of implementation
        
    } catch (Exception $e) {
        error_log("Error in getIdeas: " . $e->getMessage());
        return [];
    }
}
```

**JavaScript Function Example:**
```javascript
/**
 * Handle collaboration request submission
 * @param {HTMLFormElement} form - The collaboration form
 */
async function submitCollaborationForm(form) {
    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.classList.add('loading');
    
    try {
        const formData = new FormData(form);
        const response = await fetch('/api/collaboration', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Request sent successfully!', 'success');
            closeModal();
        } else {
            showToast(result.error || 'Failed to send request', 'error');
        }
    } catch (error) {
        console.error('Submission error:', error);
        showToast('Network error occurred', 'error');
    } finally {
        submitBtn.classList.remove('loading');
    }
}
```

### 🧪 Testing

Before submitting your changes:

1. **Test functionality**
   - Verify your changes work as expected
   - Test edge cases and error conditions
   - Check different screen sizes (mobile, tablet, desktop)

2. **Test performance**
   - Ensure no significant performance degradation
   - Check database query efficiency
   - Verify memory usage

3. **Cross-browser testing**
   - Test in Chrome, Firefox, Safari, Edge
   - Verify mobile browser compatibility

4. **Database testing**
   ```bash
   # Test with clean database
   mysql -u root -p getthis_world < sql/create_database.sql
   ```

### 📝 Documentation

When contributing:
- Update relevant documentation (README.md, INSTALL.md)
- Add inline comments for complex logic
- Update API documentation if applicable
- Include examples in your documentation

### 🎯 Pull Request Process

1. **Before submitting:**
   - Rebase your branch on the latest main branch
   - Ensure all tests pass
   - Check for any merge conflicts

2. **Pull request template:**
   ```markdown
   ## Description
   Brief description of changes

   ## Type of Change
   - [ ] Bug fix
   - [ ] New feature
   - [ ] Documentation update
   - [ ] Performance improvement
   - [ ] Code refactoring

   ## Testing
   - [ ] Local testing completed
   - [ ] Cross-browser testing done
   - [ ] Mobile testing completed

   ## Screenshots (if applicable)
   [Add screenshots here]

   ## Checklist
   - [ ] Code follows project standards
   - [ ] Self-review completed
   - [ ] Documentation updated
   - [ ] No breaking changes
   ```

3. **After submitting:**
   - Respond to feedback promptly
   - Make requested changes in the same branch
   - Keep the pull request updated

### 🎨 Design Guidelines

**Visual Design:**
- Follow the existing glassmorphism design system
- Use the established color palette
- Maintain consistent spacing and typography
- Ensure accessibility (contrast ratios, focus states)

**User Experience:**
- Keep interactions intuitive and consistent
- Provide appropriate feedback for user actions
- Consider loading states and error handling
- Test usability with different user scenarios

**Performance:**
- Optimize images and assets
- Minimize HTTP requests
- Use efficient database queries
- Consider caching strategies

### 🌍 Internationalization

When adding new features:
- Use language keys instead of hardcoded text
- Consider right-to-left (RTL) language support
- Ensure date/time formatting is localizable
- Test with different character sets

### 🔒 Security Considerations

**Always consider security:**
- Validate all user input
- Use prepared statements for database queries
- Sanitize output to prevent XSS
- Implement proper authentication/authorization
- Follow OWASP security guidelines

**Security checklist:**
- [ ] Input validation implemented
- [ ] SQL injection prevention
- [ ] XSS prevention
- [ ] CSRF protection
- [ ] Secure session handling

### 📊 Performance Guidelines

**Database:**
- Use indexes appropriately
- Avoid N+1 query problems
- Implement query caching where beneficial
- Monitor slow query logs

**Frontend:**
- Minimize JavaScript bundle size
- Optimize images and assets
- Use lazy loading for non-critical content
- Implement efficient caching strategies

**Backend:**
- Use opcode caching (OPcache)
- Implement application-level caching
- Monitor memory usage
- Profile critical code paths

### 🚀 Release Process

**For maintainers:**

1. **Version numbering:** Follow [Semantic Versioning](https://semver.org/)
   - `MAJOR.MINOR.PATCH` (e.g., 1.2.3)
   - Major: Breaking changes
   - Minor: New features (backward compatible)
   - Patch: Bug fixes (backward compatible)

2. **Release checklist:**
   - [ ] All tests pass
   - [ ] Documentation updated
   - [ ] CHANGELOG.md updated
   - [ ] Database migrations tested
   - [ ] Performance impact assessed
   - [ ] Security review completed

### 📞 Getting Help

**Need help with contribution?**
- 📧 Email: [coleman.ryan@gmail.com](mailto:coleman.ryan@gmail.com)
- 🐛 Issues: [GitHub Issues](https://github.com/your-username/getthis-world/issues)
- 💬 Discussions: [GitHub Discussions](https://github.com/your-username/getthis-world/discussions)

### 🎉 Recognition

Contributors will be:
- Added to the contributors list in README.md
- Mentioned in release notes for significant contributions
- Invited to become maintainers for consistent, high-quality contributions

### 📋 Contributor License Agreement

By contributing to GetThis.World, you agree that:
- Your contributions will be licensed under the same MIT license
- You have the right to submit the contributions
- Your contributions are your original creation or you have sufficient rights

---

## 🙏 Thank You!

Every contribution, no matter how small, helps make GetThis.World better for entrepreneurs around the world. We appreciate your time and effort!

**Happy coding! 🌍✨**

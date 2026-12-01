# Version History

### Version 2.1
- Require PHP 8.3
- Add optional link expiry (`expires_in` on create) - expired links are ignored everywhere
- Clear all existing links and activity
- Fix users being able to delete another user's link
- Scope activity filter to the user's own links, 404 for unknown links
- Add rate limiting to create and redirect
- Consistent error responses
- Add GitHub CI and expiry tests
- Security updates to dependencies
- Fix homepage logo and background image

### Version 2.0
- Update to PHP8
- remove unique() on short_code
- code improvements

### Version 1.0
- Change to Basic Auth
- Add Soft deleted to Models




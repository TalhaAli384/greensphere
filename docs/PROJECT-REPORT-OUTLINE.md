# University project report outline

1. **Title page, declaration, acknowledgements**
2. **Abstract** (about 200 words): the problem, the solution, the method, the result
3. **Introduction**: background, problem statement, objectives, scope, target users
4. **Existing systems**: compare three reporting or volunteering platforms and state the gap
5. **Requirements**
   - Functional requirements for each role (see the roles table in `ARCHITECTURE.md`)
   - Non-functional requirements: security, privacy, responsiveness, accessibility, performance
   - Use case diagram and two or three detailed use cases
6. **Design**: request flow, ER diagram, data dictionary (from `greensphere_db.sql`), report workflow, interface design
7. **Implementation**: tools, folder structure, and short code extracts for
   - joining a campaign safely when places are limited (`actions/campaign-join.php`)
   - points that cannot be claimed twice (`award()` in `includes/domain.php`)
   - image validation and removal of photo metadata (`upload_image()`)
   - hiding exact locations (`blur()` and `can_see_private()`)
8. **Testing**: method, results from `TESTING.md`, screenshots
9. **Results and discussion**: objectives met, limitations
10. **Future work**: email delivery, languages, mobile app, duplicate-report detection, comments on reports
11. **Conclusion, references, appendices** (installation guide, SQL script)

## Suggested viva demonstration (10 minutes)

1. Homepage, then the map with filters.
2. Sign in as the regular user and submit a report with a photo.
3. In a second browser, sign in as moderator: review it, then assign it to Green Horizon Trust.
4. Sign in as the organization, start work and resolve it with a note.
5. Return to the user: the notification, status history and 20 new points.
6. As administrator: analytics with a date filter, then users and categories.

## Questions to prepare for

- How do you prevent SQL injection, XSS and CSRF?
- What happens if two people take the last campaign place together?
- Why are coordinates rounded for the public?
- Why is a deleted user's report kept?
- How are uploaded files checked, and why is the file extension not trusted?

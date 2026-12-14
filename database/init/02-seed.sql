-- Demo data. All people, companies and figures are fictional.
--
-- Demo logins (shown on the login page):
--   admin@test.com       / AdminPass123!
--   manager@test.com     / ManagerPass123!     (Maria Santos – manages 4 projects)
--   freelancer@test.com  / FreelancerPass123!  (Jordan Reyes – works on 3 projects)
--   client@test.com      / ClientPass123!      (Alex Cruz, Northwind Studio – owns 3 projects)
-- Supporting accounts use the password FreelancerPass123!.
--
-- Profile IDs are set equal to user IDs to keep the data easy to read; the
-- API resolves profiles through users.user_id, so this is not required.

SET NAMES utf8mb4;

SET @pw_admin   = '$2y$10$j4EzvYES4LqvyG10nACf9OJ1zB/xvIABIdF2KX42DmCJbvy4o2bPy';
SET @pw_manager = '$2y$10$40MX54Msgtc0hi4jt48.x.mL46QmeOGRhTdCPjl1Xj604yOQK5YTK';
SET @pw_free    = '$2y$10$FosZcfKXB.PSBDzzLMClTOKfkQwt0cu/ReVVQA8tIvP6IaMocLj4G';
SET @pw_client  = '$2y$10$uvxLNHhW8dkGwcmqMIykHuiQ2mvfcxHqif3iNs39ql/HWR5CAFapC';

INSERT INTO users (user_id, role, is_verified, is_active, email, password_hash, date_registered, last_login) VALUES
 (1,  'admin',      TRUE, TRUE, 'admin@test.com',               @pw_admin,   NOW() - INTERVAL 120 DAY, NOW() - INTERVAL 1 HOUR),
 (2,  'manager',    TRUE, TRUE, 'manager@test.com',             @pw_manager, NOW() - INTERVAL 110 DAY, NOW() - INTERVAL 3 HOUR),
 (3,  'freelancer', TRUE, TRUE, 'freelancer@test.com',          @pw_free,    NOW() - INTERVAL 100 DAY, NOW() - INTERVAL 30 MINUTE),
 (4,  'client',     TRUE, TRUE, 'client@test.com',              @pw_client,  NOW() - INTERVAL 90 DAY,  NOW() - INTERVAL 1 DAY),
 (5,  'manager',    TRUE, TRUE, 'daniel.kim@sidekick.test',     @pw_free,    NOW() - INTERVAL 105 DAY, NOW() - INTERVAL 5 HOUR),
 (6,  'freelancer', TRUE, TRUE, 'priya.nair@sidekick.test',     @pw_free,    NOW() - INTERVAL 95 DAY,  NOW() - INTERVAL 2 HOUR),
 (7,  'freelancer', TRUE, TRUE, 'leo.martins@sidekick.test',    @pw_free,    NOW() - INTERVAL 80 DAY,  NOW() - INTERVAL 2 DAY),
 (8,  'freelancer', TRUE, TRUE, 'sofia.lindqvist@sidekick.test',@pw_free,    NOW() - INTERVAL 70 DAY,  NOW() - INTERVAL 6 HOUR),
 (9,  'client',     TRUE, TRUE, 'grace.tan@bluepeak.test',      @pw_free,    NOW() - INTERVAL 75 DAY,  NOW() - INTERVAL 3 DAY),
 (10, 'client',     TRUE, TRUE, 'omar.haddad@orbitlabs.test',   @pw_free,    NOW() - INTERVAL 60 DAY,  NOW() - INTERVAL 4 DAY);

INSERT INTO project_manager (manager_id, user_id, first_name, last_name) VALUES
 (2, 2, 'Maria', 'Santos'),
 (5, 5, 'Daniel', 'Kim');

INSERT INTO freelancers (freelancer_id, user_id, first_name, last_name, skills, hourly_rate) VALUES
 (3, 3, 'Jordan', 'Reyes',     'UI Design, Front-end, Tailwind', 35.00),
 (6, 6, 'Priya',  'Nair',      'Back-end, PHP, MySQL',           42.00),
 (7, 7, 'Leo',    'Martins',   'Mobile, Flutter, UI Kits',       38.00),
 (8, 8, 'Sofia',  'Lindqvist', 'Copywriting, SEO, Brand',        30.00);

INSERT INTO client (client_id, user_id, first_name, last_name, company_name, email) VALUES
 (4,  4,  'Alex',  'Cruz',   'Northwind Studio', 'client@test.com'),
 (9,  9,  'Grace', 'Tan',    'Bluepeak Coffee',  'grace.tan@bluepeak.test'),
 (10, 10, 'Omar',  'Haddad', 'Orbit Labs',       'omar.haddad@orbitlabs.test');

-- Projects. freelancer_id is the lead freelancer; others join through tasks.
INSERT INTO project (project_id, project_name, description, client_id, manager_id, freelancer_id, status, priority, budget, start_date, end_date, date_created) VALUES
 (1, 'Company Website Redesign', 'Modern redesign of the Northwind marketing site with a new CMS.',      4,  2, 3, 'active',    'high',    8500.00, CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 25 DAY, NOW() - INTERVAL 22 DAY),
 (2, 'Mobile App UI Kit',        'Design system and component library for the iOS and Android apps.',  4,  2, 7, 'active',    'medium',  5200.00, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 40 DAY, NOW() - INTERVAL 12 DAY),
 (3, 'Brand Guidelines',         'Logo usage, colour, typography and tone-of-voice rules.',            4,  5, 8, 'pending',   'low',     1800.00, CURDATE() + INTERVAL 5 DAY,  CURDATE() + INTERVAL 30 DAY, NOW() - INTERVAL 4 DAY),
 (4, 'Analytics Dashboard',      'Internal KPI dashboard for the Orbit Labs leadership team.',         10, 2, 6, 'completed', 'medium',  6400.00, CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 5 DAY,  NOW() - INTERVAL 62 DAY),
 (5, 'Online Ordering System',   'Menu, checkout and order tracking for Bluepeak''s six cafés.',       9,  5, 6, 'active',    'high',   12000.00, CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 35 DAY, NOW() - INTERVAL 16 DAY),
 (6, 'Loyalty App',              'Points and rewards app, paused until ordering goes live.',           9,  5, 7, 'on_hold',   'medium',  9000.00, CURDATE() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 70 DAY, NOW() - INTERVAL 8 DAY),
 (7, 'Investor Pitch Site',      'One-page site and deck for the Orbit Labs seed round.',              10, 2, 3, 'active',    'medium',  4200.00, CURDATE() - INTERVAL 8 DAY,  CURDATE() + INTERVAL 12 DAY, NOW() - INTERVAL 9 DAY),
 (8, 'SEO Content Sprint',       'Keyword research and twelve long-form articles.',                    9,  5, 8, 'completed', 'low',     2500.00, CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 10 DAY, NOW() - INTERVAL 46 DAY);

-- Tasks (created_by = the project's manager user id).
INSERT INTO task (task_id, project_id, client_id, freelancer_id, meeting_title, agenda, status, priority, scheduled_date, meeting_type, platform, created_by, created_at, updated_at) VALUES
 (1,  1, 4,  3, 'Kickoff call',               'Scope, timeline, access',          'completed',   'high',   NOW() - INTERVAL 18 DAY, 'meeting', 'Google Meet', 2, NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 18 DAY),
 (2,  1, 4,  3, 'Visual design system',       'Colour, type, spacing tokens',     'completed',   'high',   NOW() - INTERVAL 6 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 17 DAY, NOW() - INTERVAL 6 DAY),
 (3,  1, 4,  3, 'Homepage wireframes',        'Low-fi layout review',             'in_progress', 'high',   NOW() + INTERVAL 1 DAY,  'review',  'Zoom',        2, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 1 DAY),
 (4,  1, 4,  8, 'Content migration',          'Move 40 pages to the new CMS',     'pending',     'medium', NOW() + INTERVAL 7 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 9 DAY,  NOW() - INTERVAL 9 DAY),
 (5,  1, 4,  3, 'QA and launch checklist',    NULL,                               'pending',     'medium', NOW() + INTERVAL 20 DAY, NULL,      NULL,          2, NOW() - INTERVAL 5 DAY,  NOW() - INTERVAL 5 DAY),
 (6,  2, 4,  7, 'Component inventory',        'Buttons, inputs, cards',           'in_progress', 'medium', NOW() + INTERVAL 3 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 9 DAY,  NOW() - INTERVAL 2 DAY),
 (7,  2, 4,  3, 'Icon set',                   '48 icons, SVG sprite',             'completed',   'low',    NOW() - INTERVAL 4 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 8 DAY,  NOW() - INTERVAL 4 DAY),
 (8,  2, 4,  3, 'Design review with client',  'Walk through v1 of the kit',       'pending',     'medium', NOW() + INTERVAL 10 DAY, 'meeting', 'Zoom',        2, NOW() - INTERVAL 6 DAY,  NOW() - INTERVAL 6 DAY),
 (9,  2, 4,  7, 'Dark mode tokens',           NULL,                               'on_hold',     'low',    NOW() + INTERVAL 14 DAY, NULL,      NULL,          2, NOW() - INTERVAL 6 DAY,  NOW() - INTERVAL 3 DAY),
 (10, 3, 4,  8, 'Brand workshop',             'Values, audience, personality',    'pending',     'medium', NOW() + INTERVAL 6 DAY,  'meeting', 'Google Meet', 5, NOW() - INTERVAL 4 DAY,  NOW() - INTERVAL 4 DAY),
 (11, 3, 4,  8, 'Moodboard',                  NULL,                               'pending',     'low',    NOW() + INTERVAL 9 DAY,  NULL,      NULL,          5, NOW() - INTERVAL 3 DAY,  NOW() - INTERVAL 3 DAY),
 (12, 4, 10, 6, 'Data model',                 NULL,                               'completed',   'high',   NOW() - INTERVAL 40 DAY, NULL,      NULL,          2, NOW() - INTERVAL 58 DAY, NOW() - INTERVAL 40 DAY),
 (13, 4, 10, 6, 'KPI charts',                 NULL,                               'completed',   'medium', NOW() - INTERVAL 20 DAY, NULL,      NULL,          2, NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 20 DAY),
 (14, 4, 10, 6, 'Handover session',           'Docs and admin training',          'completed',   'medium', NOW() - INTERVAL 6 DAY,  'meeting', 'Teams',       2, NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 6 DAY),
 (15, 5, 9,  6, 'Menu API',                   'CRUD for items and modifiers',     'in_progress', 'high',   NOW() + INTERVAL 2 DAY,  NULL,      NULL,          5, NOW() - INTERVAL 14 DAY, NOW() - INTERVAL 1 DAY),
 (16, 5, 9,  7, 'Checkout flow',              'Cart, tips, pickup time',          'in_progress', 'high',   NOW() + INTERVAL 4 DAY,  NULL,      NULL,          5, NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 2 DAY),
 (17, 5, 9,  6, 'Payment gateway',            NULL,                               'pending',     'high',   NOW() + INTERVAL 12 DAY, NULL,      NULL,          5, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY),
 (18, 5, 9,  7, 'Order tracking screen',      NULL,                               'pending',     'medium', NOW() + INTERVAL 15 DAY, NULL,      NULL,          5, NOW() - INTERVAL 7 DAY,  NOW() - INTERVAL 7 DAY),
 (19, 5, 9,  6, 'Stakeholder demo',           'Show the menu admin to Grace',     'pending',     'medium', NOW() - INTERVAL 2 DAY,  'meeting', 'Zoom',        5, NOW() - INTERVAL 9 DAY,  NOW() - INTERVAL 9 DAY),
 (20, 6, 9,  7, 'Rewards rules spec',         NULL,                               'on_hold',     'medium', NOW() + INTERVAL 20 DAY, NULL,      NULL,          5, NOW() - INTERVAL 7 DAY,  NOW() - INTERVAL 5 DAY),
 (21, 7, 10, 8, 'Landing page copy',          NULL,                               'completed',   'medium', NOW() - INTERVAL 3 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 8 DAY,  NOW() - INTERVAL 3 DAY),
 (22, 7, 10, 3, 'Pitch site build',           'Single page, Tailwind',            'in_progress', 'high',   NOW() + INTERVAL 5 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 7 DAY,  NOW() - INTERVAL 1 DAY),
 (23, 7, 10, 6, 'Analytics and forms setup',  NULL,                               'pending',     'low',    NOW() + INTERVAL 9 DAY,  NULL,      NULL,          2, NOW() - INTERVAL 6 DAY,  NOW() - INTERVAL 6 DAY),
 (24, 7, 10, 3, 'Investor deck review',       'Final pass with Omar',             'pending',     'high',   NOW() - INTERVAL 1 DAY,  'meeting', 'Google Meet', 2, NOW() - INTERVAL 5 DAY,  NOW() - INTERVAL 5 DAY),
 (25, 8, 9,  8, 'Keyword research',           NULL,                               'completed',   'medium', NOW() - INTERVAL 30 DAY, NULL,      NULL,          5, NOW() - INTERVAL 44 DAY, NOW() - INTERVAL 30 DAY),
 (26, 8, 9,  8, 'Twelve long-form articles',  NULL,                               'completed',   'low',    NOW() - INTERVAL 12 DAY, NULL,      NULL,          5, NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 12 DAY);

-- Time logs (hours drive "hours this week", "hours logged" and earnings).
INSERT INTO time_log (task_id, freelancer_id, start_time, end_time, hours, description) VALUES
 (3,  3, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY + INTERVAL 4 HOUR,  4.00, 'Wireframes: home and services'),
 (3,  3, NOW() - INTERVAL 2 DAY,  NOW() - INTERVAL 2 DAY + INTERVAL 3 HOUR,  3.00, 'Wireframes: navigation'),
 (22, 3, NOW() - INTERVAL 3 DAY,  NOW() - INTERVAL 3 DAY + INTERVAL 5 HOUR,  5.00, 'Pitch site layout'),
 (22, 3, NOW() - INTERVAL 4 HOUR, NOW() - INTERVAL 1 HOUR,                   3.00, 'Pitch site sections'),
 (2,  3, NOW() - INTERVAL 8 DAY,  NOW() - INTERVAL 8 DAY + INTERVAL 6 HOUR,  6.00, 'Design tokens'),
 (2,  3, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY + INTERVAL 7 HOUR, 7.00, 'Type scale and colour'),
 (7,  3, NOW() - INTERVAL 5 DAY,  NOW() - INTERVAL 5 DAY + INTERVAL 5 HOUR,  5.00, 'Icon set'),
 (1,  3, NOW() - INTERVAL 18 DAY, NOW() - INTERVAL 18 DAY + INTERVAL 1 HOUR, 1.00, 'Kickoff'),
 (15, 6, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY + INTERVAL 6 HOUR,  6.00, 'Menu endpoints'),
 (15, 6, NOW() - INTERVAL 2 DAY,  NOW() - INTERVAL 2 DAY + INTERVAL 5 HOUR,  5.00, 'Modifiers'),
 (12, 6, NOW() - INTERVAL 41 DAY, NOW() - INTERVAL 41 DAY + INTERVAL 8 HOUR, 8.00, 'Schema'),
 (13, 6, NOW() - INTERVAL 21 DAY, NOW() - INTERVAL 21 DAY + INTERVAL 9 HOUR, 9.00, 'Charts'),
 (14, 6, NOW() - INTERVAL 6 DAY,  NOW() - INTERVAL 6 DAY + INTERVAL 2 HOUR,  2.00, 'Handover'),
 (6,  7, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY + INTERVAL 7 HOUR,  7.00, 'Inventory audit'),
 (16, 7, NOW() - INTERVAL 2 DAY,  NOW() - INTERVAL 2 DAY + INTERVAL 6 HOUR,  6.00, 'Cart screens'),
 (16, 7, NOW() - INTERVAL 3 DAY,  NOW() - INTERVAL 3 DAY + INTERVAL 4 HOUR,  4.00, 'Pickup time picker'),
 (21, 8, NOW() - INTERVAL 4 DAY,  NOW() - INTERVAL 4 DAY + INTERVAL 5 HOUR,  5.00, 'Pitch copy'),
 (25, 8, NOW() - INTERVAL 31 DAY, NOW() - INTERVAL 31 DAY + INTERVAL 6 HOUR, 6.00, 'Keyword clusters'),
 (26, 8, NOW() - INTERVAL 13 DAY, NOW() - INTERVAL 13 DAY + INTERVAL 20 HOUR, 20.00, 'Articles'),
 (10, 8, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY + INTERVAL 2 HOUR,  2.00, 'Workshop prep');

INSERT INTO invoice (invoice_id, invoice_number, project_id, client_id, amount, status, issue_date, due_date) VALUES
 (1, 'INV-2026-0001', 4, 10, 6400.00, 'paid',    CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 0 DAY),
 (2, 'INV-2026-0002', 1, 4,  4250.00, 'paid',    CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 15 DAY),
 (3, 'INV-2026-0003', 1, 4,  2125.00, 'pending', CURDATE() - INTERVAL 2 DAY,  CURDATE() + INTERVAL 28 DAY),
 (4, 'INV-2026-0004', 2, 4,  2600.00, 'overdue', CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 10 DAY),
 (5, 'INV-2026-0005', 5, 9,  6000.00, 'paid',    CURDATE() - INTERVAL 14 DAY, CURDATE() + INTERVAL 16 DAY),
 (6, 'INV-2026-0006', 5, 9,  3000.00, 'pending', CURDATE() - INTERVAL 1 DAY,  CURDATE() + INTERVAL 29 DAY),
 (7, 'INV-2026-0007', 8, 9,  2500.00, 'paid',    CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 20 DAY),
 (8, 'INV-2026-0008', 7, 10, 2100.00, 'pending', CURDATE() - INTERVAL 3 DAY,  CURDATE() + INTERVAL 27 DAY);

INSERT INTO payment (invoice_id, amount, method, paid_at) VALUES
 (1, 6400.00, 'bank_transfer', NOW() - INTERVAL 25 DAY),
 (2, 4250.00, 'card',          NOW() - INTERVAL 12 DAY),
 (5, 6000.00, 'bank_transfer', NOW() - INTERVAL 9 DAY),
 (7, 2500.00, 'card',          NOW() - INTERVAL 8 DAY);

INSERT INTO activity (user_id, project_id, action, subject, created_at) VALUES
 (3,  1, 'moved to In progress', 'Homepage wireframes',       NOW() - INTERVAL 50 MINUTE),
 (3,  7, 'logged 3h on',         'Pitch site build',          NOW() - INTERVAL 2 HOUR),
 (6,  5, 'logged 6h on',         'Menu API',                  NOW() - INTERVAL 5 HOUR),
 (4,  1, 'left feedback on',     'Company Website Redesign',  NOW() - INTERVAL 8 HOUR),
 (2,  7, 'created',              'Investor deck review',      NOW() - INTERVAL 1 DAY),
 (7,  5, 'moved to In progress', 'Checkout flow',             NOW() - INTERVAL 1 DAY - INTERVAL 3 HOUR),
 (5,  3, 'created',              'Moodboard',                 NOW() - INTERVAL 2 DAY),
 (9,  5, 'paid invoice',         'INV-2026-0005',             NOW() - INTERVAL 2 DAY - INTERVAL 4 HOUR),
 (8,  7, 'completed',            'Landing page copy',         NOW() - INTERVAL 3 DAY),
 (3,  2, 'completed',            'Icon set',                  NOW() - INTERVAL 4 DAY),
 (5,  6, 'put on hold',          'Loyalty App',               NOW() - INTERVAL 5 DAY),
 (6,  4, 'completed',            'Handover session',          NOW() - INTERVAL 6 DAY),
 (3,  1, 'completed',            'Visual design system',      NOW() - INTERVAL 6 DAY - INTERVAL 2 HOUR),
 (10, 4, 'approved',             'Analytics Dashboard',       NOW() - INTERVAL 5 DAY);

INSERT INTO notification (user_id, message, is_read, created_at) VALUES
 (1, 'Invoice INV-2026-0004 for Northwind Studio is 10 days overdue.', FALSE, NOW() - INTERVAL 3 HOUR),
 (1, 'Daniel Kim put Loyalty App on hold.',                           TRUE,  NOW() - INTERVAL 5 DAY),
 (2, 'Jordan Reyes moved Homepage wireframes to In progress.',        FALSE, NOW() - INTERVAL 50 MINUTE),
 (2, 'Investor deck review is overdue.',                              FALSE, NOW() - INTERVAL 4 HOUR),
 (2, 'Alex Cruz left feedback on Company Website Redesign.',          TRUE,  NOW() - INTERVAL 8 HOUR),
 (3, 'Homepage wireframes is due tomorrow.',                          FALSE, NOW() - INTERVAL 2 HOUR),
 (3, 'Maria Santos assigned you Investor deck review.',               FALSE, NOW() - INTERVAL 1 DAY),
 (4, 'Invoice INV-2026-0003 (USD 2,125) is ready.',                   FALSE, NOW() - INTERVAL 2 DAY),
 (4, 'Invoice INV-2026-0004 is overdue.',                             FALSE, NOW() - INTERVAL 1 DAY),
 (5, 'Stakeholder demo is overdue.',                                  FALSE, NOW() - INTERVAL 6 HOUR);

INSERT INTO note (user_id, project_id, title, content, created_at) VALUES
 (1, NULL, 'Quarterly review agenda', 'Topics\n- Utilisation across all managers\n- Overdue invoices (Northwind)\n- Onboarding two more freelancers\n\nOwner: Admin', NOW() - INTERVAL 2 DAY),
 (1, NULL, 'Access policy', 'Managers can edit only the projects they manage.\nClients see their own projects, read-only.\nFreelancers move only the tasks assigned to them.', NOW() - INTERVAL 9 DAY),
 (2, 1, 'Website redesign – scope', 'In scope\n- 8 page templates\n- CMS migration\n- Accessibility pass (WCAG AA)\n\nOut of scope\n- Blog rewrite', NOW() - INTERVAL 1 DAY),
 (2, 7, 'Pitch site – investor feedback', '- Lead with traction numbers\n- Shorter hero copy\n- Add team section before pricing', NOW() - INTERVAL 4 DAY),
 (2, NULL, 'Team capacity', 'Jordan: ~25h/week\nLeo: full time on UI kit until Jan\nPriya: available after the dashboard handover', NOW() - INTERVAL 6 DAY),
 (5, 5, 'Ordering system – risks', '1. Payment gateway sandbox approval\n2. Menu API rate limits\n3. Holiday traffic peak', NOW() - INTERVAL 2 DAY),
 (5, NULL, 'Bluepeak weekly sync', 'Every Tuesday 10:00\nAttendees: Grace, Priya, Leo, Daniel', NOW() - INTERVAL 8 DAY),
 (3, 1, 'Homepage wireframe notes', 'Hero: single CTA, no carousel\nNav: 5 items max\nFooter: contact + social only', NOW() - INTERVAL 1 DAY),
 (3, NULL, 'My weekly plan', 'Mon–Tue: wireframes\nWed: client review prep\nThu–Fri: pitch site build', NOW() - INTERVAL 3 DAY),
 (3, 2, 'Icon set conventions', '24px grid, 1.5px stroke, rounded joins.\nExport as SVG sprite.', NOW() - INTERVAL 7 DAY),
 (4, 1, 'Feedback for the design team', '- Love the new colour palette\n- Please keep the old product photos\n- Can we launch before the trade show?', NOW() - INTERVAL 2 DAY),
 (4, NULL, 'Budget questions', 'Ask Maria whether the UI kit invoice can be split into two payments.', NOW() - INTERVAL 5 DAY);

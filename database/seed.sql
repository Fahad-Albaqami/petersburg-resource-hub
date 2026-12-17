-- Sample listings so the site is not empty on first run.
-- Real organizations, with details looked up in December 2026. Check them before relying on them.
INSERT INTO resources (title, description, category, url, phone, image, updated_at) VALUES
('2-1-1 Virginia', 'Free, confidential help finding housing, food, health care and other services near you. Open 24 hours a day, every day.', 'housing', 'https://211virginia.org', '211', NULL, '2026-12-17 00:00:00'),
('Commonwealth Catholic Charities', 'Runs emergency food and shelter help for people in Petersburg. Contact them to ask what is available now.', 'housing', 'https://www.cccofva.org', NULL, NULL, '2026-12-17 00:00:00'),
('CommonHelp', 'Apply online for Virginia benefits with one application: food (SNAP), Medicaid, cash help (TANF), energy bills and child care.', 'money', 'https://commonhelp.virginia.gov', '1-855-635-4370', NULL, '2026-12-17 00:00:00'),
('Petersburg Department of Social Services', 'The local office for SNAP, Medicaid and TANF. Call to ask how to apply or to have an application mailed to you.', 'money', 'https://petersburgva.gov/517/Benefit-Programs', '804-861-4720', NULL, '2026-12-17 00:00:00'),
('Feed More', 'Central Virginia''s main food bank. Works with local pantries and can help you find one nearby.', 'food', 'https://feedmore.org', NULL, NULL, '2026-12-17 00:00:00'),
('Hope Center food pantry', 'Food pantry at 827 Commerce Street for low-income families who live in Petersburg.', 'food', 'https://search.211virginia.org/search/f1c763ff-8d1b-5feb-97b1-be8fb3dbbc17', NULL, NULL, '2026-12-17 00:00:00'),
('Crater Health District', 'The public health departments for Petersburg, Hopewell, Emporia and nearby counties.', 'health', 'https://www.vdh.virginia.gov/crater/', NULL, NULL, '2026-12-17 00:00:00'),
('Virginia Career Works', 'Find your nearest career center for help with job searches and training.', 'work', 'https://virginiacareerworks.com/find-your-career-center/', NULL, NULL, '2026-12-17 00:00:00'),
('Pathways', 'Petersburg nonprofit working on education, jobs, health and neighborhood renewal.', 'work', 'https://www.pathways-va.org', NULL, NULL, '2026-12-17 00:00:00'),
('Volunteer with Feed More', 'Give your time to the food bank that supplies pantries across Central Virginia.', 'volunteer', 'https://feedmore.org', NULL, NULL, '2026-12-17 00:00:00');

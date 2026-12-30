-- ICP (TDW 2026-2027) : demo data (import after schema.sql)
-- NOTE: call dates are ILLUSTRATIVE, they are not the real dates of the programmes.
-- Demo accounts (all approved): admin/admin, user/user, manager/manager, ministry/ministry.
-- Other holders use the password "user"; manager "m.oran" uses the password "manager".
-- Personal account: ramiots / ramiots (holder, ESI).
-- Pending registrations: y.saidi (USTHB) and n.kaci (ESI); refused: f.lounis (USTHB). Password "user".

USE TDW;
SET NAMES utf8mb4;

INSERT INTO roles (id, code, label) VALUES
(1, 'holder',   'Project holder'),
(2, 'manager',  'Institution manager'),
(3, 'ministry', 'Ministry'),
(4, 'admin',    'Administrator');

INSERT INTO regions (id, name) VALUES
(1, 'Centre'), (2, 'East'), (3, 'West'), (4, 'South');

INSERT INTO institutions (id, name, acronym, type, wilaya, region_id, validation_mode) VALUES
(1, 'University of Science and Technology Houari Boumediene', 'USTHB', 'university', 'Algiers',     1, 'before_submission'),
(2, 'National Higher School of Computer Science',            'ESI',   'school',     'Algiers',     1, 'none'),
(3, 'Constantine 1 University Frères Mentouri',              'UFMC1', 'university', 'Constantine', 2, 'none'),
(4, 'University of Oran 1 Ahmed Ben Bella',                  'UO1',   'university', 'Oran',        3, 'after_declaration'),
(5, 'Kasdi Merbah University of Ouargla',                    'UKMO',  'university', 'Ouargla',     4, 'none');

INSERT INTO users (id, username, email, password_hash, first_name, last_name, role_id, institution_id, approval_status, approved_at, is_active, created_at) VALUES
(1, 'admin',    'admin@tdw.dz',           '$2y$12$N4DgOywipktzvADzzm5iFu4JGk0x.fHtnJ3F5bw8cosMngBPZuYhq', 'Platform', 'Administrator', 4, NULL, 'approved', '2026-09-01 08:00:00', 1, '2026-09-01 08:00:00'),
(2, 'user',     'a.benali@usthb.dz',      '$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Amina',  'Benali',   1, 1, 'approved', '2026-09-02 09:00:00', 1, '2026-09-02 09:00:00'),
(3, 'manager',  'manager@usthb.dz',       '$2y$12$98k/OqVfqp9zI1UPs2UFbuLWRQ5nfV7re7LBQZokExLqWlLHEIaS6', 'Nadir',  'Hamidi',   2, 1, 'approved', '2026-09-02 09:30:00', 1, '2026-09-02 09:30:00'),
(4, 'ministry', 'coop@mesrs.dz',          '$2y$12$xIr2QerEQpNUwDnn51X6POb5kUPL4UCLwdP8sGyP2pH2ag76H/8tq', 'Cooperation', 'Directorate', 3, NULL, 'approved', '2026-09-03 10:00:00', 1, '2026-09-03 10:00:00'),
(5, 'k.haddad', 'k.haddad@umc.dz',         '$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Karim',  'Haddad',   1, 3, 'approved', '2026-09-10 10:00:00', 1, '2026-09-10 10:00:00'),
(6, 's.meziane','s.meziane@univ-oran1.dz','$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Sarah',  'Meziane',  1, 4, 'approved', '2026-09-11 11:00:00', 1, '2026-09-11 11:00:00'),
(7, 'a.bouzid', 'a.bouzid@esi.dz',        '$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Anis',   'Bouzid',   1, 2, 'approved', '2026-09-12 11:30:00', 1, '2026-09-12 11:30:00'),
(8, 'r.cherif', 'r.cherif@univ-ouargla.dz','$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS','Rachid', 'Cherif',   1, 5, 'approved', '2026-09-13 12:00:00', 1, '2026-09-13 12:00:00'),
(9, 'm.oran',   'm.oran@univ-oran1.dz',   '$2y$12$98k/OqVfqp9zI1UPs2UFbuLWRQ5nfV7re7LBQZokExLqWlLHEIaS6', 'Leila',  'Belkacem', 2, 4, 'approved', '2026-09-11 12:00:00', 1, '2026-09-11 12:00:00'),
(10, 'ramiots', 'ramiots@esi.dz',         '$2y$12$K2S0dXg2FWy5emF1iyF00u0BVBBvgfkwcZzKdR5EptNwi1ia0iu4a', 'Rami',   'Otsmane',  1, 2, 'approved', '2026-09-14 09:00:00', 1, '2026-09-14 09:00:00'),
-- Registrations waiting for (or refused by) the manager of their institution. Password: "user".
(11, 'y.saidi',  'y.saidi@usthb.dz',       '$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Yacine', 'Saidi',    1, 1, 'pending',  NULL, 1, '2026-12-20 10:00:00'),
(12, 'n.kaci',   'n.kaci@esi.dz',          '$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Nesrine', 'Kaci',    1, 2, 'pending',  NULL, 1, '2026-12-21 14:30:00'),
(13, 'f.lounis', 'f.lounis@usthb.dz',      '$2y$12$8KopNhqf7SFImY1vnbARAeyRzsXVRaRe8HWvwLZp1/iPZ.oWhm6JS', 'Farid', 'Lounis',    1, 1, 'rejected', '2026-12-22 09:00:00', 1, '2026-12-19 08:00:00');

-- Who approved which registration (holders of USTHB and Oran 1 were approved by their manager;
-- the other seeded accounts were created directly, so approved_by stays NULL).
UPDATE users SET approved_by = 3 WHERE id IN (2, 13);
UPDATE users SET approved_by = 9 WHERE id = 6;

INSERT INTO project_types (id, code, name, budget_rule) VALUES
(1, 'research',    'Research',     'required'),
(2, 'cooperation', 'Cooperation',  'optional'),
(3, 'mobility',    'ICM Mobility', 'none'),
(4, 'training',    'Training',     'optional');

INSERT INTO programmes (id, acronym, name, funder, scope, website) VALUES
(1, 'Erasmus+ KA171', 'Erasmus+ International Credit Mobility (ICM)', 'European Commission', 'international', 'https://erasmus-plus.ec.europa.eu'),
(2, 'Erasmus+ CBHE',  'Erasmus+ Capacity Building in Higher Education', 'European Commission', 'international', 'https://erasmus-plus.ec.europa.eu'),
(3, 'PHC Tassili',    'Hubert Curien Partnership Tassili (Algeria-France)', 'MESRS / French Ministry for Europe and Foreign Affairs', 'international', NULL),
(4, 'PRIMA',          'Partnership for Research and Innovation in the Mediterranean Area', 'PRIMA Foundation', 'international', 'https://prima-med.org'),
(5, 'Horizon Europe', 'Horizon Europe, the EU research and innovation framework programme', 'European Commission', 'international', 'https://ec.europa.eu/info/research-and-innovation'),
(6, 'PRFU',           'University Training and Research Projects (PRFU)', 'DGRSDT', 'national', NULL);

INSERT INTO calls (id, programme_id, title, year, open_date, close_date, result_date) VALUES
(1, 1, 'Erasmus+ KA171 - 2026 call',   2026, '2025-11-15', '2026-02-26', '2026-06-30'),
(2, 2, 'Erasmus+ CBHE - 2027 call',    2027, '2026-11-01', '2027-02-10', '2027-07-15'),
(3, 3, 'PHC Tassili - 2027 call',      2027, '2026-12-01', '2027-03-15', '2027-09-30'),
(4, 4, 'PRIMA - 2027 call',            2027, '2026-11-15', '2027-02-28', '2027-08-31'),
(5, 5, 'Horizon Europe - 2027 call',   2027, '2026-12-10', '2027-04-15', '2027-10-01'),
(6, 6, 'PRFU - 2026 call',             2026, '2026-01-10', '2026-03-31', '2026-06-15'),
(7, 3, 'PHC Tassili - 2026 call',      2026, '2025-12-01', '2026-03-20', '2026-09-30'),
(8, 4, 'PRIMA - 2026 call',            2026, '2025-11-10', '2026-02-20', '2026-07-15');

INSERT INTO countries (id, iso2, name_fr, name_en, continent, lat, lng) VALUES
(1, 'ES', 'Espagne',   'Spain',    'Europe',        40.463667, -3.749220),
(2, 'SE', 'Suède',     'Sweden',   'Europe',        60.128161, 18.643501),
(3, 'FR', 'France',    'France',   'Europe',        46.227638,  2.213749),
(4, 'PT', 'Portugal',  'Portugal', 'Europe',        39.399872, -8.224454),
(5, 'TN', 'Tunisie',   'Tunisia',  'Africa',        33.886917,  9.537499),
(6, 'CA', 'Canada',    'Canada',   'North America', 56.130366, -106.346771);

INSERT INTO failure_reasons (id, code, label, category) VALUES
(1, 'ELIG',  'Ineligibility',                         'eligibility'),
(2, 'PARTN', 'Insufficient or missing partners',      'partners'),
(3, 'DEADL', 'Deadline missed',                       'deadline'),
(4, 'BUDG',  'Budget not justified',                  'budget'),
(5, 'SCIQ',  'Insufficient scientific quality',       'scientific_quality'),
(6, 'EVAL',  'Evaluation criteria not met',           'evaluation_criteria'),
(7, 'ADMIN', 'Incomplete administrative file',        'other'),
(8, 'OTHER', 'Other (explain in the comment)',        'other');

INSERT INTO support_need_types (id, code, label) VALUES
(1, 'PARTNER_SEARCH', 'Partner search'),
(2, 'PROPOSAL_WRITING', 'Proposal writing'),
(3, 'BUDGET_ESTIMATE', 'Budget estimate'),
(4, 'ADMIN_PROCEDURE', 'Administrative procedure'),
(5, 'LANGUAGE', 'Language support');

-- Partners: name_normalized = lower case, no accents (same rule as normalizeText() in PHP)
INSERT INTO partners (id, name, name_normalized, country_id, city, parent_organisation, partner_type, website, created_by) VALUES
(1, 'University of Granada',        'university of granada',        1, 'Granada',         NULL, 'university', 'https://www.ugr.es', 2),
(2, 'Lund University',              'lund university',              2, 'Lund',            NULL, 'university', 'https://www.lunduniversity.lu.se', 7),
(3, 'Paris-Saclay University',      'paris-saclay university',      3, 'Gif-sur-Yvette',  NULL, 'university', 'https://www.universite-paris-saclay.fr', 2),
(4, 'University of Porto',          'university of porto',          4, 'Porto',           NULL, 'university', 'https://www.up.pt', 6),
(5, 'University of Tunis El Manar', 'university of tunis el manar', 5, 'Tunis',           NULL, 'university', 'https://www.utm.rnu.tn', 5),
(6, 'Laval University',             'laval university',             6, 'Quebec City',     NULL, 'university', 'https://www.ulaval.ca', 2);

-- ---------------------------------------------------------------- projects (all 8 statuses)
-- Reference = P-<year of creation>-<id padded to 3>, as generated by the application.

INSERT INTO projects (id, reference, title, summary, project_type_id, scope, institution_id, holder_id, programme_id, call_id, status,
                      estimated_budget, currency, submission_date, external_reference, decision_date,
                      validation_status, validated_by, validated_at, created_by, created_at) VALUES
(1, 'P-2026-001', 'Smart irrigation for Saharan agriculture',
   'Idea: low-cost sensors and automated irrigation control for oasis palm groves. I am looking for European partners.',
   1, NULL, 5, 8, 4, NULL, 'intention', NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 8, '2026-11-20 10:15:00'),
(2, 'P-2026-002', 'Doctoral student mobility USTHB-Granada',
   'Exchange of doctoral students in computer science between USTHB and the University of Granada.',
   3, 'international', 1, 2, 1, NULL, 'draft', NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 2, '2026-11-25 09:40:00'),
(3, 'P-2026-003', 'AI for early detection of olive tree diseases',
   'Detection of olive tree diseases by computer vision on drone imagery.',
   1, 'international', 3, 5, 4, 4, 'preparation', 450000.00, 'EUR', NULL, NULL, NULL, 'not_required', NULL, NULL, 5, '2026-10-30 14:00:00'),
(4, 'P-2026-004', 'Cybersecurity curriculum with Lund University',
   'Co-design of a master''s curriculum in cybersecurity with Lund University.',
   4, 'international', 2, 7, 2, 2, 'submitted', 80000.00, 'EUR', '2026-12-05', 'EACEA-CBHE-2027-ESI-014', NULL, 'not_required', NULL, NULL, 7, '2026-12-05 16:20:00'),
(5, 'P-2026-005', 'Renewable microgrids for rural Algeria',
   'Design of hybrid solar-battery microgrids for isolated villages.',
   1, 'international', 1, 2, 3, 7, 'evaluation', 300000.00, 'EUR', '2026-03-10', 'PHC-TASSILI-26-0412', NULL, 'validated', 3, '2026-03-08 11:00:00', 2, '2026-01-12 09:00:00'),
(6, 'P-2026-006', 'Staff mobility Oran-Porto',
   'Mobility of teaching and research staff between the University of Oran 1 and the University of Porto.',
   3, 'international', 4, 6, 1, 1, 'accepted', NULL, NULL, '2026-02-20', 'KA171-2026-ORAN-PORTO', '2026-06-28', 'validated', 9, '2026-02-22 10:00:00', 6, '2026-01-08 08:30:00'),
(7, 'P-2026-007', 'Membranes for water desalination',
   'Development of low-cost membranes for brackish water desalination.',
   1, 'international', 3, 5, 4, 8, 'refused', 380000.00, 'EUR', '2026-02-18', 'PRIMA-2026-S2-221', '2026-07-10', 'not_required', NULL, NULL, 5, '2026-01-05 10:00:00'),
(8, 'P-2026-008', 'Digital humanities archive',
   'Digitisation and online publication of literary archives from western Algeria.',
   2, 'national', 4, 6, 6, 6, 'abandoned', NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 6, '2026-02-10 15:00:00'),
(9, 'P-2026-009', 'Joint master in data science',
   'Idea of a joint master''s degree with a foreign university. No partner found so far.',
   4, NULL, 2, 7, NULL, NULL, 'abandoned', NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 7, '2026-03-01 11:00:00');

-- History: one row per status change, consistent with each project's current status.
INSERT INTO project_status_history (project_id, from_status, to_status, changed_by, on_behalf, comment, changed_at) VALUES
(1, NULL,          'intention',   8, 0, NULL, '2026-11-20 10:15:00'),
(2, NULL,          'intention',   2, 0, NULL, '2026-11-25 09:40:00'),
(2, 'intention',   'draft',       2, 0, NULL, '2026-12-02 14:10:00'),
(3, NULL,          'draft',       5, 0, NULL, '2026-10-30 14:00:00'),
(3, 'draft',       'preparation', 5, 0, NULL, '2026-11-18 09:25:00'),
(4, NULL,          'submitted',   7, 0, 'Direct declaration', '2026-12-05 16:20:00'),
(5, NULL,          'intention',   2, 0, NULL, '2026-01-12 09:00:00'),
(5, 'intention',   'draft',       2, 0, NULL, '2026-01-20 10:00:00'),
(5, 'draft',       'preparation', 2, 0, NULL, '2026-02-05 15:30:00'),
(5, 'preparation', 'submitted',   2, 0, NULL, '2026-03-10 11:45:00'),
(5, 'submitted',   'evaluation',  2, 0, NULL, '2026-05-20 09:10:00'),
(6, NULL,          'draft',       6, 0, NULL, '2026-01-08 08:30:00'),
(6, 'draft',       'preparation', 6, 0, NULL, '2026-01-25 10:00:00'),
(6, 'preparation', 'submitted',   6, 0, NULL, '2026-02-20 13:00:00'),
(6, 'submitted',   'accepted',    6, 0, 'Result received by email', '2026-06-28 16:00:00'),
(7, NULL,          'intention',   5, 0, NULL, '2026-01-05 10:00:00'),
(7, 'intention',   'draft',       5, 0, NULL, '2026-01-12 11:00:00'),
(7, 'draft',       'preparation', 5, 0, NULL, '2026-01-30 09:00:00'),
(7, 'preparation', 'submitted',   5, 0, NULL, '2026-02-18 17:00:00'),
(7, 'submitted',   'evaluation',  5, 0, NULL, '2026-04-15 10:00:00'),
(7, 'evaluation',  'refused',     5, 0, NULL, '2026-07-10 12:00:00'),
(8, NULL,          'draft',       6, 0, NULL, '2026-02-10 15:00:00'),
(8, 'draft',       'abandoned',   6, 0, 'Deadline passed', '2026-04-05 10:30:00'),
(9, NULL,          'intention',   7, 0, NULL, '2026-03-01 11:00:00'),
(9, 'intention',   'abandoned',   7, 0, 'No partner found', '2026-06-12 09:00:00');

INSERT INTO project_failures (project_id, failure_reason_id, stage_at_failure, comment, recorded_by, recorded_at) VALUES
(7, 2, 'evaluation',  'Only one partner from outside Algeria.',        5, '2026-07-10 12:00:00'),
(7, 4, 'evaluation',  'Budget insufficiently justified.',              5, '2026-07-10 12:00:00'),
(8, 3, 'draft',       'The PRFU call deadline has passed.',            6, '2026-04-05 10:30:00'),
(9, 2, 'intention',   'No foreign partner identified.',                7, '2026-06-12 09:00:00');

INSERT INTO project_support_needs (project_id, support_need_type_id, comment, requested_at) VALUES
(1, 1, 'I am looking for a European university in agronomy.', '2026-11-20 10:15:00'),
(1, 2, NULL, '2026-11-20 10:15:00'),
(9, 1, 'Partner for a joint master''s degree.', '2026-03-01 11:00:00');

INSERT INTO project_partners (project_id, partner_id, role) VALUES
(2, 1, 'coordinator'),
(3, 5, 'partner'),
(4, 2, 'coordinator'),
(5, 3, 'partner'),
(6, 4, 'coordinator'),
(7, 5, 'partner');

-- Demo rows only: the files do not exist (document upload comes in a later phase).
INSERT INTO project_documents (project_id, doc_type, original_name, stored_name, mime_type, size_bytes, uploaded_by, uploaded_at) VALUES
(3, 'proposal',         'olive_project_proposal_v1.pdf',  'a1f3c5e7b9d2486f0a1b2c3d4e5f6071.pdf', 'application/pdf', 482113, 5, '2026-11-20 10:00:00'),
(5, 'proposal',         'microgrids_proposal.pdf',        'b2e4d6f8a0c3597e1b2c3d4e5f607182.pdf', 'application/pdf', 733201, 2, '2026-03-09 18:00:00'),
(6, 'agreement_letter', 'porto_agreement_letter.pdf',     'c3f5e7a9b1d4608f2c3d4e5f60718293.pdf', 'application/pdf', 120554, 6, '2026-02-18 09:30:00');

INSERT INTO project_evaluations (project_id, kind, content, score, source, received_date, recorded_by) VALUES
(7, 'comment',        'The consortium lacks Mediterranean anchoring and the work plan is not detailed enough.', 6.50, 'PRIMA panel', '2026-07-09', 5),
(7, 'recommendation', 'Widen the consortium to at least three countries and detail the budget by work package.', NULL, 'PRIMA panel', '2026-07-09', 5),
(6, 'comment',        'Well-constructed proposal with a solid inter-institutional agreement.', 8.80, 'Erasmus+ agency', '2026-06-27', 6);

-- ---------------------------------------------------------------- site content (landing page)
-- Carousel images are placeholders: replace the files in public/img/carousel/ (or the image_path values).
INSERT INTO site_contents (content_key, title, body, image_path, position, updated_by) VALUES
('slide_1', 'Centralize cooperation projects', 'One national view of research and international cooperation projects.', 'public/img/carousel/slide-1.svg', 1, 1),
('slide_2', 'Follow every project lifecycle', 'From the first idea to the final decision, every step is recorded.', 'public/img/carousel/slide-2.svg', 2, 1),
('slide_3', 'Understand why projects fail', 'Record the reasons for abandonment and refusal to guide better support.', 'public/img/carousel/slide-3.svg', 3, 1),
('slide_4', 'Map international partnerships', 'Identify the international partners of Algerian institutions.', 'public/img/carousel/slide-4.svg', 4, 1),
('home_intro', 'A Unified Vision for International Cooperation', 'ICP provides a centralized space to record, monitor and analyse international research and cooperation projects. It connects institutional activity with national-level insight, helping identify opportunities, monitor progress and understand the factors influencing project outcomes.', NULL, 0, 1);

INSERT INTO audit_log (user_id, action, entity, entity_id, old_values, new_values, ip, created_at) VALUES
(1, 'create_user',   'users',        3, NULL, '{"username":"manager","role":"manager","institution_id":1}', '127.0.0.1', '2026-09-02 09:30:00'),
(1, 'create_user',   'users',        9, NULL, '{"username":"m.oran","role":"manager","institution_id":4}',  '127.0.0.1', '2026-09-11 12:00:00'),
(3, 'update_institution', 'institutions', 1, '{"validation_mode":"none"}', '{"validation_mode":"before_submission"}', '127.0.0.1', '2026-09-15 10:00:00');

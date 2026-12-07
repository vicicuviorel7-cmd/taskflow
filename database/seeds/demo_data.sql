-- ==========================================
-- TASKFLOW - COMMIT 7
-- Date demonstrative
-- Autor: Vicicu Viorel
-- ==========================================

-- 1. ROLURI

INSERT INTO roles (name, description)
VALUES
('admin', 'Administratorul aplicatiei'),
('manager', 'Manager de proiect'),
('member', 'Membru al echipei')
ON DUPLICATE KEY UPDATE
description = VALUES(description);


-- 2. IDENTIFICAREA UTILIZATORILOR
-- Utilizatorii vor fi creati prin seed.php

SET @u1 = (
    SELECT id FROM users
    WHERE email = 'viorel@example.test'
);

SET @u2 = (
    SELECT id FROM users
    WHERE email = 'carmen@example.test'
);


-- 3. ASOCIEREA ROLURILOR

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT @u1, id FROM roles
WHERE name = 'admin';

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT @u2, id FROM roles
WHERE name = 'member';


-- 4. ECHIPE

INSERT INTO teams (name, description, created_by)
SELECT 'Echipa TaskFlow', 'Dezvoltare web', @u1
WHERE NOT EXISTS (
    SELECT 1 FROM teams
    WHERE name = 'Echipa TaskFlow'
);

INSERT INTO teams (name, description, created_by)
SELECT 'Echipa Design', 'Design si interfete', @u1
WHERE NOT EXISTS (
    SELECT 1 FROM teams
    WHERE name = 'Echipa Design'
);

SET @team1 = (
    SELECT MIN(id) FROM teams
    WHERE name = 'Echipa TaskFlow'
);

SET @team2 = (
    SELECT MIN(id) FROM teams
    WHERE name = 'Echipa Design'
);


-- 5. MEMBRII ECHIPELOR

INSERT IGNORE INTO team_members (team_id, user_id)
VALUES
(@team1, @u1),
(@team1, @u2),
(@team2, @u2);


-- 6. PROIECTE

INSERT INTO projects
(team_id, owner_id, name, description,
status, priority, start_date, end_date)
SELECT
@team1, @u1,
'TaskFlow Web',
'Aplicatie de management al proiectelor',
'in_progress', 'high',
'2026-11-01', '2026-12-20'
WHERE NOT EXISTS (
    SELECT 1 FROM projects
    WHERE name = 'TaskFlow Web'
);

INSERT INTO projects
(team_id, owner_id, name, description,
status, priority, start_date, end_date)
SELECT
@team1, @u1,
'Platforma educationala',
'Platforma pentru studenti',
'completed', 'medium',
'2026-10-01', '2026-11-20'
WHERE NOT EXISTS (
    SELECT 1 FROM projects
    WHERE name = 'Platforma educationala'
);

INSERT INTO projects
(team_id, owner_id, name, description,
status, priority, start_date, end_date)
SELECT
@team2, @u1,
'Aplicatie mobila',
'Proiectarea unei aplicatii mobile',
'planned', 'medium',
'2026-12-01', '2026-12-30'
WHERE NOT EXISTS (
    SELECT 1 FROM projects
    WHERE name = 'Aplicatie mobila'
);

SET @p1 = (
    SELECT MIN(id) FROM projects
    WHERE name = 'TaskFlow Web'
);

SET @p2 = (
    SELECT MIN(id) FROM projects
    WHERE name = 'Platforma educationala'
);

SET @p3 = (
    SELECT MIN(id) FROM projects
    WHERE name = 'Aplicatie mobila'
);


-- 7. MEMBRII PROIECTELOR

INSERT IGNORE INTO project_members
(project_id, user_id)
VALUES
(@p1, @u1),
(@p1, @u2),
(@p2, @u1),
(@p3, @u2);


-- 8. STARILE KANBAN

INSERT INTO task_statuses
(name, label, color, position)
VALUES
('todo', 'De realizat', '#64748b', 1),
('in_progress', 'In lucru', '#4f46e5', 2),
('review', 'In verificare', '#f59e0b', 3),
('done', 'Finalizat', '#16a34a', 4)
ON DUPLICATE KEY UPDATE
label = VALUES(label),
color = VALUES(color),
position = VALUES(position);

SET @todo = (
    SELECT id FROM task_statuses
    WHERE name = 'todo'
);

SET @progress = (
    SELECT id FROM task_statuses
    WHERE name = 'in_progress'
);

SET @review = (
    SELECT id FROM task_statuses
    WHERE name = 'review'
);

SET @done = (
    SELECT id FROM task_statuses
    WHERE name = 'done'
);


-- 9. SARCINI

INSERT INTO tasks
(project_id, assigned_to, status_id, title,
description, priority, estimated_hours,
duration_days, position)
SELECT
@p1, @u1, @done,
'Analiza cerintelor',
'Stabilirea cerintelor proiectului',
'high', 8, 3, 1
WHERE NOT EXISTS (
    SELECT 1 FROM tasks
    WHERE project_id = @p1
    AND title = 'Analiza cerintelor'
);

INSERT INTO tasks
(project_id, assigned_to, status_id, title,
description, priority, estimated_hours,
duration_days, position)
SELECT
@p1, @u2, @done,
'Design interfata',
'Crearea interfetei TaskFlow',
'medium', 6, 2, 2
WHERE NOT EXISTS (
    SELECT 1 FROM tasks
    WHERE project_id = @p1
    AND title = 'Design interfata'
);

INSERT INTO tasks
(project_id, assigned_to, status_id, title,
description, priority, estimated_hours,
duration_days, position)
SELECT
@p1, @u1, @progress,
'Baza de date',
'Implementarea bazei de date',
'high', 12, 4, 3
WHERE NOT EXISTS (
    SELECT 1 FROM tasks
    WHERE project_id = @p1
    AND title = 'Baza de date'
);

INSERT INTO tasks
(project_id, assigned_to, status_id, title,
description, priority, estimated_hours,
duration_days, position)
SELECT
@p1, @u1, @todo,
'Testarea aplicatiei',
'Verificarea functionalitatilor',
'high', 4, 1, 4
WHERE NOT EXISTS (
    SELECT 1 FROM tasks
    WHERE project_id = @p1
    AND title = 'Testarea aplicatiei'
);

INSERT INTO tasks
(project_id, assigned_to, status_id, title,
description, priority, estimated_hours,
duration_days, position)
SELECT
@p2, @u1, @done,
'Finalizare platforma',
'Finalizarea proiectului educational',
'medium', 10, 3, 1
WHERE NOT EXISTS (
    SELECT 1 FROM tasks
    WHERE project_id = @p2
    AND title = 'Finalizare platforma'
);

INSERT INTO tasks
(project_id, assigned_to, status_id, title,
description, priority, estimated_hours,
duration_days, position)
SELECT
@p3, @u2, @todo,
'Prototip mobil',
'Proiectarea prototipului mobil',
'medium', 8, 2, 1
WHERE NOT EXISTS (
    SELECT 1 FROM tasks
    WHERE project_id = @p3
    AND title = 'Prototip mobil'
);


-- 10. IDENTIFICAREA SARCINILOR

SET @t1 = (
    SELECT MIN(id) FROM tasks
    WHERE project_id = @p1
    AND title = 'Analiza cerintelor'
);

SET @t2 = (
    SELECT MIN(id) FROM tasks
    WHERE project_id = @p1
    AND title = 'Design interfata'
);

SET @t3 = (
    SELECT MIN(id) FROM tasks
    WHERE project_id = @p1
    AND title = 'Baza de date'
);

SET @t4 = (
    SELECT MIN(id) FROM tasks
    WHERE project_id = @p1
    AND title = 'Testarea aplicatiei'
);


-- 11. DEPENDENTE CPM

INSERT IGNORE INTO task_dependencies
(task_id, depends_on_task_id)
VALUES
(@t2, @t1),
(@t3, @t1),
(@t4, @t2),
(@t4, @t3);


-- 12. PONTAJ

INSERT INTO time_entries
(task_id, user_id, work_date,
minutes_worked, description)
SELECT
@t1, @u1, '2026-11-20', 120,
'Analiza proiectului'
WHERE NOT EXISTS (
    SELECT 1 FROM time_entries
    WHERE task_id = @t1
    AND user_id = @u1
    AND work_date = '2026-11-20'
    AND description = 'Analiza proiectului'
);

INSERT INTO time_entries
(task_id, user_id, work_date,
minutes_worked, description)
SELECT
@t2, @u2, '2026-11-21', 180,
'Design dashboard'
WHERE NOT EXISTS (
    SELECT 1 FROM time_entries
    WHERE task_id = @t2
    AND user_id = @u2
    AND work_date = '2026-11-21'
    AND description = 'Design dashboard'
);

INSERT INTO time_entries
(task_id, user_id, work_date,
minutes_worked, description)
SELECT
@t3, @u1, '2026-11-22', 240,
'Crearea tabelelor'
WHERE NOT EXISTS (
    SELECT 1 FROM time_entries
    WHERE task_id = @t3
    AND user_id = @u1
    AND work_date = '2026-11-22'
    AND description = 'Crearea tabelelor'
);

INSERT INTO time_entries
(task_id, user_id, work_date,
minutes_worked, description)
SELECT
@t3, @u1, '2026-11-23', 60,
'Verificarea relatiilor'
WHERE NOT EXISTS (
    SELECT 1 FROM time_entries
    WHERE task_id = @t3
    AND user_id = @u1
    AND work_date = '2026-11-23'
    AND description = 'Verificarea relatiilor'
);


-- 13. COMENTARII

INSERT INTO comments
(task_id, user_id, content)
SELECT
@t1, @u1,
'Analiza cerintelor a fost finalizata.'
WHERE NOT EXISTS (
    SELECT 1 FROM comments
    WHERE task_id = @t1
    AND user_id = @u1
    AND content =
    'Analiza cerintelor a fost finalizata.'
);

INSERT INTO comments
(task_id, user_id, content)
SELECT
@t2, @u2,
'Designul interfetei este pregatit.'
WHERE NOT EXISTS (
    SELECT 1 FROM comments
    WHERE task_id = @t2
    AND user_id = @u2
    AND content =
    'Designul interfetei este pregatit.'
);

-- ==========================================
-- SFARSITUL DATELOR DEMONSTRATIVE
-- ==========================================
-- Migration auf Saison 2027 (Hamlet – Prinzessin von Dänemark)
-- In World4You phpMyAdmin ausführen, um die MySQL-Datenbank (Admin-Panel) auf 2027 umzustellen.
-- Entfernt ausschließlich die bekannten 2026-Einträge, bewahrt gespeicherte 2027-Änderungen
-- und verhindert Duplikate bei bereits manuell angelegten Hamlet-Terminen.

DELETE FROM `termine`
WHERE `id` IN (
    't0', 't00',
    't1', 't2', 't3', 't4', 't5', 't6', 't7', 't8', 't9', 't10', 't11',
    't12', 't13', 't14', 't15', 't16', 't17', 't18', 't19'
)
AND (
    `title` LIKE '%Romeo%'
    OR `title` LIKE '%Rotkäppchen%'
    OR `title` LIKE '%Rotkaeppchen%'
    OR `title` LIKE '%Secret Sounds%'
    OR `title` LIKE '%Facetas Flamencas%'
);

DELETE FROM `programs`
WHERE `id` IN ('romeo', 'rotkapp', 'extras');

INSERT INTO `programs` (`id`, `title`, `subtitle`, `url`)
SELECT 'hamlet-2027', 'Hamlet – Prinzessin von Dänemark', 'Frei nach W. Shakespeare · Bearbeitung: David Jentgens (2027)', 'hamlet.html'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `programs` WHERE `id` = 'hamlet-2027' OR `url` = 'hamlet.html'
);

INSERT INTO `termine` (`id`, `day_name`, `date_str`, `time_str`, `title`, `ticket_url`, `sold_out`)
SELECT v.`id`, v.`day_name`, v.`date_str`, v.`time_str`, v.`title`, v.`ticket_url`, v.`sold_out`
FROM (
    SELECT 'h27-1'  AS `id`, 'Samstag'    AS `day_name`, '10.07.' AS `date_str`, '19:30 Uhr' AS `time_str`, 'Hamlet – Prinzessin von Dänemark' AS `title`, 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-c9bf8c69e2' AS `ticket_url`, 0 AS `sold_out`
    UNION ALL SELECT 'h27-2',  'Sonntag',    '11.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-fd68758619', 0
    UNION ALL SELECT 'h27-3',  'Mittwoch',   '14.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-caf28d397e', 0
    UNION ALL SELECT 'h27-4',  'Donnerstag', '15.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-6c9ef547eb', 0
    UNION ALL SELECT 'h27-5',  'Freitag',    '16.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-92d9c3335f', 0
    UNION ALL SELECT 'h27-6',  'Samstag',    '17.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-6a8b7a0be1', 0
    UNION ALL SELECT 'h27-7',  'Sonntag',    '18.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-34d762748e', 0
    UNION ALL SELECT 'h27-8',  'Mittwoch',   '21.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-8554e11272', 0
    UNION ALL SELECT 'h27-9',  'Donnerstag', '22.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-7f58884c5e', 0
    UNION ALL SELECT 'h27-10', 'Freitag',    '23.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-2652da699e', 0
    UNION ALL SELECT 'h27-11', 'Samstag',    '24.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-27d677cd1a', 0
) AS v
WHERE NOT EXISTS (
    SELECT 1 FROM `termine` t
    WHERE t.`id` = v.`id`
       OR t.`ticket_url` = v.`ticket_url`
       OR (t.`date_str` = v.`date_str` AND t.`time_str` = v.`time_str` AND t.`title` LIKE '%Hamlet%')
);

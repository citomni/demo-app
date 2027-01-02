-- Apply once to an existing database whose demo_articles or demo_contact_messages has rows from before the
-- app got citomni/kernel 1.0.3.3 and citomni/infrastructure 1.0.1.8. Until then, the times in the two tables
-- were stored in the local time of the app, and from then on in UTC. The structure stays as it is.
--
-- The conversion is from Europe/Copenhagen, which is cfg locale.timezone of this app: One hour ahead of UTC,
-- and two from 02:00 on the last Sunday of March to 03:00 on the last Sunday of October. It is right for
-- every year from 1996. An app made from this one that has a zone with another clock puts the rule of its
-- zone in the three expressions.
--
-- Every time in the rows must be from before those releases. A datetime does not show its zone, so one that
-- is in UTC already is converted as well, without an error, and ends up one or two hours too early. So run
-- the file after the last request and command of the app on the earlier releases, and before the first on
-- these.
--
-- Every value changes. Only a value from the hour that comes twice in October can be wrong afterwards:
-- Whether 02:30 was the first or the second cannot be told, so it is read as the second, as PHP reads it.
--
-- The file puts itself on record in citomni_migrations in the transaction that converts the rows, so a
-- second run fails with error 1062 and converts nothing. By hand, that takes a client that stops at the
-- first error and ends its session, such as mariadb or mysql with the file on standard input. With --force
-- or the command source, it can convert the rows again. A fresh install imports sql/citomni_demo-app.sql
-- instead.
CREATE TABLE IF NOT EXISTS citomni_migrations (
	package varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	file varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
	method varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	git_sha char(40) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
	recorded_at datetime NOT NULL,
	PRIMARY KEY (package, file)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO citomni_migrations (package, file, method, recorded_at)
VALUES ('citomni/demo-app', 'sql/migrations/20270102_01_times_in_utc.sql', 'executed', UTC_TIMESTAMP());

UPDATE demo_articles SET
	created_at = created_at - INTERVAL IF(
		created_at >= DATE(CONCAT(YEAR(created_at), '-03-31')) - INTERVAL DAYOFWEEK(CONCAT(YEAR(created_at), '-03-31')) - 1 DAY + INTERVAL 3 HOUR
		AND created_at < DATE(CONCAT(YEAR(created_at), '-10-31')) - INTERVAL DAYOFWEEK(CONCAT(YEAR(created_at), '-10-31')) - 1 DAY + INTERVAL 2 HOUR,
		2, 1) HOUR,
	published_at = published_at - INTERVAL IF(
		published_at >= DATE(CONCAT(YEAR(published_at), '-03-31')) - INTERVAL DAYOFWEEK(CONCAT(YEAR(published_at), '-03-31')) - 1 DAY + INTERVAL 3 HOUR
		AND published_at < DATE(CONCAT(YEAR(published_at), '-10-31')) - INTERVAL DAYOFWEEK(CONCAT(YEAR(published_at), '-10-31')) - 1 DAY + INTERVAL 2 HOUR,
		2, 1) HOUR;

UPDATE demo_contact_messages SET
	created_at = created_at - INTERVAL IF(
		created_at >= DATE(CONCAT(YEAR(created_at), '-03-31')) - INTERVAL DAYOFWEEK(CONCAT(YEAR(created_at), '-03-31')) - 1 DAY + INTERVAL 3 HOUR
		AND created_at < DATE(CONCAT(YEAR(created_at), '-10-31')) - INTERVAL DAYOFWEEK(CONCAT(YEAR(created_at), '-10-31')) - 1 DAY + INTERVAL 2 HOUR,
		2, 1) HOUR;

COMMIT;

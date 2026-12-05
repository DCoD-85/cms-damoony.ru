-- Удаление legacy persona: данные сохранены в var/archive перед применением.
DROP TABLE IF EXISTS builds;
DROP TABLE IF EXISTS installations;
DROP TABLE IF EXISTS persona_invites;
DROP TABLE IF EXISTS registration_requests;
DROP TABLE IF EXISTS project_members;
DROP TABLE IF EXISTS persona_accounts;
DROP TABLE IF EXISTS persona_account_alias;
DROP TABLE IF EXISTS persona_cooperation_request;

ALTER TABLE users DROP COLUMN IF EXISTS persona_id;

-- Runs once, when the pgdata volume is first created (ADR-004 point 8).
-- Separate database so tests never touch the development data in "trm".
CREATE DATABASE trm_test OWNER trm;

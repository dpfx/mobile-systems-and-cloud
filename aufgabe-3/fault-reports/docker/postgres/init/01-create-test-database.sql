-- A separate database for the tests (phpunit.xml sets DB_DATABASE to it), so
-- running the tests never touches the development data.
CREATE DATABASE fault_reports_test;

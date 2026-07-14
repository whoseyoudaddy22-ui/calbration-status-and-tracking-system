-- Test-only credentials for the 3 seeded users (see seed_test_data.sql). Password for all: Password123!
-- UPDATE (not INSERT) so this file can be re-run safely alongside seed.php, which has no run-tracking.
UPDATE users SET password_hash = '$2y$10$GG5jX3SODrCjNukirTXtHets9Npo1mUZudRYdV8rtB7U8z7tCh80a' WHERE username IN ('admin1', 'support1', 'support2');

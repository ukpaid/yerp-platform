YERP migration ordering fix

Renamed only the assessment-related migration files so Laravel creates parent tables before child tables.
No PHP schema definitions were changed.

Correct order:
1. assessment_frameworks
2. assessment_scales
3. evidence_types
4. reform_scoring_sections
5. reform_scoring_questions
6. reform_assessments
7. reform_assessment_answers
8. reform_assessment_evidence
9. subsequent add-column migrations
10. electoral cycle/event/contest migrations
11. event context migration

Because the production database is new and partially migrated, replace the local migrations folder, commit/push, pull on cPanel, then run:

php artisan optimize:clear
php artisan migrate:fresh --force
php artisan migrate:status

Only run db:seed --force after confirming your seeders are production-safe.

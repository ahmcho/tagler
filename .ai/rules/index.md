# Project Rules Index

Before planning or editing, find every row whose globs match the file's path and read that rule file. Also run `grep -rin 'keyword' .ai/rules` for the area you touch.

| Applies to | Rule file |
| --- | --- |
| **/*.php | .ai/rules/php.md |
| app/**, src/** | .ai/rules/app.md |
| src/Modules/** | .ai/rules/modules.md |
| src/Modules/Auth/**, app/Models/User.php, config/permission.php, config/activitylog.php, config/database.php, database/seeders/** | .ai/rules/auth.md |
| src/Modules/*/Models/**, app/Models/** | .ai/rules/models.md |
| src/Modules/*/Database/Migrations/**, database/migrations/** | .ai/rules/migrations.md |
| src/Modules/Translation/**, lang/** | .ai/rules/translations.md |
| src/Modules/*/Requests/**, src/Modules/*/Resources/** | .ai/rules/requests.md |
| routes/**, src/Modules/*/routes/**, src/Modules/*/Controllers/** | .ai/rules/routes.md |
| src/Modules/*/Controllers/**, src/Modules/*/Concerns/** (traits that controllers use) | .ai/rules/controllers.md |
| app/**, src/** (backed enums), app/Enums/** | .ai/rules/enums.md |
| config/logging.php, .env.example | .ai/rules/php.md, .ai/rules/modules.md |
| routes/**, src/Modules/*/Controllers/**, resources/js/routes/**, resources/js/actions/** | .ai/rules/wayfinder.md |
| resources/js/** | .ai/rules/js.md |
| resources/js/**, resources/css/** | .ai/rules/design.md |
| tests/** | .ai/rules/tests.md |
| composer.json, composer.lock, package.json, package-lock.json | .ai/rules/dependencies.md |
| docker/**, docker-compose.yml | .ai/rules/docker.md |
| src/Modules/*/Policies/**, app/Policies/** | .ai/rules/policies.md |
| src/Modules/*/Repositories/** | .ai/rules/repositories.md |
| src/Modules/*/Services/** | .ai/rules/services.md |
| database/seeders/**, src/Modules/*/Database/Seeders/** | .ai/rules/seeders.md |
| ** | .ai/rules/general.md |

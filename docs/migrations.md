# Database migrations

[ภาษาไทย](th/migrations.md)

LitePHP loads ordered JSON migration files under private database/migrations/. Keep files in source control and keep the original bytes of applied migrations. Even a whitespace edit changes the SHA-256 checksum. Use a new migration to correct an applied migration. Deploy the same migration files and scope to every worker for the same application. Separate applications should use separate databases or schemas as well as separate scopes.

## Write a migration

Use an ordered filename such as 20261128093000_create_projects.json. Use lowercase names and ensure new IDs sort after deployed IDs. A migration has a safety classification of safe or manual, a nonempty up list, and a down list. An empty down list marks an irreversible migration.

    {
      "safety": "safe",
      "up": [{
        "op": "create-table",
        "table": "projects",
        "columns": [
          {"name": "id", "type": "integer", "nullable": false},
          {"name": "title", "type": "string", "length": 120, "nullable": false}
        ],
        "primary": ["id"]
      }],
      "down": [{"op": "drop-table", "table": "projects"}]
    }

The portable schema builder supports create-table, drop-table, add-column, drop-column, create-index, and drop-index. Add-column takes a column definition. Drop-column takes name. Create-index takes name, columns, and optional unique. Drop-index takes name. All operations specify table. Supported column types are integer, bigint, string, text, boolean and date. A string length is 1 to 255. Portable defaults support null on nullable columns, typed integers and booleans, and bounded ASCII string literals. A nonnullable addition requires a non-null default. SQLite requires version 3.35 or newer for drop-column and may reject drops when views, indexes, or constraints depend on the column.

## Run and review

    php lite migrate:status
    php lite migrate

A manual-classified migration or a removal requires an exact reviewed checksum and a nonempty recovery-plan reference. Take and verify backups and plan how to restore before authorizing a risky operation. A reference identifies the independently reviewed plan. The command does not verify the existence or adequacy of backups. To revert the latest applied batch, pass an approval for each migration in that batch requiring one.

    php lite migrate:rollback --approve=20261128093000_create_projects:SHA256 --recovery-plan=OPS-123

Replace SHA256 with the migration's actual lowercase 64-character checksum. Multiple --approve options are supported. Status distinguishes pending, applied, changed, missing, invalid, failed and interrupted migrations. For MySQL and MariaDB, first inspect the actual schema and repair or restore it using the reviewed plan. Only then record the confirmed result with the original checksum.

    php lite migrate:resolve 20261128093000_create_projects reverted --approve=20261128093000_create_projects:SHA256 --recovery-plan=OPS-123

A recovery result of applied means the intended up schema is present. Reverted means the schema is in the pre-up state. The command records the operator's decision and performs no DDL. Test a recovery in a disposable environment before applying it outside one.

## Automatic migration policies

Manual is the default. Disabled performs no automatic migration. Safe-auto requires an exact separately reviewed checksum and a safe classification. It accepts create-table, nullable add-column without a default, and nonunique create-index. Auto also accepts other additive operations supported by the schema builder when the file is classified safe and its checksum was reviewed. Both automatic modes block removals and manual migrations. Additive DDL can still lock tables or fail on data or engine constraints. Review the actual workload and driver before automatic deployment.

SQLite serializes migrations with BEGIN IMMEDIATE. PostgreSQL uses advisory locking and a transaction. On these drivers a failed batch rolls back its changes. MySQL and MariaDB use a named lock and record DDL progress in durable migration metadata because implicit commits can leave a partly applied batch. A retry is blocked after a failed or interrupted migration until an operator verifies and records recovery. Never assume that retrying DDL is harmless. Keep release history and persistent application data separate from deployment files.

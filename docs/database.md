# Database and validation

[ภาษาไทย](th/database.md)

Configure your default connection in config/database.php or pass named PDO settings to the database service.

    use LitePHP\Database\Database;

    $db = new Database(['default' => ['sqlite::memory:']]);
    $db->query('CREATE TABLE notes (id INTEGER PRIMARY KEY, title TEXT NOT NULL)');
    $notes = $db->table('notes');
    $notes->insert(['id' => 1, 'title' => 'Hello']);
    $notes->where('id', 1)->update(['title' => 'Updated']);
    $item = $notes->where('id', 1)->first();
    $page = $notes->orderBy('id')->paginate(1, 20);
    $notes->where('id', 1)->delete();

Raw SQL accepts positional or named parameters. Write SQL and choose table and column names in trusted application code, and bind external values separately. Query builder filters compose with AND and return a new builder. Updates and deletes require a filter. Pagination returns items, total, page, and size. Specify a stable order for predictable pages.

Use transaction() for work on one named connection. The callback receives its PDO instance. A thrown exception triggers rollback. Nested transactions are unsupported. Use Model as a small base class with TABLE and optional KEY constants for query() and find(). Place project-specific data access in repositories.

SQLite uses PDO SQLite. MySQL and MariaDB use PDO MySQL and should specify utf8mb4 in the DSN. PostgreSQL uses PDO PostgreSQL. Connection settings are arrays containing DSN, optional username, and optional password.

## Validation

    use LitePHP\Validation\Validator;

    $validator = new Validator($db, ['title.required' => 'Enter a title.']);
    $errors = $validator->validate(['title' => 'Hello'], [
        'title' => ['required', 'string', 'max:120'],
    ]);

Errors are keyed by field, with a list of rule and message pairs for each field. Supply localized messages by field and rule or by rule. Rules include required, nullable, string, integer, numeric, boolean, email, url, min, max, between, in, not_in, regex, confirmed, date, unique, and exists. Use argument syntax such as between:1,8, confirmed with a matching field_confirmation field, and unique:notes,title. A closure may validate a field and receives the value and all inputs. A database unique constraint is still required to enforce uniqueness across concurrent requests.

## Integration tests

SQLite runs by default. For the remaining targets, set LITEPHP_TEST_MYSQL_DSN, LITEPHP_TEST_MARIADB_DSN, or LITEPHP_TEST_PGSQL_DSN and the matching _USER and _PASSWORD variables. Run php tests/run.php. The integration suite uses a connection-local temporary table.

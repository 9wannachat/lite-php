# Views, sessions, and security

[ภาษาไทย](th/security.md)

Use View::render() with a trusted template name and a data array. Templates execute as PHP and have a Template helper in the view variable. Use escape() for dynamic HTML text and quoted attribute values.

    <h1><?= $view->escape($title) ?></h1>
    <?= $view->partial('footer') ?>

Use layout() to select a parent template, section() and end() to capture a named section, and yield() to render it in the layout. The content section defaults to the captured page output. Rendered sections and partials contain trusted template HTML. Encode values separately for URL, CSS, and JavaScript contexts.

## Sessions and authentication

Session starts on first access and uses strict session IDs and cookies with HttpOnly, Secure, and SameSite=Lax by default. The default inactivity window is 30 minutes. Use flash() and pullFlash() for one-time messages and close() to release the session lock before long operations. Template::flash() returns escaped output.

Keep password hashes in your application's user repository and use Security\Passwords::hash() to create them. Pass the user ID, submitted password, and stored hash to Auth::login(). Successful login and logout rotate the session ID. Attach Auth\RequireAuth middleware to protected routes and enforce application permissions in your own code. The authentication service expects the application to supply a user lookup.

For browser routes that change state, attach Security\Csrf middleware. Render the csrfField() helper in forms or pass the token in X-CSRF-Token. Keep GET, HEAD, and OPTIONS free of state changes.

## Request and storage protections

- Configure LITEPHP_HOSTS for deployed domains. Trust forwarding headers only from explicitly listed proxy addresses.
- Default response headers include a same-origin Content Security Policy. Use HTTPS and configure transport policy at the reverse proxy.
- Use Security\RateLimit with a private FileCache for a fixed-window policy. Give each policy a scope and configure the thresholds for the endpoint. File cache coordination is local to one shared filesystem.
- Verify uploads with Security\Upload::validate(). Use application-generated filenames and move accepted files into private storage with move_uploaded_file(). MIME checks are one layer of upload validation.
- Resolve server-side file references with Security\Path::existingFile() under a trusted base directory. Keep upload directories separate from application code and templates.
- Use FileCache for JSON-compatible values. Cache entries have a TTL and writes use an atomic rename with a lock. Remove expired files periodically on long-lived deployments.
- Use Logging\Logger with a writable private directory. It writes daily UTC JSON logs and redacts sensitive context keys. Keep secrets out of free-form log messages and manage retention in the deployment.
- Keep LITEPHP_DEBUG disabled in production. Enable PHP error logging and configure display_errors and display_startup_errors off in PHP-FPM.

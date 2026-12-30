# SuperFreeAPI — PHP + MySQL edition

This edition is intended for shared hosting with PHP 8.1+, MySQL/MariaDB, PDO MySQL and cURL enabled. It does not require Node.js or PostgreSQL.

## Install
1. Create a MySQL database and database user in cPanel.
2. Import `schema.mysql.sql` using phpMyAdmin.
3. Copy `config.example.php` to `config.php`.
4. Fill in the database credentials, a long random `admin_key`, and provider API keys.
5. Upload the contents of this `php` directory to your domain document root, or keep them in a subdirectory such as `htdocs/superfreeapi/php/`. Subdirectory installs are supported; the API base URL will include that folder (for example, `https://example.com/superfreeapi/php`). Keep `config.php` protected by the supplied `.htaccess` file.
6. Confirm that PHP extensions `pdo_mysql` and `curl` are enabled.

## API
- `GET /health` (no API key required)
- `GET /v1/models`
- `GET /v1/providers/status`
- `POST /v1/chat/completions`
- `POST /admin/api-keys`
- `GET /admin/api-keys`
- `DELETE /admin/api-keys/{id}`

When installed in a subdirectory, prepend that directory to every endpoint. For example: `https://example.com/superfreeapi/php/health`. Health does not require an API key. Admin requests require `Authorization: Bearer ADMIN_KEY`. Client requests require `Authorization: Bearer CLIENT_KEY`.
Create a client key with a JSON body such as `{"label":"my-app"}`. The plaintext key is returned only once.

Chat requests use the OpenAI-compatible JSON format. Use `model: "auto"` for fallback routing. OpenRouter model IDs can be supplied as `provider/model`. Streaming is not supported.

## Important
- Provider API keys and database credentials belong only in `config.php`; never upload that file to a public repository.
- The hosting account must allow outbound HTTPS requests and have cURL enabled.
- Free-tier quotas and provider limits remain controlled by each AI provider.


## Browser dashboard
The same deployment includes a browser interface:
- `/` — SuperFreeAPI landing page
- `/register` — one-time first-admin setup; requires the exact `admin_key` from private `config.php`
- `/login` — administrator sign-in
- `/dashboard` — API-key creation/revocation and provider request statistics

These routes are relative to the installed directory. For this installation, open `https://example.com/superfreeapi/php/`. The admin user table (`sf_admin_users`) is created automatically on first page load. Registration closes after the first admin account is created. Use a unique password of at least 12 characters. Do not share the setup key or admin credentials.

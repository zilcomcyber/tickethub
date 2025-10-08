# TicketHub - PHP Version

This is a PHP, MySQL, and JavaScript application for managing match tickets, referrals, and rewards.

## Project Structure

- `/`: Contains main entry points, configuration, and core libraries.
- `/actions/`: PHP scripts that handle form submissions and backend logic.
- `/admin/`: Admin-specific PHP pages and logic.
- `/assets/`: CSS stylesheets and JavaScript files.
  - `/assets/css/style.css`: Main stylesheet.
  - `/assets/js/main.js`: Main JavaScript file.
- `/includes/`: Reusable PHP components like headers, footers, and authentication logic.
- `*.php` (in root): Main user-facing pages.

## Setup

1.  **Database:**
    *   Create a MySQL database.
    *   Update `config.php` with your database credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
    *   Import the necessary SQL schema (you'll need to create tables for users, tickets, withdrawals, etc.).

2.  **Web Server:**
    *   Configure your web server (e.g., Apache, Nginx) to serve files from this directory.
    *   Ensure PHP is installed and enabled.

3.  **Dependencies:**
    *   This version uses vanilla JavaScript and does not rely on Node.js build processes for the backend. Frontend libraries can be included via CDN or managed separately if needed.

## Key Files

- `config.php`: Site-wide configuration, including database credentials.
- `db.php`: Establishes the MySQL database connection.
- `index.php`: Main entry point / homepage for the application (can be expanded into a router).
- `includes/auth.php`: Handles user sessions and authentication logic.

## Development

- Place page-specific PHP logic and HTML structure directly within the `.php` files in the root or `/admin/` directory.
- Use `includes/header.php` and `includes/footer.php` for common HTML layout.
- Client-side interactions are handled by `assets/js/main.js`.
- Styling is managed in `assets/css/style.css`.

## Performance

To ensure the application is fast and responsive:
- Write efficient SQL queries.
- Optimize database indexes.
- Minimize and optimize JavaScript.
- Leverage browser caching for static assets.
- Consider PHP opcode caching (e.g., OPcache) on the server.
- Use a Content Delivery Network (CDN) for static assets if applicable.

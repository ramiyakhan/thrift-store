THRIFT STORE - LOCAL DEMONSTRATION DASHBOARD

CONTENTS
- dashboard_demo_seed.sql: creates demo buyer/seller/admin accounts
- dashboard_demo_login.php: localhost-only role chooser (no password)
- dashboard.php: role-based dashboard
- dashboard_auth.php: small auth adapter your teammate can replace later
- dashboard_demo_logout.php: exits the demo session
- dashboard.css: dashboard and demo login styling

INSTALLATION
1. Back up your current thriftstore_team folder.
2. Copy the five PHP/CSS files into:
   C:\Users\nuzha\Downloads\xamp\htdocs\thriftstore_team
3. Do not replace DBconnect.php or any teammate PHP files.
4. Open http://localhost/phpmyadmin
5. Select the thriftstore database.
6. Import dashboard_demo_seed.sql.
7. Open http://localhost/thriftstore_team/dashboard_demo_login.php
8. Choose Buyer, Seller or Admin.

IMPORTANT
- This is a LOCAL DEVELOPMENT DEMO only. It is intentionally restricted to localhost.
- The demo role selector does not authenticate a real user and has no password.
- Do not deploy dashboard_demo_login.php to a public server.
- dashboard.php reads the temporary session through dashboard_auth.php.
  When your teammate finishes the real login, replace the body of
  dashboard_current_user() in dashboard_auth.php so it returns:
  ['user_id' => (int)$_SESSION['user_id'],
   'role' => 'buyer'|'seller'|'admin',
   'name' => $_SESSION['name']]
  using your teammate's actual session variable names.
- The dashboard reads existing records. It does not create fake orders.
  Empty order/history sections are expected until real order records exist.
- Order-to-user and order-to-product relationships are detected from foreign
  keys and common column names. If the schema uses different names or has no
  foreign-key constraints, send the SHOW CREATE TABLE output for `order` and
  `includes` so the queries can be aligned exactly.

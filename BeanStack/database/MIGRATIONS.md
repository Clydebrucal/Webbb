# Database migrations

## Enable ingredient archiving

This migration adds the nullable `archived_at` column and its index. It does not modify ingredient stock, recipes, batches, transactions, or audit history. Archived ingredients are hidden from active inventory and ordering, but their history remains linked. From the Ingredients page, admins can restore archived ingredients or permanently delete selected archived ingredients when no recipe, batch, or transaction references remain. Any stock still on hand is removed with the ingredient and recorded in the audit log.

1. Back up the `beanstack` database and stop active BeanStack requests.
2. Run the migration using the PHP executable bundled with your XAMPP installation:

   ```powershell
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\add_ingredient_archiving.php'
   ```

3. Confirm the script reports completion before resuming the app. The migration is safe to rerun if the column or index already exists.

Do not run `remove_ingredient_archiving.php` with this application version. That migration is retained only for installations that intentionally remove ingredient archiving.

## Add product recipes and order records

This migration creates a separate catalog for the supplied sellable products, recipe rows, and minimal order/order-item tables. It also adds a nullable order reference to inventory transactions with a unique order-and-ingredient key so one confirmed order cannot record duplicate ingredient deductions. The new products have no recipes until an authorized user configures them.

The migration widens stock, batch, and transaction quantity columns from `DECIMAL(12,2)` to `DECIMAL(18,6)`. Existing numeric values are preserved at the same value with additional decimal places; it does not convert units, reconcile balances, change historical rows, or delete records. Existing inventory unit labels remain unchanged. Recipe entry can use compatible mass and volume units; bottle and can remain same-unit only unless capacities are explicitly established. The new order status supports draft, confirmed, and cancelled; cancellation does not restore stock.

Before running:

1. Back up the `beanstack` database and stop active BeanStack requests.
2. Confirm the live tables `ingredients`, `stock_batches`, `inventory_transactions`, and `users` use InnoDB and the quantity columns are still `DECIMAL(12,2)`.
3. Confirm the new tables (`products`, `product_recipes`, `orders`, `order_items`) do not already exist. The script refuses an unexpected or partially applied schema.
4. Run the migration using XAMPP PHP from the BeanStack project directory:

   ```powershell
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\create_recipes_and_orders.php'
   ```

5. Confirm the script reports completion and compare the existing ingredient balances, batch rows, and transaction count with the backup before resuming the app.

MariaDB DDL may auto-commit. If the script fails partway through, stop and inspect the schema; do not rerun it blindly. Restore from the pre-migration backup only if needed and approved.

## Add Gmail login addresses

This migration adds a unique email address to every user account. Supply a JSON object mapping every existing username to its assigned `@gmail.com` address. The migration refuses missing, invalid, or duplicate addresses, and is safe to rerun.

1. Back up the `beanstack` database and stop active BeanStack requests.
2. In PowerShell, set `BEANSTACK_EMAIL_MAP` to a JSON object covering all existing users, then run:

   ```powershell
   $env:BEANSTACK_EMAIL_MAP = '{"username1":"user1@gmail.com","username2":"user2@gmail.com"}'
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\add_user_gmail_addresses.php'
   Remove-Item Env:\BEANSTACK_EMAIL_MAP
   ```

3. Replace the example usernames and addresses with the accounts in the live database. Confirm the migration reports completion before resuming the app. New registrations also require a unique Gmail address.

## Allow Gmail addresses as usernames

New self-registered accounts use the normalized Gmail address for both `username` and `email`. This widens the username column to match the email column; existing usernames are preserved. The migration is safe to rerun.

1. Back up the `beanstack` database and stop active BeanStack requests.
2. Run the migration using XAMPP PHP from the BeanStack project directory:

   ```powershell
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\allow_email_usernames.php'
   ```

3. Confirm the script reports completion before resuming the app.

## Retire shift handover notes

The handover-note feature is retired. The migration below permanently drops `shift_handover_notes` and all notes in it. Historical audit-log entries are retained.

1. Back up the `beanstack` database if the notes may be needed later, and stop active BeanStack requests.
2. Run the drop migration with the XAMPP PHP executable:

   ```powershell
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\drop_shift_handover_notes.php'
   ```

3. Confirm it reports that the table was removed. It is safe to rerun if the table is already absent.

The old `migrate_shift_handover_is_read.php` and `add_per_user_message_deletion.php` scripts are retained as historical files only. Do not run them after the table is removed.

## Add the notification center

This migration creates the per-user `notifications` table. It does not alter or delete existing application records. Inventory alerts use the configured minimum stock, with critical stock at or below 1 unit and out-of-stock at zero. Recipe demand alerts compare the latest 7 days with the prior 7 days and require at least 5 recent orders and 35% growth. Weekly and account notifications are generated as users access the application; this is an in-app notification center, not email or push delivery.

1. Back up the `beanstack` database.
2. Stop active BeanStack requests while running the migration.
3. Run the script with the PHP executable bundled with your XAMPP installation:

   ```powershell
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\create_notifications.php'
   ```

4. Confirm the script reports that notifications are ready before using the updated application.

## Retire daily inventory checks

The application no longer uses the daily inventory checklist. The historical `create_daily_inventory_checks.php` migration is retained for reference and should not be run on this version. The removal migration below permanently drops the checklist table and its saved history; back up the database first and run it only if that history is no longer needed.

1. Back up the `beanstack` database and stop active BeanStack requests.
2. Run the drop migration with the XAMPP PHP executable:

   ```powershell
   & 'E:\Softwares\Xampp\php\php.exe' '.\database\migrations\drop_daily_inventory_checks.php'
   ```

3. Confirm the script reports that `daily_inventory_checks` was removed. The migration is safe to rerun if the table is already absent.


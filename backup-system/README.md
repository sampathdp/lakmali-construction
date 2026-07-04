# MySQL Backup System (Spaceship Hosting / Shared Hosting)

Automated system to backup MySQL databases to Google Drive daily.

## Structure
- `backup.php`: Core script.
- `config.php`: Configuration and environment variables.
- `credentials.json`: Google Service Account key (You must provide this).
- `backups/`: Temporary storage for SQL files.
- `logs/`: Execution logs.

## Setup Instructions

### 1. Google Drive API Setup (OAuth2)
1. Go to [Google Cloud Console](https://console.cloud.google.com/).
2. Create or select a project.
3. Enable **Google Drive API**.
4. Go to **APIs & Services** -> **OAuth consent screen**:
    - Choose **External**.
    - Fill in required app info (App name, support email, etc.).
    - In **Scopes**, add `.../auth/drive.file`.
    - In **Test users**, add your own Google email.
5. Go to **Credentials**:
    - Click **Create Credentials** -> **OAuth client ID**.
    - Select **Desktop app**.
    - Give it a name and click **Create**.
    - Copy your **Client ID** and **Client Secret**.

### 2. Generate Refresh Token
1. Update `config.php` with your `GDRIVE_CLIENT_ID` and `GDRIVE_CLIENT_SECRET`.
2. Open `backup-system/setup-oauth.php` in your browser (e.g., `http://localhost/DTech/backup-system/setup-oauth.php`).
3. Follow the link to authorize Google Drive.
4. Copy the **Refresh Token** provided and paste it into `config.php` as `GDRIVE_REFRESH_TOKEN`.
5. (Optional) Delete `setup-oauth.php` once you have your token for security.

### 3. Configure Database
Update `config.php` or set environment variables:
- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`
- `GDRIVE_FOLDER_ID` (The ID from the URL of your Google Drive folder)

### 4. Cron Job Setup
To run the backup daily at 2:00 AM, add this to your crontab:
```bash
0 2 * * * /usr/local/bin/php /home/username/public_html/backup-system/backup.php >> /home/username/public_html/backup-system/logs/cron.log 2>&1
```
*Note: Adjust the path to `php` and your script according to your hosting environment.*

## Security
- The `.gitignore` file prevents `credentials.json` and `vendor/` from being committed.
- Ensure the `logs/` and `backups/` directories are not accessible via web (use `.htaccess` or place outside `public_html`).

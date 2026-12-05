# KHAIB FOOTBALL
Browser football manager, first region Dagestan.
Production: https://football.khaib.ru
## Initial release
Public landing page and local-only club draft builder. No authentication, payment, real club ownership or match engine yet.
## Architecture
Only public/ is deployed. Database schema, tests, credentials and server source must not be published into the web root. PHP/MySQL backend planned; confirm hosting PHP and MySQL before migrations.
Nine proposed levels, starting at the lowest (Dagestan second league). All other levels remain inactive until sufficient clubs exist. All club/player names are fictional or user-created subject to moderation.
## Deploy
GitHub Actions uploads only public/ using FTP with configured secrets. A unique temporary probe must be retrievable from the exact HTTPS domain before any application files are changed. FTP is unencrypted; switch to verified FTPS or SFTP when available. No destructive mirroring. Version marker published after application files. Real secrets never commit.

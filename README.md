# SJSU Campus GeoGuessr

SJSU Campus GeoGuessr is a PHP web game that helps students and visitors learn the San Jose State University campus. Players explore a Street View location, place a pin on the campus map, and earn points based on how close their guess is. Accounts, games, scores, player statistics, and leaderboard results are stored in MySQL.

## Live deployment and test account

- **URL:** https://robertnicholson.info/cs174/team8
- **Test account:** username `Demo`, password `Spartan2026`

The test account already has finished games, so its profile statistics and game history can be reviewed right away. You can also register a new account from the Register page.

## Intended audience

- SJSU students, faculty, and staff
- Alumni and visitors interested in learning the campus

## Features

- Account registration, login, and logout
- Five-round games with a 60-second timer for each round
- Google Maps Street View and an interactive map for guesses
- Distance-based scoring and round-by-round results
- Player profiles, game history, statistics, and a leaderboard with time filters
- Session protections, password hashing, CSRF checks, and prepared database queries

## Requirements

- XAMPP for Windows, including Apache, MySQL, PHP, and phpMyAdmin
- PHP PDO MySQL extension (included with standard XAMPP PHP installations)
- A Google Maps API key with the Maps JavaScript API and Street View available for gameplay
- Internet access for Google Maps and Bootstrap assets loaded from their online services

No Composer or npm installation is required.

## Install and run locally with XAMPP

1. Copy or extract this project into XAMPP's web directory. For example:

   ```text
   C:\xampp\htdocs\CS174\final_project
   ```

2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.

3. Create the application database. Open `http://localhost/phpmyadmin/`, choose **New**, and create a database named `sjsu_geoguessr` with the `utf8mb4` character set/collation if available.

4. Select the new database in phpMyAdmin, choose **Import**, select `database/schema.sql`, and import it. This creates the tables and inserts the 25 campus locations. **The schema drops and recreates the application's tables. Do not import it again if you need to keep existing accounts or game data.**

5. In the project folder, copy `src/config.example.php` to `src/config.php`. Edit the `db` section in `src/config.php` with your local MySQL settings. Assuming you created the database named `sjsu_geoguessr` in step 3 and are using the default XAMPP MySQL account, the section should look like this:

   ```php
   'db' => [
       'host' => '127.0.0.1',
       'port' => 3306,
       'name' => 'sjsu_geoguessr',
       'user' => 'root',
       'pass' => '',
   ],
   ```

   If you chose a different database name or changed your MySQL username or password, use those values instead.

6. Set `google_maps_key` in `src/config.php` to a Google Maps API key with the required APIs enabled. Without a key, other pages can load, but Street View gameplay and map results will not work.

7. Open the application in a browser:

   ```text
   http://localhost/CS174/final_project/
   ```

   The project root redirects to `public/`; you can also open `http://localhost/CS174/final_project/public/` directly.

## Optional demo data

You can skip this section and register your own account in the app. To add sample accounts and finished scores to the leaderboard, first make sure Apache and MySQL are running in XAMPP, and that you completed the database and configuration steps above. Then open **Command Prompt** or **PowerShell** and run:

```powershell
cd C:\xampp\htdocs\CS174\final_project
C:\xampp\php\php.exe database\seed_demo.php
```

The terminal will print the usernames it created (`demo`, `sammy_spartan`, `tower_hall`, and `king_library`) and confirm that they all use the password `Spartan2026`. After the script finishes, open [http://localhost/CS174/final_project/](http://localhost/CS174/final_project/) to use the app and sign in with one of those accounts. The script deletes and recreates these four sample users and their games each time it runs.

## Main pages and workflow

- **Home** (`public/index.php`): instructions, start/continue game, and top players
- **Register / Log in** (`public/register.php`, `public/login.php`): create an account or sign in
- **Game** (`public/game.php`): play timed rounds, place a map pin, and submit guesses
- **Results** (`public/results.php`): review scores and guesses for a finished game
- **Profile** (`public/profile.php`): view statistics and recent games
- **Leaderboard** (`public/leaderboard.php`): compare best finished-game scores
- **Log out** (`public/logout.php`): end the current session

To play, register or log in, start a game, explore each Street View scene, click the map to place a guess, and submit it before the timer expires. Complete all five rounds to save a finished game for profile statistics and leaderboard rankings.

## Testing and verification

1. Confirm Apache and MySQL are running and the home page loads.
2. Register a new account, log in, and log out.
3. With a valid Google Maps key, play a full game and verify each round's score and final results.
4. Check that the finished game appears in the profile history and leaderboard.
5. Optionally seed demo data and verify sample scores appear on the leaderboard.

## Data model

The schema in `database/schema.sql` defines four tables: `users` stores accounts and password hashes; `locations` stores campus building coordinates; `games` stores each player's game and total score; and `rounds` stores each round's location, guess, distance, and score. Foreign keys connect users to games and games to rounds.

## Configuration and security

- `src/config.example.php` is the template for local configuration. Keep `src/config.php` and `src/config.local.php` private; they are excluded by `.gitignore`.
- Keep database passwords and Google API keys out of source control and public documentation. Restrict the Google API key to the needed APIs and, where supported, to the local or deployment site.
- The application stores password hashes, uses PDO prepared statements, and applies CSRF checks to state-changing forms and game API requests.
- Set `debug` to `false` for deployment. Debug mode may display detailed errors.
- For a public deployment, configure a dedicated database user with only the permissions the application needs. Do not use the XAMPP `root` account.

## Dependencies and credits

- PHP and MySQL are provided by XAMPP for local development.
- Bootstrap 5.3.3 CSS and JavaScript are loaded from jsDelivr: [Bootstrap](https://getbootstrap.com/), [jsDelivr](https://www.jsdelivr.com/).
- Google Maps JavaScript API provides the interactive map and Street View: [Google Maps Platform](https://developers.google.com/maps).
- Campus building names and coordinates are seeded in `database/schema.sql`.

## Known limitations

- Gameplay requires a working Google Maps API key, enabled billing if required by the account, and internet access. Google Maps usage may incur charges under Google's current pricing and account terms.
- The game covers a fixed set of 25 SJSU campus locations and currently uses five rounds per game.
- The schema import is destructive to existing application tables; back up data before re-importing it.
- This project does not include an automated test suite.

## Team

**Team 8**

- Aaron Chen — Interactive campus map
- David Huynh — Game logic and scoring
- Cong Si Van — Backend and database
- Leonardo Garcia — Frontend, page design, and application integration

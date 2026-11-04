# SJSU Campus GeoGuessr

SJSU Campus GeoGuessr is a GeoGuessr-style web application centered on the San José State University campus. Players identify campus locations using an interactive map and earn points based on the accuracy of their guesses.

The application is designed to help students become more familiar with campus buildings, landmarks, and services while providing an enjoyable and competitive experience through scores, statistics, and a leaderboard.

## Intended Users

- San José State University students
- SJSU faculty and staff
- SJSU alumni
- Visitors interested in learning about the campus

## Planned Features

- User registration and login
- Interactive SJSU campus map
- Random campus locations for each round
- Map-based location guesses
- Distance-based scoring
- Multiple rounds per game
- Countdown timer during gameplay
- Results for each round and the overall game
- Saved scores and player statistics
- Leaderboard rankings
- Profile information and game history

## Planned Pages

### Login and Registration

Allows users to log in to an existing account or create a new account using a username, email address, and password.

### Home

Introduces the game and provides navigation to start a game, view the leaderboard, and open the user profile.

### Game

Displays an image of an SJSU campus location and an interactive map where the player selects a guessed location. A countdown timer shows how much time remains in the round.

### Results

Displays the player’s score, the correct location, the submitted guess, and a summary of the results for each round.

### Profile

Displays the player’s username, profile information, game statistics, scores, and account security options.

### Leaderboard

Displays users ranked by their highest scores, along with their usernames and placement.

## How the Game Works

1. The user registers for an account or logs in.
2. The user starts a new game.
3. The application displays an image of a randomly selected SJSU campus location.
4. The user selects the guessed location on the interactive map.
5. The application calculates the distance between the guess and the correct location.
6. The user receives points based on the accuracy of the guess.
7. The game continues through multiple rounds.
8. The final score and round-by-round results are displayed.
9. The final score is saved to the database and can be used for player statistics and leaderboard rankings.

## Technology Stack

- **Frontend:** HTML, CSS, JavaScript, and Bootstrap
- **Backend:** PHP
- **Database:** MySQL
- **Map tools:** Leaflet.js with Google Maps API or OpenStreetMap
- **Version control:** Git and GitHub

PHP will handle user accounts, game sessions, scoring, and database operations. JavaScript will provide map interaction and allow players to submit their guesses.

## Team

**Team 8**

- Aaron Chen - Interactive campus map
- David Huynh - Game logic and scoring
- Cong Si Van - Backend and database
- Leonardo Garcia - Frontend, page design, and application integration

## Project Status

This project is currently in development.
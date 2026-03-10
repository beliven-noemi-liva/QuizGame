# QuizGame Real-Time 

An interactive web application for managing real-time multiplayer quizzes. The system includes an admin panel for the host to present questions, and a reactive interface for players competing to claim and answer them correctly.

## Technologies Used

* **Backend:** Laravel 11
* **Frontend:** Vue.js 3 integrated via Inertia.js
* **Styling:** Tailwind CSS
* **Real-Time:** Laravel Reverb and Laravel Echo (WebSockets) to manage concurrency, notifications, and timers, eliminating the overhead of database polling.

## Game Rules & Dynamics

* **Main Flow:** The host (admin) selects and launches a single question. The system notifies all connected players in real-time and starts a **30-second** countdown.
* **Claiming (Automated Race Condition):** The first player to claim the answer stops the global timer and gains the exclusive right to answer. Other players are shown a visual block/feedback.
* **Verification:** The host verifies the typed answer submitted by the player.
    * **Correct:** The player scores 1 point.
    * **Incorrect:** The player is eliminated for that specific round, and the remaining players get a new **10-second** timer to claim the question.
* **Win Condition:** The session ends as soon as one of the players reaches **5 points**.

## System Requirements

* PHP 8.2 or higher
* Composer
* Node.js and npm
* A database supported by Laravel (e.g., MySQL, SQLite)

## Local Installation & Setup

1. Clone or download the project and navigate to the root folder:   cd quiz-game
2. Install backend and frontend dependencies:  composer install | npm install
3. Configure environment variables: cp .env.example .env
4. Run migrations to structure the database: php artisan migrate
5. Start local processes: php artisan serve | npm run dev | php artisan reverb:start
6. Play! Open your browser to http://localhost:8000. Register a user as admin to control the game, and open it on different tabs/browsers with player users to test the real-time concurrency.

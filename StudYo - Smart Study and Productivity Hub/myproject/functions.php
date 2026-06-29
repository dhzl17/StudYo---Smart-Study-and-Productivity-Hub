<?php
// functions.php

require_once 'db.php';

/**
 * Updates the daily summary cache when a study session is completed.
 * This function is called by logSession.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @param int $minutes The duration of the study session.
 * @return void
 */
function updateDailySummaryForSession(PDO $pdo, int $userId, int $minutes): void {
    $sql = "
        INSERT INTO daily_summary (user_id, summary_date, focus_minutes, has_activity)
        VALUES (?, CURDATE(), ?, TRUE)
        ON DUPLICATE KEY UPDATE
            focus_minutes = focus_minutes + VALUES(focus_minutes),
            has_activity = TRUE;
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $minutes]);
}

/**
 * Logs a completed study session and updates the daily summary cache.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @param int $minutes Duration of the session in minutes.
 * @param string $category The category of the study session.
 * @return bool True on success, false on failure.
 */
function logSession(PDO $pdo, int $userId, int $minutes, string $category = 'General'): bool {
    $pdo->beginTransaction();
    try {
        // 1. Insert the session into the study_sessions table
        $sql1 = "
            INSERT INTO study_sessions (user_id, session_date, work_minutes, category, is_completed)
            VALUES (?, CURDATE(), ?, ?, TRUE);
        ";
        $stmt1 = $pdo->prepare($sql1);
        $stmt1->execute([$userId, $minutes, $category]);

        // 2. Update/Insert the daily summary
        updateDailySummaryForSession($pdo, $userId, $minutes);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        // In a real app, you should log this error
        error_log("logSession failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Updates a task's status and adjusts the daily summary cache accordingly.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user performing the action.
 * @param int $taskId The ID of the task to update.
 * @param bool $isDone The new status of the task (true for done, false for not done).
 * @return array An array with 'success' => bool and 'message' => string.
 */
function updateTaskStatus(PDO $pdo, int $userId, int $taskId, bool $isDone): array {
    $pdo->beginTransaction();
    try {
        // 1. Get the current status and owner of the task
        $stmt = $pdo->prepare("SELECT is_done FROM tasks WHERE task_id = ? AND user_id = ?");
        $stmt->execute([$taskId, $userId]);
        $task = $stmt->fetch();

        if (!$task) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Task not found or permission denied.'];
        }

        $currentStatus = (bool)$task['is_done'];

        // If the status is not changing, do nothing.
        if ($currentStatus === $isDone) {
            $pdo->commit();
            return ['success' => true, 'message' => 'No change in status.'];
        }

        // 2. Update the task status
        $stmt = $pdo->prepare("UPDATE tasks SET is_done = ? WHERE task_id = ?");
        $stmt->execute([$isDone, $taskId]);
        
        // 3. Determine the change for the tasks_completed counter
        $change = $isDone ? 1 : -1;

        // 4. Update the daily summary for today's date
        $sql = "
            INSERT INTO daily_summary (user_id, summary_date, tasks_completed, has_activity)
            VALUES (?, CURDATE(), ?, TRUE)
            ON DUPLICATE KEY UPDATE
                tasks_completed = tasks_completed + VALUES(tasks_completed),
                has_activity = TRUE;
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $change]);

        $pdo->commit();
        return ['success' => true, 'message' => 'Task status updated successfully.'];

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("updateTaskStatus failed: " . $e->getMessage());
        return ['success' => false, 'message' => 'An internal error occurred.'];
    }
}


/**
 * Fetches all dashboard statistics for a given user.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @return array The aggregated dashboard stats.
 */
function getDashboardStats(PDO $pdo, int $userId): array {
    $stats = [];

    // Get Username
    $userStmt = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
    $userStmt->execute([$userId]);
    $stats['username'] = $userStmt->fetchColumn() ?: 'User';

    // 1. Current Streak
    $sql1 = "
        WITH DateSeries AS (
            SELECT CURDATE() - INTERVAL (a.a + (10 * b.a) + (100 * c.a)) DAY AS generated_date
            FROM (SELECT 0 AS a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) AS a
            CROSS JOIN (SELECT 0 AS a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) AS b
            CROSS JOIN (SELECT 0 AS a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) AS c
        ),
        UserActivity AS (
            SELECT DISTINCT summary_date FROM daily_summary WHERE user_id = ? AND has_activity = TRUE AND summary_date <= CURDATE()
        ),
        ConsecutiveDates AS (
            SELECT generated_date, (SELECT MAX(ua.summary_date) FROM UserActivity ua WHERE ua.summary_date <= ds.generated_date) as last_activity
            FROM DateSeries ds
            WHERE ds.generated_date <= CURDATE()
        )
        SELECT COUNT(*) as current_streak FROM ConsecutiveDates
        WHERE generated_date = last_activity
    ";
    $stmt1 = $pdo->prepare($sql1);
    $stmt1->execute([$userId]);
    $stats['current_streak'] = $stmt1->fetchColumn() ?: 0;


    // 2. Dashboard Summary Cards
    $sql2 = "
        SELECT 
            COALESCE(SUM(focus_minutes), 0) AS total_focus_minutes,
            (SELECT COUNT(*) FROM study_sessions WHERE user_id = ? AND is_completed = TRUE) AS total_sessions,
            (SELECT COUNT(DISTINCT summary_date) FROM daily_summary WHERE user_id = ? AND has_activity = TRUE AND summary_date >= CURDATE() - INTERVAL 30 DAY) AS active_days_last_30
        FROM daily_summary
        WHERE user_id = ?;
    ";
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute([$userId, $userId, $userId]);
    $cardData = $stmt2->fetch();
    $stats['focus_hours'] = floor($cardData['total_focus_minutes'] / 60);
    $stats['focus_minutes_remainder'] = $cardData['total_focus_minutes'] % 60;
    $stats['total_sessions'] = (int)$cardData['total_sessions'];
    $stats['active_days_last_30'] = (int)$cardData['active_days_last_30'];


    // 3. Weekly Progress Bar (Tasks Completed vs Total)
    $sql3 = "
        SELECT 
            COUNT(task_id) AS total_tasks,
            SUM(CASE WHEN is_done = TRUE THEN 1 ELSE 0 END) AS completed_tasks
        FROM tasks
        WHERE user_id = ?
          AND created_at >= CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY;
    ";
    $stmt3 = $pdo->prepare($sql3);
    $stmt3->execute([$userId]);
    $task_progress = $stmt3->fetch();
    $stats['weekly_progress'] = [
        'completed' => (int)($task_progress['completed_tasks'] ?? 0),
        'total' => (int)($task_progress['total_tasks'] ?? 0)
    ];


    // 4. Daily Study Hours Chart (Last 14 days)
    $sql4 = "
        SELECT 
            d.dt AS `date`,
            COALESCE(SUM(s.work_minutes) / 60.0, 0) AS hours
        FROM (
            SELECT CURDATE() - INTERVAL n DAY as dt
            FROM (
                SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
            ) a
        ) d
        LEFT JOIN study_sessions s 
            ON s.session_date = d.dt AND s.user_id = ? AND s.is_completed = TRUE
        GROUP BY d.dt
        ORDER BY d.dt ASC;
    ";
    $stmt4 = $pdo->prepare($sql4);
    $stmt4->execute([$userId]);
    $stats['daily_study_chart'] = $stmt4->fetchAll(PDO::FETCH_ASSOC);


    // 5. Task Completion Rate (Last 30 days)
    $sql5 = "
        SELECT 
            ROUND(100.0 * COALESCE(SUM(CASE WHEN is_done THEN 1 ELSE 0 END), 0) / NULLIF(COUNT(*), 0), 1) AS completion_rate_percent
        FROM tasks
        WHERE user_id = ?
          AND created_at >= CURDATE() - INTERVAL 30 DAY;
    ";
    $stmt5 = $pdo->prepare($sql5);
    $stmt5->execute([$userId]);
    $stats['task_completion_rate_30d'] = (float)($stmt5->fetchColumn() ?: 0);

    return $stats;
}

/**
 * Registers a new user.
 *
 * @param PDO $pdo The database connection.
 * @param string $username
 * @param string $email
 * @param string $password
 * @return array Result array with success status and message.
 */
function registerUser(PDO $pdo, string $username, string $email, string $password): array {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'A user with this email already exists.'];
    }

    // Hash the password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $sql = "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$username, $email, $passwordHash])) {
        return ['success' => true, 'message' => 'Registration successful! Please log in.'];
    } else {
        return ['success' => false, 'message' => 'An error occurred during registration.'];
    }
}

/**
 * Logs a user in by verifying credentials and starting a session.
 *
 * @param PDO $pdo The database connection.
 * @param string $email
 * @param string $password
 * @return array Result array with success status and message.
 */
function loginUser(PDO $pdo, string $email, string $password): array {
    $stmt = $pdo->prepare("SELECT user_id, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Set user ID in the session that's already started in api.php
        $_SESSION['user_id'] = (int)$user['user_id'];
        
        return ['success' => true, 'message' => 'Login successful!'];
    } else {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }
}

/**
 * Creates a new task for a given user.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @param string $title The title of the task.
 * @param ?string $dueDate The due date of the task (optional).
 * @return array Result array with success status, message, and new task ID.
 */
function createTask(PDO $pdo, int $userId, string $title, ?string $dueDate): array {
    // Basic validation
    if (empty($title)) {
        return ['success' => false, 'message' => 'Task title cannot be empty.'];
    }

    try {
        $sql = "INSERT INTO tasks (user_id, title, due_date) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        // Execute the query
        $stmt->execute([$userId, $title, $dueDate]);
        
        // Get the ID of the new task
        $newTaskId = $pdo->lastInsertId();

        return [
            'success' => true,
            'message' => 'Task created successfully.',
            'task_id' => $newTaskId
        ];
    } catch (Exception $e) {
        error_log("createTask failed: " . $e->getMessage());
        return ['success' => false, 'message' => 'An internal error occurred while creating the task.'];
    }
}

/**
 * Deletes a task for a given user.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @param int $taskId The ID of the task to delete.
 * @return array Result array with success status and message.
 */
function deleteTask(PDO $pdo, int $userId, int $taskId): array {
    try {
        $sql = "DELETE FROM tasks WHERE task_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$taskId, $userId]);

        //rowCount() can check if a row was actually deleted.
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Task deleted successfully.'];
        } else {
            return ['success' => false, 'message' => 'Task not found or permission denied.'];
        }
    } catch (Exception $e) {
        error_log("deleteTask failed: " . $e->getMessage());
        return ['success' => false, 'message' => 'An internal error occurred.'];
    }
}

/**
 * Fetches all tasks for a given user.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @return array An array of tasks.
 */
function getTasks(PDO $pdo, int $userId): array {
    try {
        $sql = "SELECT task_id, title, due_date, is_done FROM tasks WHERE user_id = ? ORDER BY created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("getTasks failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Updates the username for a given user.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @param string $newUsername The new username.
 * @return array Result array with success status and message.
 */
function updateUsername(PDO $pdo, int $userId, string $newUsername): array {
    if (empty($newUsername)) {
        return ['success' => false, 'message' => 'Username cannot be empty.'];
    }

    try {
        $sql = "UPDATE users SET username = ? WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$newUsername, $userId]);

        return ['success' => true, 'message' => 'Username updated successfully.'];
    } catch (Exception $e) {
        error_log("updateUsername failed: " . $e->getMessage());
        return ['success' => false, 'message' => 'An internal error occurred.'];
    }
}

/**
 * Fetches all analytics data for a given user.
 *
 * @param PDO $pdo The database connection.
 * @param int $userId The user's ID.
 * @return array The aggregated analytics stats.
 */
function getAnalyticsData(PDO $pdo, int $userId): array {
    $stats = [];

    // 1. Summary Box Data (Total Focus, Sessions, Active Days)
    $sql1 = "
        SELECT 
            COALESCE(SUM(focus_minutes), 0) AS total_focus_minutes,
            (SELECT COUNT(*) FROM study_sessions WHERE user_id = ? AND is_completed = TRUE) AS total_sessions,
            (SELECT COUNT(DISTINCT summary_date) FROM daily_summary WHERE user_id = ? AND has_activity = TRUE) AS total_active_days
        FROM daily_summary
        WHERE user_id = ?;
    ";
    $stmt1 = $pdo->prepare($sql1);
    $stmt1->execute([$userId, $userId, $userId]);
    $summaryData = $stmt1->fetch();
    $stats['total_focus_minutes'] = (int)$summaryData['total_focus_minutes'];
    $stats['total_sessions'] = (int)$summaryData['total_sessions'];
    $stats['total_active_days'] = (int)$summaryData['total_active_days'];

    // 2. Best Streak
    $sql2 = "
        WITH UserActivity AS (
            SELECT DISTINCT summary_date,
                   ROW_NUMBER() OVER (ORDER BY summary_date) as rn
            FROM daily_summary
            WHERE user_id = ? AND has_activity = TRUE
        ),
        Streaks AS (
            SELECT summary_date,
                   DATE_SUB(summary_date, INTERVAL rn DAY) as streak_group
            FROM UserActivity
        )
        SELECT COALESCE(MAX(streak_length), 0) as best_streak
        FROM (
            SELECT streak_group, COUNT(*) as streak_length
            FROM Streaks
            GROUP BY streak_group
        ) AS FinalStreaks;
    ";
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute([$userId]);
    $stats['best_streak'] = $stmt2->fetchColumn() ?: 0;

    // 3. Task Completion Donut Chart
    $sql3 = "
        SELECT
            COUNT(task_id) AS total_tasks,
            COALESCE(SUM(CASE WHEN is_done = TRUE THEN 1 ELSE 0 END), 0) AS completed_tasks
        FROM tasks
        WHERE user_id = ?;
    ";
    $stmt3 = $pdo->prepare($sql3);
    $stmt3->execute([$userId]);
    $taskData = $stmt3->fetch();
    $stats['task_stats'] = [
        'completed' => (int)($taskData['completed_tasks'] ?? 0),
        'total' => (int)($taskData['total_tasks'] ?? 0)
    ];

    // 4. Daily Study Hours Chart (Last 14 days) - Reusing logic from dashboard
    $sql4 = "
        SELECT 
            d.dt AS `date`,
            COALESCE(SUM(s.work_minutes) / 60.0, 0) AS hours
        FROM (
            SELECT CURDATE() - INTERVAL n DAY as dt
            FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13) a
        ) d
        LEFT JOIN study_sessions s ON s.session_date = d.dt AND s.user_id = ? AND s.is_completed = TRUE
        GROUP BY d.dt
        ORDER BY d.dt ASC;
    ";
    $stmt4 = $pdo->prepare($sql4);
    $stmt4->execute([$userId]);
    $stats['daily_study_chart'] = $stmt4->fetchAll(PDO::FETCH_ASSOC);

    return $stats;
}


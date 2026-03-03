<?php
session_start();
require_once 'config.php';

// Ensure the user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// Get user data
$email = $_SESSION['email'];
$sql = "SELECT * FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle mood logging
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the selected emotions and notes
    $selected_emotions = $_POST['emotions'] ?? [];
    $note = $_POST['note'] ?? '';
    $date = date('Y-m-d');

    // Combine the emotions and get the resulting emotion
    $resulting_emotion = getResultingEmotion($selected_emotions);

    // Insert the mood log with the combined emotion result
    $insert_sql = "INSERT INTO mood_logs (user_id, mood, note, date) VALUES ((SELECT id FROM users WHERE email = ?), ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("ssss", $email, $resulting_emotion, $note, $date);
    $insert_stmt->execute();

    // Redirect to avoid re-submitting the form
    header("Location: user_page.php");
    exit();
}

// Fetch mood logs
$mood_logs_sql = "SELECT * FROM mood_logs WHERE user_id = (SELECT id FROM users WHERE email = ?) ORDER BY date DESC";
$mood_logs_stmt = $conn->prepare($mood_logs_sql);
$mood_logs_stmt->bind_param("s", $email);
$mood_logs_stmt->execute();
$mood_logs = $mood_logs_stmt->get_result();

// Function to get the resulting emotion based on selected emotions
function getResultingEmotion($emotions) {
    // Define the emotion categories
    $positive_emotions = ['😊', '😌', '🤩']; // Happy, Calm, Excited
    $negative_emotions = ['😢', '😡', '😨', '🤢', '😰']; // Sad, Angry, Afraid, Disgusted, Anxious

    // Count positive and negative emotions
    $P = 0; // Positive emotions
    $N = 0; // Negative emotions

    foreach ($emotions as $emotion) {
        if (in_array($emotion, $positive_emotions)) {
            $P++;
        } elseif (in_array($emotion, $negative_emotions)) {
            $N++;
        }
    }

    // Total number of emotions
    $C = $P + $N;

    // Determine the mood based on the emotion balance
    if ($P > $N) {
        // Positive dominant moods
        if ($C <= 3) {
            $mood = "Energized / Inspired";
        } elseif ($C <= 5) {
            $mood = "Emotionally Charged";
        } else {
            $mood = "Overstimulated Positive";
        }
    } elseif ($P == $N) {
        // Balanced moods
        if ($C <= 3) {
            $mood = "Mixed / Conflicted";
        } elseif ($C <= 5) {
            $mood = "Inner Turmoil";
        } else {
            $mood = "Emotional Chaos";
        }
    } else {
        // Negative dominant moods
        if ($C <= 3) {
            $mood = "Distressed";
        } elseif ($C <= 5) {
            $mood = "Overwhelmed";
        } else {
            $mood = "Emotional Flooding";
        }
    }

    // Add dominant emotion modifier
    $dominant_emotion = '';
    if ($P > $N) {
        $dominant_emotion = " (Excitement-dominant)"; // Modify based on the strongest positive emotion
    } elseif ($P == $N) {
        $dominant_emotion = " (Mixed-dominant)"; // Modify based on balance
    } else {
        $dominant_emotion = " (Fear-dominant)"; // Modify based on the strongest negative emotion
    }

    // Final mood output
    return $mood . $dominant_emotion;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MoodMate - User Page</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="user-page">

    <div class="container">
        <header>
            <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h1>
            <a href="logout.php" class="logout">Logout</a>
        </header>

        <section class="mood-log">
            <h2>Log Your Mood</h2>
            <form method="POST" action="user_page.php">
    <label for="mood">Select Your Emotions:</label>
    <div class="emotions">
        <input type="checkbox" name="emotions[]" value="😊" id="happy">
        <label for="happy">Happy</label>

        <input type="checkbox" name="emotions[]" value="😢" id="sad">
        <label for="sad">Sad</label>

        <input type="checkbox" name="emotions[]" value="😡" id="angry">
        <label for="angry">Angry</label>

        <input type="checkbox" name="emotions[]" value="😨" id="afraid">
        <label for="afraid">Afraid</label>

        <input type="checkbox" name="emotions[]" value="🤢" id="disgusted">
        <label for="disgusted">Disgusted</label>

        <input type="checkbox" name="emotions[]" value="😌" id="calm">
        <label for="calm">Calm</label>

        <input type="checkbox" name="emotions[]" value="😰" id="anxious">
        <label for="anxious">Anxious</label>

        <input type="checkbox" name="emotions[]" value="🤩" id="excited">
        <label for="excited">Excited</label>
    </div>

    <button type="submit">Log Mood</button>
</form>
        </section>

        <section class="mood-history">
            <h2>Your Mood History</h2>
            <?php if ($mood_logs->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Mood</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $mood_logs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($log['date']); ?></td>
                                <td><?php echo htmlspecialchars($log['mood']); ?></td>
                                <td><?php echo htmlspecialchars($log['note']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No mood logs found. Start logging your mood!</p>
            <?php endif; ?>
        </section>
    </div>

</body>
</html>
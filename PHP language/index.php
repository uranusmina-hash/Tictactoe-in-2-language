<?php
// File: index.php
// Purpose: The game logic for the neon Tic Tac Toe and the page it prints.
// It reads the button that was pressed, updates the game saved in the session, and shows the board.
// Start the session so game state survives between page loads.
session_start();

// How many marks in a row are needed to win for each grid size.
const WIN_LENGTH_BY_SIZE = [3 => 3, 6 => 4, 9 => 5, 11 => 5];

// The four directions to check from a move: right, down, down-right, down-left.
const DIRECTIONS = [[0, 1], [1, 0], [1, 1], [1, -1]];

function resetScores() {
    $_SESSION["scoreX"] = 0;
    $_SESSION["scoreO"] = 0;
    $_SESSION["scoreDraw"] = 0;
}

// Reset the board but keep the scores.
function startGame() {
    $_SESSION["board"] = array_fill(0, $_SESSION["size"] * $_SESSION["size"], "");
    $_SESSION["isXTurn"] = true;
    $_SESSION["isGameOver"] = false;
    $_SESSION["winCells"] = [];
}

// Collect the cells with the same mark in a row, in both ways along one direction.
function getRun($board, $size, $index, $rowStep, $colStep) {
    $mark = $board[$index];
    $row = intdiv($index, $size);
    $col = $index % $size;
    $run = [$index];

    foreach ([1, -1] as $way) {
        $nextRow = $row + $rowStep * $way;
        $nextCol = $col + $colStep * $way;
        while (
            $nextRow >= 0 && $nextRow < $size &&
            $nextCol >= 0 && $nextCol < $size &&
            $board[$nextRow * $size + $nextCol] === $mark
        ) {
            $run[] = $nextRow * $size + $nextCol;
            $nextRow += $rowStep * $way;
            $nextCol += $colStep * $way;
        }
    }
    return $run;
}

// Return the winning cells after a move, or an empty array when there is no win.
function findWinCells($board, $size, $winLength, $index) {
    foreach (DIRECTIONS as [$rowStep, $colStep]) {
        $run = getRun($board, $size, $index, $rowStep, $colStep);
        if (count($run) >= $winLength) return $run;
    }
    return [];
}

// Put the current player's mark on the board and update the game state.
function placeMark($index, $winLength) {
    $_SESSION["board"][$index] = $_SESSION["isXTurn"] ? "X" : "O";
    $_SESSION["winCells"] = findWinCells($_SESSION["board"], $_SESSION["size"], $winLength, $index);

    $hasWinner = count($_SESSION["winCells"]) > 0;
    // in_array needs true as the third value so "" is compared strictly.
    $isBoardFull = !in_array("", $_SESSION["board"], true);

    if ($hasWinner) {
        $_SESSION["isGameOver"] = true;
        if ($_SESSION["isXTurn"]) $_SESSION["scoreX"]++;
        else $_SESSION["scoreO"]++;
    } elseif ($isBoardFull) {
        $_SESSION["isGameOver"] = true;
        $_SESSION["scoreDraw"]++;
    } else {
        // The game continues, so hand the turn to the other player.
        $_SESSION["isXTurn"] = !$_SESSION["isXTurn"];
    }
}

// Check if a mark placed on this cell would win the game.
// The board is passed by value, so this test does not change the real board.
function wouldWin($board, $size, $winLength, $index, $mark) {
    $board[$index] = $mark;
    return count(findWinCells($board, $size, $winLength, $index)) > 0;
}

// Check if any neighbor of a cell already has a mark.
function hasNeighbor($board, $size, $index) {
    $row = intdiv($index, $size);
    $col = $index % $size;
    for ($rowStep = -1; $rowStep <= 1; $rowStep++) {
        for ($colStep = -1; $colStep <= 1; $colStep++) {
            $nextRow = $row + $rowStep;
            $nextCol = $col + $colStep;
            $isInside = $nextRow >= 0 && $nextRow < $size && $nextCol >= 0 && $nextCol < $size;
            if ($isInside && $board[$nextRow * $size + $nextCol] !== "") return true;
        }
    }
    return false;
}

// The computer's choice: win if it can, block X if needed, then take the center or a cell near other marks.
function pickComputerMove($board, $size, $winLength) {
    $emptyCells = array_keys($board, "", true);

    foreach ($emptyCells as $index) {
        if (wouldWin($board, $size, $winLength, $index, "O")) return $index;
    }
    foreach ($emptyCells as $index) {
        if (wouldWin($board, $size, $winLength, $index, "X")) return $index;
    }

    $center = intdiv($size, 2) * $size + intdiv($size, 2);
    if ($board[$center] === "") return $center;

    $nearCells = array_values(array_filter($emptyCells, function ($index) use ($board, $size) {
        return hasNeighbor($board, $size, $index);
    }));
    $choices = count($nearCells) > 0 ? $nearCells : $emptyCells;
    return $choices[array_rand($choices)];
}

// First visit: use a 3x3 board for two players and start the first game.
if (!isset($_SESSION["board"])) {
    $_SESSION["size"] = 3;
    $_SESSION["isVsComputer"] = false;
    resetScores();
    startGame();
}

// A POST request means the user pressed a button on the page.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["mode"])) {
        $_SESSION["isVsComputer"] = $_POST["mode"] === "computer";
        resetScores();
        startGame();
    } elseif (isset($_POST["size"])) {
        $newSize = (int) $_POST["size"];
        // Only accept the grid sizes the game supports.
        if (array_key_exists($newSize, WIN_LENGTH_BY_SIZE)) {
            $_SESSION["size"] = $newSize;
            resetScores();
            startGame();
        }
    } elseif (isset($_POST["newGame"])) {
        startGame();
    } elseif (isset($_POST["cell"])) {
        $size = $_SESSION["size"];
        $winLength = WIN_LENGTH_BY_SIZE[$size];
        // Form values arrive as text, so convert to a number.
        $index = (int) $_POST["cell"];
        // Check the move on the server, because a form value can be changed by the user.
        $isValidMove = $index >= 0 && $index < $size * $size
            && !$_SESSION["isGameOver"]
            && $_SESSION["board"][$index] === "";

        if ($isValidMove) {
            placeMark($index, $winLength);

            // In computer mode the computer answers in the same request.
            $shouldComputerPlay = $_SESSION["isVsComputer"] && !$_SESSION["isGameOver"];
            if ($shouldComputerPlay) {
                placeMark(pickComputerMove($_SESSION["board"], $size, $winLength), $winLength);
            }
        }
    }
    // Redirect so refreshing the page does not repeat the move.
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// Copy session values into short variables for the page below.
$size = $_SESSION["size"];
$winLength = WIN_LENGTH_BY_SIZE[$size];
$isVsComputer = $_SESSION["isVsComputer"];
$board = $_SESSION["board"];
$isXTurn = $_SESSION["isXTurn"];
$isGameOver = $_SESSION["isGameOver"];
$winCells = $_SESSION["winCells"];
$hasWinner = count($winCells) > 0;

// Build the message shown above the board.
if ($hasWinner) {
    $statusText = $board[$winCells[0]] . " wins!";
} elseif ($isGameOver) {
    $statusText = "It's a draw";
} elseif ($isVsComputer) {
    $statusText = "Your turn (X)";
} else {
    $statusText = ($isXTurn ? "X" : "O") . "'s turn";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<!-- Makes the page fit the screen width on phones -->
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tic Tac Toe Neon</title>
<!-- Load the neon styling from the separate CSS file -->
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
<h1>Tic Tac Toe</h1>

<!-- Each button sends its name and value to PHP when pressed -->
<!-- Buttons to choose between two players and playing against the computer -->
<form method="post" class="options">
<button class="chip<?= !$isVsComputer ? " active" : "" ?>" name="mode" value="two">2 Players</button>
<button class="chip<?= $isVsComputer ? " active" : "" ?>" name="mode" value="computer">vs Computer</button>
</form>

<!-- One button for each grid size, and the chosen size glows -->
<form method="post" class="options">
<?php foreach (WIN_LENGTH_BY_SIZE as $sizeOption => $length): ?>
<button class="chip<?= $sizeOption === $size ? " active" : "" ?>" name="size" value="<?= $sizeOption ?>"><?= $sizeOption ?>x<?= $sizeOption ?></button>
<?php endforeach; ?>
</form>

<!-- Shows how many marks in a row are needed to win -->
<p id="rule">Align <?= $winLength ?> in a row to win</p>

<!-- Shows whose turn it is, or the result of the game -->
<p id="status"><?= $statusText ?></p>

<!-- Every cell is a submit button in one form. Pressing it sends its value as "cell" -->
<!-- The loop prints size x size buttons, and a taken cell or a finished game disables the button -->
<form method="post" class="board" style="--size: <?= $size ?>">
<?php for ($index = 0; $index < $size * $size; $index++): ?>
<button
    class="cell<?= in_array($index, $winCells, true) ? " win" : "" ?>"
    name="cell"
    value="<?= $index ?>"
    data-mark="<?= $board[$index] ?>"
    <?= ($isGameOver || $board[$index] !== "") ? "disabled" : "" ?>
><?= $board[$index] ?></button>
<?php endfor; ?>
</form>

<!-- The score counters for X, draws, and O, read from the session -->
<div class="scores">
<span>X: <b><?= $_SESSION["scoreX"] ?></b></span>
<span>Draws: <b><?= $_SESSION["scoreDraw"] ?></b></span>
<span>O: <b><?= $_SESSION["scoreO"] ?></b></span>
</div>

<!-- Clears the board and starts a new round, keeping the scores -->
<form method="post">
<button class="reset" name="newGame" value="1">New game</button>
</form>
</main>
</body>
</html>

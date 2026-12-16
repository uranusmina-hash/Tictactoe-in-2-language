// File: script.js
// Purpose: The game logic for the neon Tic Tac Toe: board state, win checks, the computer player, and drawing the page.

// How many marks in a row are needed to win for each grid size.
const winLengthBySize = {3: 3, 6: 4, 9: 5, 11: 5};

// The four directions to check from a move: right, down, down-right, down-left.
const directions = [[0, 1], [1, 0], [1, 1], [1, -1]];

// Game state lives in normal variables and stays until the page is refreshed.
let size = 3;
let winLength = 3;
let isVsComputer = false;
let board = [];
let isXTurn = true;
let isGameOver = false;
let winCells = [];
let scoreX = 0;
let scoreO = 0;
let scoreDraw = 0;

// Saved references to the page elements that change during the game.
const boardElement = document.getElementById("board");
const statusElement = document.getElementById("status");
const ruleElement = document.getElementById("rule");
const scoreXElement = document.getElementById("scoreX");
const scoreOElement = document.getElementById("scoreO");
const scoreDrawElement = document.getElementById("scoreDraw");
const modeTwoButton = document.getElementById("modeTwo");
const modeComputerButton = document.getElementById("modeComputer");
const sizeOptionsElement = document.getElementById("sizeOptions");
let cells = [];
const sizeButtons = {};

// Create one button for each grid size the player can choose.
for (const sizeOption of Object.keys(winLengthBySize)) {
  const button = document.createElement("button");
  button.className = "chip";
  button.textContent = sizeOption + "x" + sizeOption;
  button.addEventListener("click", () => changeSize(Number(sizeOption)));
  sizeOptionsElement.appendChild(button);
  sizeButtons[sizeOption] = button;
}

modeTwoButton.addEventListener("click", () => changeMode(false));
modeComputerButton.addEventListener("click", () => changeMode(true));
document.getElementById("newGame").addEventListener("click", startGame);

// Switch between two players and playing against the computer.
function changeMode(vsComputer) {
  isVsComputer = vsComputer;
  resetScores();
  startGame();
}

// Switch the grid size and the number of marks needed to win.
function changeSize(newSize) {
  size = newSize;
  winLength = winLengthBySize[newSize];
  resetScores();
  buildBoard();
  startGame();
}

function resetScores() {
  scoreX = 0;
  scoreO = 0;
  scoreDraw = 0;
}

// Create the cell buttons again for the current grid size.
function buildBoard() {
  boardElement.innerHTML = "";
  boardElement.style.setProperty("--size", size);
  cells = [];
  for (let index = 0; index < size * size; index++) {
    const cell = document.createElement("button");
    cell.className = "cell";
    cell.addEventListener("click", () => handleCellClick(index));
    boardElement.appendChild(cell);
    cells.push(cell);
  }
    const hello = document.createElement("span");
  hello.className = "hello";
  hello.textContent = "Hello World";
  boardElement.appendChild(hello);
}

// Reset the board but keep the scores.
function startGame() {
  board = Array(size * size).fill("");
  isXTurn = true;
  isGameOver = false;
  winCells = [];
  render();
}

// Collect the cells with the same mark in a row, in both ways along one direction.
function getRun(index, rowStep, colStep) {
  const mark = board[index];
  const row = Math.floor(index / size);
  const col = index % size;
  const run = [index];

  for (const way of [1, -1]) {
    let nextRow = row + rowStep * way;
    let nextCol = col + colStep * way;
    while (
      nextRow >= 0 && nextRow < size &&
      nextCol >= 0 && nextCol < size &&
      board[nextRow * size + nextCol] === mark
    ) {
      run.push(nextRow * size + nextCol);
      nextRow += rowStep * way;
      nextCol += colStep * way;
    }
  }
  return run;
}

// Return the winning cells after a move, or an empty array when there is no win.
function findWinCells(index) {
  for (const [rowStep, colStep] of directions) {
    const run = getRun(index, rowStep, colStep);
    if (run.length >= winLength) return run;
  }
  return [];
}

// Put the current player's mark on the board and update the game state.
function placeMark(index) {
  board[index] = isXTurn ? "X" : "O";
  winCells = findWinCells(index);

  const hasWinner = winCells.length > 0;
  const isBoardFull = !board.includes("");

  if (hasWinner) {
    isGameOver = true;
    if (isXTurn) scoreX++;
    else scoreO++;
  } else if (isBoardFull) {
    isGameOver = true;
    scoreDraw++;
  } else {
    // The game continues, so hand the turn to the other player.
    isXTurn = !isXTurn;
  }

  render();
}

// Runs when a cell is clicked.
function handleCellClick(index) {
  const isComputerTurn = isVsComputer && !isXTurn;
  // Ignore clicks after the game ends, on a taken cell, or during the computer's turn.
  if (isGameOver || isComputerTurn || board[index] !== "") return;

  placeMark(index);

  const shouldComputerPlay = isVsComputer && !isGameOver;
  if (shouldComputerPlay) setTimeout(computerPlay, 400);
}

function computerPlay() {
  if (isGameOver || isXTurn) return;
  placeMark(pickComputerMove());
}

// Check if a mark placed on this cell would win the game.
function wouldWin(index, mark) {
  board[index] = mark;
  const isWinningMove = findWinCells(index).length > 0;
  board[index] = "";
  return isWinningMove;
}

// Check if any neighbor of a cell already has a mark.
function hasNeighbor(index) {
  const row = Math.floor(index / size);
  const col = index % size;
  for (let rowStep = -1; rowStep <= 1; rowStep++) {
    for (let colStep = -1; colStep <= 1; colStep++) {
      const nextRow = row + rowStep;
      const nextCol = col + colStep;
      const isInside = nextRow >= 0 && nextRow < size && nextCol >= 0 && nextCol < size;
      if (isInside && board[nextRow * size + nextCol] !== "") return true;
    }
  }
  return false;
}

function pickRandom(list) {
  return list[Math.floor(Math.random() * list.length)];
}

// The computer's choice: win if it can, block X if needed, then take the center or a cell near other marks.
function pickComputerMove() {
  const emptyCells = [];
  board.forEach((mark, index) => {
    if (mark === "") emptyCells.push(index);
  });

  for (const index of emptyCells) {
    if (wouldWin(index, "O")) return index;
  }
  for (const index of emptyCells) {
    if (wouldWin(index, "X")) return index;
  }

  const center = Math.floor(size / 2) * size + Math.floor(size / 2);
  if (board[center] === "") return center;

  const nearCells = emptyCells.filter(hasNeighbor);
  return pickRandom(nearCells.length > 0 ? nearCells : emptyCells);
}

// Build the message shown above the board.
function getStatusText() {
  const hasWinner = winCells.length > 0;
  if (hasWinner) return board[winCells[0]] + " wins!";
  if (isGameOver) return "It's a draw";
  if (isVsComputer) return isXTurn ? "Your turn (X)" : "Computer is thinking...";
  return (isXTurn ? "X" : "O") + "'s turn";
}

// Redraw the page from the current state.
function render() {
  cells.forEach((cell, index) => {
    cell.textContent = board[index];
    cell.dataset.mark = board[index];
    cell.classList.toggle("win", winCells.includes(index));
    // A cell is locked when the game is over or it already has a mark.
    cell.disabled = isGameOver || board[index] !== "";
  });

  modeTwoButton.classList.toggle("active", !isVsComputer);
  modeComputerButton.classList.toggle("active", isVsComputer);
  for (const sizeOption of Object.keys(sizeButtons)) {
    sizeButtons[sizeOption].classList.toggle("active", Number(sizeOption) === size);
  }

  ruleElement.textContent = "Align " + winLength + " in a row to win";
  statusElement.textContent = getStatusText();
  scoreXElement.textContent = scoreX;
  scoreOElement.textContent = scoreO;
  scoreDrawElement.textContent = scoreDraw;
}

// Start the first game when the page loads.
changeSize(3);

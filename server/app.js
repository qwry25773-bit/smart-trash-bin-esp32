const API_URL = "api/";
const REFRESH_MS = 2000;

let STATE = null;

const MODES = ["AUTO", "MANUAL", "DEMO", "SAFE"];

const MODE_INFO = {
  AUTO: "Крышка открывается, если человек ближе 30 см, и закрывается через 3 с после ухода.",
  MANUAL: "Датчик игнорируется. Крышкой управляет пользователь командами.",
  DEMO: "Крышка сама открывается и закрывается каждые 5 секунд.",
  SAFE: "Крышка закрыта. Безопасный режим."
};

const LID_TEXT = {
  open: "Открыта",
  closed: "Закрыта"
};

const buttonsBox = document.getElementById("buttons");
const errorBox = document.getElementById("error");
const historyBody = document.getElementById("history");

function showError(text) {
  errorBox.textContent = text;
  errorBox.hidden = false;
}

function hideError() {
  errorBox.hidden = true;
}

function distanceText(value) {
  return value === null ? "—" : value + " см";
}

function render() {
  if (STATE === null) {
    return;
  }
  document.getElementById("device-id").textContent = STATE.device_id;
  document.getElementById("mode").textContent = STATE.mode;
  document.getElementById("mode-info").textContent = MODE_INFO[STATE.mode];
  document.getElementById("distance").textContent = distanceText(STATE.distance_cm);
  document.getElementById("angle").textContent = STATE.servo_angle + "°";
  document.getElementById("timer").textContent = STATE.timer_s + " с";

  const lid = document.getElementById("lid");
  lid.textContent = LID_TEXT[STATE.lid];
  lid.className = "value " + STATE.lid;

  document.getElementById("json").textContent = JSON.stringify(STATE, null, 2);

  document.querySelectorAll(".mode-btn").forEach(function (btn) {
    btn.classList.toggle("active", btn.dataset.mode === STATE.mode);
  });
}

function renderHistory(rows) {
  historyBody.innerHTML = "";
  rows.forEach(function (row) {
    const tr = document.createElement("tr");
    [
      row.created_at,
      row.mode,
      distanceText(row.distance_cm),
      LID_TEXT[row.lid],
      row.servo_angle + "°"
    ].forEach(function (text) {
      const td = document.createElement("td");
      td.textContent = text;
      tr.appendChild(td);
    });
    historyBody.appendChild(tr);
  });
}

async function loadState() {
  const response = await fetch(API_URL + "get_state.php");
  const data = await response.json();
  if (!response.ok) {
    throw new Error(data.error || "HTTP " + response.status);
  }
  STATE = data;
  render();
}

async function loadHistory() {
  const response = await fetch(API_URL + "get_history.php");
  const data = await response.json();
  if (!response.ok) {
    throw new Error(data.error || "HTTP " + response.status);
  }
  renderHistory(data);
}

async function refresh() {
  try {
    await loadState();
    await loadHistory();
    hideError();
  } catch (error) {
    showError("Ошибка: " + error.message);
  }
}

async function sendMode(mode) {
  try {
    const response = await fetch(API_URL + "update_state.php?source=panel&mode=" + mode);
    const data = await response.json();
    if (!response.ok) {
      throw new Error(data.error || "HTTP " + response.status);
    }
    STATE = data;
    render();
    await loadHistory();
    hideError();
  } catch (error) {
    showError("Ошибка: " + error.message);
  }
}

MODES.forEach(function (mode) {
  const btn = document.createElement("button");
  btn.className = "mode-btn";
  btn.dataset.mode = mode;
  btn.textContent = mode;
  btn.addEventListener("click", function () {
    sendMode(mode);
  });
  buttonsBox.appendChild(btn);
});

refresh();
setInterval(refresh, REFRESH_MS);

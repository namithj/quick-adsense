const form = document.querySelector(".contact-form");
const status = form.querySelector(".form-status");
const submit = form.querySelector("button");
let lastBody;
let idempotencyKey;

form.addEventListener("submit", async (event) => {
  if (typeof crypto.randomUUID !== "function") return;
  event.preventDefault();
  if (submit.getAttribute("aria-disabled") === "true") return;

  const body = new URLSearchParams(new FormData(form));
  if (body.toString() !== lastBody) {
    lastBody = body.toString();
    idempotencyKey = crypto.randomUUID();
  }

  submit.setAttribute("aria-disabled", "true");
  status.removeAttribute("data-error");
  status.textContent = "Sending…";

  try {
    const response = await fetch(form.action, {
      method: "POST",
      headers: { Accept: "application/json", "Idempotency-Key": idempotencyKey },
      body,
    });
    const result = await response.json();
    if (!response.ok) {
      status.setAttribute("data-error", "");
      status.textContent = result.message;
      return;
    }

    form.reset();
    lastBody = undefined;
    status.textContent = result.message;
  } catch {
    status.setAttribute("data-error", "");
    status.textContent = "We couldn’t confirm delivery. Please try again.";
  } finally {
    submit.removeAttribute("aria-disabled");
  }
});

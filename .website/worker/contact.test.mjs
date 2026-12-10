import assert from "node:assert/strict";
import test from "node:test";
import worker from "./contact.ts";

test("contact validates requests and sends a plain-text message through Resend", async (t) => {
  const origin = "https://quickadsense.example";
  const key = "ab54c8ec-37e6-4dc7-ad8f-991d452ca73c";
  const fields = { name: "Ava", email: "ava@example.com", message: "Good <example>.", website: "" };
  let allow = true;
  let providerStatus = 200;
  const send = t.mock.method(globalThis, "fetch", async () => new Response(null, { status: providerStatus }));
  const env = {
    ASSETS: { fetch: async () => new Response("Static page") },
    CONTACT_LIMIT: { limit: async () => ({ success: allow }) },
    CONTACT_FROM: "Quick Adsense <site@example.com>",
    CONTACT_TO: "team@example.com",
    RESEND_API_KEY: "test-key",
  };
  const submit = (body = fields, headers = {}) => worker.fetch(new Request(origin + "/api/contact", {
    method: "POST",
    headers: { Origin: origin, Accept: "application/json", "Idempotency-Key": key, ...headers },
    body: new URLSearchParams(body),
  }), env);

  assert.equal(await (await worker.fetch(new Request(origin), env)).text(), "Static page");
  assert.equal((await worker.fetch(new Request(origin + "/api/contact"), env)).status, 405);
  assert.equal((await submit(fields, { Origin: "https://other.example" })).status, 403);
  assert.equal((await submit(fields, { "Content-Type": "text/plain" })).status, 415);
  assert.equal((await submit({ ...fields, email: "one@example.com,two@example.com" })).status, 400);
  assert.equal((await submit({ ...fields, message: "x".repeat(50 * 1024) })).status, 413);
  assert.equal((await submit({ ...fields, website: "filled" })).status, 200);
  allow = false;
  assert.equal((await submit()).status, 429);
  assert.equal(send.mock.callCount(), 0);

  allow = true;
  assert.equal((await submit()).status, 200);
  const [endpoint, options] = send.mock.calls[0].arguments;
  assert.equal(endpoint, "https://api.resend.com/emails");
  assert.equal(options.headers.get("Authorization"), "Bearer test-key");
  assert.equal(options.headers.get("Idempotency-Key"), "quick-adsense-contact/" + key);
  assert.deepEqual(JSON.parse(options.body), {
    from: env.CONTACT_FROM,
    to: [env.CONTACT_TO],
    reply_to: fields.email,
    subject: "Quick Adsense website contact",
    text: "Name: Ava\nEmail: ava@example.com\n\nGood <example>.",
  });

  const native = await submit(fields, { Accept: "text/html" });
  assert.equal(native.status, 303);
  assert.equal(native.headers.get("Location"), "/contact/thanks/");
  providerStatus = 422;
  assert.equal((await submit()).status, 502);
});

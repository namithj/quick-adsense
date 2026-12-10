interface Env {
  ASSETS: { fetch(request: Request): Promise<Response> };
  CONTACT_LIMIT: { limit(options: { key: string }): Promise<{ success: boolean }> };
  RESEND_API_KEY?: string;
  CONTACT_FROM?: string;
  CONTACT_TO?: string;
}

const maxBodyBytes = 48 * 1024;
const sent = "Message sent. Thanks for getting in touch.";
const unavailable = "Contact is temporarily unavailable. Please try again later or use the WordPress support forum.";

export default {
  async fetch(request: Request, env: Env): Promise<Response> {
    const url = new URL(request.url);
    if (url.pathname !== "/api/contact") return env.ASSETS.fetch(request);

    const wantsJson = request.headers.get("Accept")?.includes("application/json");
    const reply = (status: number, message: string, headers?: HeadersInit) => {
      const responseHeaders = new Headers(headers);
      responseHeaders.set("Cache-Control", "no-store");
      responseHeaders.set("X-Content-Type-Options", "nosniff");
      if (wantsJson) return Response.json({ message }, { status, headers: responseHeaders });
      if (status === 200) {
        responseHeaders.set("Location", "/contact/thanks/");
        return new Response(null, { status: 303, headers: responseHeaders });
      }
      return new Response(message, { status, headers: responseHeaders });
    };

    if (request.method !== "POST") return reply(405, "Use POST to send a message.", { Allow: "POST" });
    if (request.headers.get("Origin") !== url.origin) return reply(403, "Submit from the contact page.");
    if (request.headers.get("Content-Type")?.split(";")[0].trim().toLowerCase() !== "application/x-www-form-urlencoded") {
      return reply(415, "Submit using the contact form.");
    }

    const { success } = await env.CONTACT_LIMIT.limit({ key: request.headers.get("CF-Connecting-IP") || "unknown" });
    if (!success) return reply(429, "Too many attempts. Please try again in a minute.", { "Retry-After": "60" });

    const reader = request.body?.getReader();
    if (!reader) return reply(400, "Enter your name, email address, and message.");

    let size = 0;
    let raw = "";
    const decoder = new TextDecoder();
    for (;;) {
      const { value, done } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > maxBodyBytes) {
        await reader.cancel();
        return reply(413, "The message is too large.");
      }
      raw += decoder.decode(value, { stream: true });
    }

    const form = new URLSearchParams(raw + decoder.decode());
    if (form.get("website")) return reply(200, sent);
    const name = form.get("name")?.trim() ?? "";
    const email = form.get("email")?.trim() ?? "";
    const message = form.get("message")?.trim() ?? "";
    if (!name || name.length > 100 || !message || message.length > 4000 || email.length > 254 ||
        !/^[^\s@<>,;"]+@[a-z0-9-]+(?:\.[a-z0-9-]+)+$/i.test(email)) {
      return reply(400, "Enter a valid email address and a name and message within the field limits.");
    }

    const { CONTACT_FROM, CONTACT_TO, RESEND_API_KEY } = env;
    if (!CONTACT_FROM || !CONTACT_TO || !RESEND_API_KEY) return reply(503, unavailable);

    const headers = new Headers({
      Authorization: `Bearer ${RESEND_API_KEY}`,
      "Content-Type": "application/json",
    });
    const idempotencyKey = request.headers.get("Idempotency-Key");
    if (idempotencyKey && /^[a-f0-9-]{36}$/i.test(idempotencyKey)) {
      headers.set("Idempotency-Key", `quick-adsense-contact/${idempotencyKey}`);
    }

    try {
      const response = await fetch("https://api.resend.com/emails", {
        method: "POST",
        headers,
        body: JSON.stringify({
          from: CONTACT_FROM,
          to: [CONTACT_TO],
          reply_to: email,
          subject: "Quick Adsense website contact",
          text: `Name: ${name}\nEmail: ${email}\n\n${message}`,
        }),
        signal: AbortSignal.timeout(8000),
      });
      if (response.ok) return reply(200, sent);
      console.warn("Contact delivery rejected by Resend", response.status);
    } catch {
      console.warn("Contact delivery request failed");
    }
    return reply(502, "We couldn’t send your message. Please try again or use the WordPress support forum.");
  },
};

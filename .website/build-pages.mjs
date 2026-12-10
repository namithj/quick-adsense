import { mkdirSync, readFileSync, readdirSync, writeFileSync } from "node:fs";
import { join, relative } from "node:path";

const [dist] = process.argv.slice(2);
const read = (file) => readFileSync(join(dist, file), "utf8");
const fragments = new URL("./.phpdoc/template/", import.meta.url);
const siteHeader = readFileSync(new URL("site-header.html.twig", fragments), "utf8").trimEnd();
const siteFooter = readFileSync(new URL("site-footer.html.twig", fragments), "utf8").trimEnd();

const course = read("how-to/index.html");
// ponytail: this reads the authored course structure. Use a DOM parser if lesson markup becomes free-form.
const lessons = [...course.matchAll(/<article class="lesson" id="([a-z-]+)">([\s\S]*?)<\/article>/g)].map(([, id, article]) => {
  const [, title, goal] = /<h3>([^<]+)<\/h3>\s*<p>([^<]+)<\/p>/.exec(article);
  return { id, title, goal, article };
});

const modules = [...course.matchAll(/<div class="course-nav-group">\s*<p>([^<]+)<\/p>\s*(<ol[^>]*>[\s\S]*?<\/ol>)/g)];
const lessonLinks = modules.flatMap(([, , outline]) => [...outline.matchAll(/href="#([a-z-]+)"/g)].map(([, id]) => id));
if (!lessons.length || new Set(lessonLinks).size !== lessonLinks.length ||
    lessonLinks.join("|") !== lessons.map(({ id }) => id).join("|")) {
  throw new Error("The course outline and lessons must list the same unique anchors in order.");
}

const catalog = modules.map(([, title, outline]) => {
  const links = outline.replace(/href="#([a-z-]+)"/g, 'href="/learn/$1/"');
  return `<section class="card"><h2>${title}</h2>${links}</section>`;
}).join("\n      ");
writeFileSync(join(dist, "learn/index.html"), read("learn/index.html").replace("<!-- course-index -->", () => catalog));

for (const [index, lesson] of lessons.entries()) {
  const previous = lessons[index - 1];
  const next = lessons[index + 1];
  const navigation = [
    previous && `<a class="button secondary" rel="prev" href="/learn/${previous.id}/">Previous lesson</a>`,
    next && `<a class="button primary" rel="next" href="/learn/${next.id}/">Next lesson</a>`,
  ].filter(Boolean).join("\n      ");
  const body = `<main id="main" tabindex="-1" class="wrap page">
    <div class="reading-width">
      <a href="/learn/">All lessons</a>
      <article class="lesson" id="${lesson.id}">${lesson.article.replace("<h3>", "<h1>").replace("</h3>", "</h1>")}</article>
      <nav class="actions lesson-pagination" aria-label="Course navigation">
        ${navigation}
      </nav>
    </div>
  </main>`;
  const html = course
    .replace('  <meta name="robots" content="noindex, follow">\n', "")
    .replace(/<title>[^<]+<\/title>/, () => `<title>${lesson.title} · Quick Adsense</title>`)
    .replace(/(<meta name="description" content=")[^"]+/, (_, prefix) => prefix + lesson.goal.replaceAll('"', "&quot;"))
    .replace(/<main id="main"[\s\S]*?<\/main>/, () => body);
  const folder = join(dist, "learn", lesson.id);
  mkdirSync(folder, { recursive: true });
  writeFileSync(join(folder, "index.html"), html);
}

const pluginReadme = readFileSync(new URL("../readme.txt", import.meta.url), "utf8");
// End at the next WordPress readme section. The version and note syntax below is the format used in readme.txt.
const wordpress = /^Requires at least: ([0-9.]+)[ 	]*$/m.exec(pluginReadme)?.[1];
const php = /^Requires PHP: ([0-9.]+)[ 	]*$/m.exec(pluginReadme)?.[1];
if (!wordpress || !php) throw new Error("The plugin readme must list its WordPress and PHP requirements.");
writeFileSync(join(dist, "index.html"), read("index.html")
  .replace("<!-- plugin-requirements -->", `Requires WordPress ${wordpress}+ and PHP ${php}+`));

const notes = pluginReadme.split(/^== Changelog ==[ \t]*\r?$/m)[1]?.split(/^== .+ ==[ \t]*\r?$/m)[0];
if (!notes?.trim()) throw new Error("The plugin readme has no changelog.");

const escapeText = (value) => value
  .replace(/&(?!(?:lt|gt|amp|quot|apos|#\d+|#x[\da-f]+);)/gi, "&amp;")
  .replaceAll("<", "&lt;")
  .replaceAll(">", "&gt;");
const releases = [...notes.matchAll(/^= ([\w.+-]+) =[ \t]*\r?\n([\s\S]*?)(?=^= |\s*$(?![\s\S]))/gm)];
if (!releases.length) throw new Error("The changelog has no version headings.");

const releaseNotes = releases.map(([, version, content]) => {
  const paragraphs = content.trim().split(/\r?\n[ \t]*\r?\n/).filter(Boolean);
  const markup = paragraphs.map((paragraph) => {
    const lines = paragraph.split(/\r?\n/);
    if (lines.every((line) => /^[*-] /.test(line))) {
      return "<ul>" + lines.map((line) => "<li>" + escapeText(line.slice(2).trim()) + "</li>").join("") + "</ul>";
    }
    return "<p>" + escapeText(lines.join(" ").trim()) + "</p>";
  }).join("\n        ");
  return `<section class="prose-section" aria-labelledby="version-${version}">
        <h2 id="version-${version}">${version}</h2>
        ${markup}
      </section>`;
}).join("\n      ");
writeFileSync(join(dist, "changelog/index.html"), read("changelog/index.html").replace("<!-- release-notes -->", () => releaseNotes));

const sitemap = [];
for (const file of readdirSync(dist, { recursive: true, withFileTypes: true })) {
  if (!file.isFile() || !file.name.endsWith(".html")) continue;
  const fullPath = join(file.parentPath, file.name);
  const path = relative(dist, fullPath);
  const url = "/" + path.replace(/(^|\/)index\.html$/, "$1").replace(/\.html$/, "");

  if (!path.startsWith("docs/api/")) {
    const section = url.startsWith("/how-to/") ? "/learn/" :
      (/^\/(?:learn|docs|changelog|contact)\//.exec(url)?.[0] ?? (url === "/" ? "/" : null));
    const menu = section
      ? siteHeader.replace(`href="${section}"`, `href="${section}" aria-current="${url === section ? "page" : "location"}"`)
      : siteHeader;
    const html = read(path);
    writeFileSync(fullPath, html
      .replace("<!-- site-header -->", () => menu)
      .replace("<!-- site-footer -->", () => siteFooter));
  }

  if (["/404", "/how-to/", "/contact/thanks/"].includes(url)) continue;
  if (url.startsWith("/docs/api/") && url !== "/docs/api/" && !url.startsWith("/docs/api/classes/")) continue;
  sitemap.push("https://quickadsense.com" + url);
}

writeFileSync(join(dist, "sitemap.xml"), [
  '<?xml version="1.0" encoding="UTF-8"?>',
  '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
  ...sitemap.sort().map((url) => "  <url><loc>" + url + "</loc></url>"),
  "</urlset>",
  "",
].join("\n"));
writeFileSync(join(dist, "robots.txt"), "User-agent: *\nAllow: /\n\nSitemap: https://quickadsense.com/sitemap.xml\n");

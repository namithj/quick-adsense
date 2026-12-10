import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import test from "node:test";

const dist = new URL("./dist/", import.meta.url);
const read = (file) => readFileSync(new URL(file, dist), "utf8");

test("built pages share the site navigation and track the course and release sources", () => {
  const home = read("index.html");
  const header = (html) => html.match(/<header class="site-header">[\s\S]+?<\/header>/)[0]
    .replace(/ aria-current="[^"]+"/g, "")
    .replace(/(<a class="skip" href=")[^"]*#main"/, '$1#main"');
  const footer = (html) => html.match(/<footer class="site-footer">[\s\S]+?<\/footer>/)[0];
  const course = read("how-to/index.html");
  const lessons = [...course.matchAll(/<article class="lesson" id="([^"]+)"/g)].map(([, id]) => id);
  const catalog = read("learn/index.html");
  assert.deepEqual([...catalog.matchAll(/href="\/learn\/([\w-]+)\/">[^<]+<\/a><\/li>/g)].map(([, id]) => id), lessons);
  assert.ok(lessons.length > 0);

  for (const file of [
    "privacy/index.html", "changelog/index.html", "docs/hooks/index.html", "contact/thanks/index.html",
    "docs/api/index.html", "docs/api/classes/QuickAdsense-ExportImport.html",
    ...lessons.map((id) => "learn/" + id + "/index.html"),
  ]) {
    const page = read(file);
    assert.equal(header(page), header(home), file);
    assert.equal(footer(page), footer(home), file);
    assert.ok(!page.includes("<!-- site-header -->"), file);
  }

  for (const lesson of lessons) {
    const page = read("learn/" + lesson + "/index.html");
    const figure = /<figure class="lesson-shot">([\s\S]+?)<\/figure>/.exec(page)?.[1];
    const source = "/assets/images/lessons/" + lesson + ".webp";
    assert.ok(figure, lesson + " needs an instructional screenshot");
    assert.ok(figure.includes('src="' + source + '"'), lesson);
    assert.ok(figure.includes('href="' + source + '"'), lesson);
    assert.match(figure, /alt="[^"]+"/);
    assert.match(figure, /<figcaption>[^<]+/);
    const image = readFileSync(new URL(source.slice(1), dist));
    assert.equal(image.toString("ascii", 8, 12), "WEBP");
  }

  const lastLesson = read("learn/" + lessons.at(-1) + "/index.html");
  assert.match(lastLesson, /rel="prev"/);
  assert.doesNotMatch(lastLesson, /rel="next"/);

  const readme = readFileSync(new URL("../readme.txt", import.meta.url), "utf8");
  const versions = [...readme.split(/^== Changelog ==\s*$/m)[1].split(/^== .+ ==\s*$/m)[0]
    .matchAll(/^= (.+) =$/gm)].map(([, version]) => version);
  assert.ok(versions.length > 0);
  const changelog = read("changelog/index.html");
  assert.deepEqual([...changelog.matchAll(/<h2 id="version-[^"]+">([^<]+)<\/h2>/g)].map(([, version]) => version), versions);
  assert.doesNotMatch(changelog, /<h2 id="version-1\.0">1\.0<\/h2>\s*<\/section>/);
  assert.match(read("sitemap.xml"), /quickadsense\.com\/docs\/hooks\//);
  assert.doesNotMatch(read("sitemap.xml"), /\/contact\/thanks\//);
});

// Moodle owns authentication and authorization. No passwords, OAuth secrets
// or privileged access tokens are stored in the static Ping-Pong application.
import MarkdownIt from "markdown-it";

const MOODLE = "https://enseignement.techno-melh.xyz/local/pingpong/";
const md = new MarkdownIt({ html: false, linkify: true });
md.disable("image"); // Don't fetch remote resources embedded in private lessons.
const escape = s => md.utils.escapeHtml(String(s));

export function moodleCourseId() {
    const id = new URLSearchParams(location.search).get("moodlecourse");
    return id && /^[1-9]\d{0,9}$/.test(id) ? id : null;
}

export function moodleActivityId(search = location.search) {
    const id = new URLSearchParams(search).get("moodlecm");
    return id && /^[1-9]\d{0,9}$/.test(id) ? id : null;
}

export function moodleEntryUrl() {
    const cmid = moodleActivityId();
    if (cmid) {
        const url = new URL("https://enseignement.techno-melh.xyz/mod/pingpong/view.php");
        url.searchParams.set("id", cmid);
        return url.href;
    }
    const url = new URL("index.php", MOODLE);
    const id = moodleCourseId();
    if (id) url.searchParams.set("courseid", id);
    return url.href;
}

export async function fetchMoodleLessons(courseid) {
    const cmid = moodleActivityId();
    const url = cmid ? new URL("https://enseignement.techno-melh.xyz/mod/pingpong/api.php") : new URL("api.php", MOODLE);
    url.searchParams.set("courseid", courseid);
    if (cmid) {
        url.searchParams.set("cmid", cmid);
        url.searchParams.set("action", "lesson");
    }
    const response = await fetch(url, { credentials: "include", cache: "no-store", redirect: "error", headers: { Accept: "application/json" } });
    if (!response.ok || !response.headers.get("content-type")?.includes("application/json")) throw new Error("Accès Moodle indisponible.");
    const result = await response.json();
    if (!Array.isArray(result.lessons) || !result.lessons.length) throw new Error("Aucune leçon publiée.");
    return result.lessons.map((row, i) => {
        if (!Number.isSafeInteger(row.id) || typeof row.title !== "string" || typeof row.markdown !== "string") throw new Error("Leçon Moodle invalide.");
        let rendered;
        try { rendered = renderMoodleMarkdown(row.markdown); }
        catch (error) { rendered = { bodyHtml: '<p class="lesson-load-error">' + escape(error instanceof Error ? error.message : 'Leçon invalide.') + '</p>', sim: {empty:true} }; }
        // Uploaded scenes come only from the authenticated activity API, never from Markdown.
        const scene = cmid && row.scene && Number.isInteger(row.scene.version) && Array.isArray(row.scene.objects) ? {scene:row.scene} : null;
        return { href: "moodle-" + row.id + ".html", title: row.title, num: [i+1], draft: false, sim: scene || rendered.sim, bodyHtml: rendered.bodyHtml };
    });
}

// A deliberately narrow Markdown dialect: raw HTML disabled, known directives
// parsed only outside fenced code, and simulation paths limited to local .btsim.
export function renderMoodleMarkdown(source) {
    const lines = String(source).replace(/\r\n?/g, "\n").split("\n");
    let plain = [], parts = [], pending = [], id = 0, fence = "", sim = null;
    const flush = () => { if (plain.length) { parts.push(md.render(plain.join("\n"))); plain = []; } };
    for (let i=0; i<lines.length; i++) {
        const line = lines[i];
        const f = line.match(/^\s{0,3}(`{3,}|~{3,})/);
        if (f) {
            if (!fence) fence = f[1];
            else if (f[1][0] === fence[0] && f[1].length >= fence.length) fence = "";
            plain.push(line); continue;
        }
        const start = !fence && line.match(/^:::(sim|goal|tip|quiz|evaluate)(?:\s+(.*))?\s*$/);
        if (!start || (start[1] === "quiz" && start[2]?.trim() !== "mc")) { plain.push(line); continue; }
        let end = i+1;
        while (end < lines.length && !/^:::\s*$/.test(lines[end])) end++;
        if (end === lines.length) { plain.push(line); continue; }
        flush();
        const body = lines.slice(i+1,end).join("\n").trim();
        i=end;
        switch (start[1]) {
            case "sim": {
                const match = body.match(/^url=(\/sims\/[a-zA-Z0-9_-][a-zA-Z0-9_.-]*\.btsim)$/);
                if (sim === null) {
                    if (match) sim = {url: match[1]};
                    else if (body === "empty") sim = {empty:true};
                    else throw new Error("Simulation Moodle invalide : utilisez /sims/nom.btsim ou empty.");
                }
                break;
            }
            case "goal": case "tip":
                parts.push('<div class="callout callout-' + start[1] + '">' + (start[2] ? '<p class="callout-title">' + md.renderInline(start[2]) + '</p>' : '') + md.render(body) + '</div>');
                break;
            case "quiz": {
                const question = [], options = [];
                for (const l of body.split("\n")) {
                    const option = l.match(/^-\s+\[([xX ])\]\s+(.+)$/);
                    if (option) options.push({correct: option[1].toLowerCase() === "x", text: option[2]});
                    else if (l.trim()) question.push(l.trim());
                }
                if (options.length < 2 || options.filter(o=>o.correct).length !== 1) throw new Error("QCM Moodle invalide : une seule bonne réponse et au moins deux choix.");
                const quizId = "quiz" + (++id); pending.push(quizId);
                parts.push('<div class="quiz-block quiz-mc" data-quiz-id="' + quizId + '" data-type="mc"><p class="quiz-question">' + md.renderInline(question.join(" ")) + '</p><ul class="quiz-options">' + options.map(o=>'<li><button type="button" class="quiz-option" data-correct="' + o.correct + '">' + md.renderInline(o.text) + '</button></li>').join("") + '</ul></div>');
                break;
            }
            case "evaluate":
                if (pending.length) parts.push('<div class="quiz-evaluate-wrap"><button type="button" class="quiz-evaluate-btn" data-quiz-ids="' + pending.splice(0).join(",") + '">' + escape(body || "Vérifier les réponses") + '</button><span class="quiz-evaluate-summary"></span></div>');
                break;
        }
    }
    flush();
    if (pending.length) parts.push('<div class="quiz-evaluate-wrap"><button type="button" class="quiz-evaluate-btn" data-quiz-ids="' + pending.join(",") + '">Vérifier les réponses</button><span class="quiz-evaluate-summary"></span></div>');
    return {bodyHtml:parts.join("\n"), sim};
}

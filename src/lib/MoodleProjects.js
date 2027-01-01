import { SimDialog } from "./SimDialog.js";
import { moodleCourseId, moodleEntryUrl } from "./MoodleLessons.js";

const endpoint = "https://enseignement.techno-melh.xyz/local/pingpong/projects_api.php";
export const MAX_PROJECT_BYTES = 2 * 1024 * 1024;
export const projectTitle = value => String(value).trim().replace(/\.btsim$/i, "").trim() || "simulation";
export function validProject(scene) {
    return !!scene && typeof scene === "object" && Number.isInteger(scene.version) &&
        Array.isArray(scene.objects) && scene.objects.length <= 2000 &&
        scene.objects.every(o => o && typeof o === "object" && !Array.isArray(o));
}

export async function projectRequest(action, params = {}, write = false, request = fetch) {
    const url = new URL(endpoint);
    url.searchParams.set("action", action);
    const fields = new URLSearchParams(Object.entries(params).map(([k, v]) => [k, String(v)]));
    if (!write) for (const [k, v] of fields) url.searchParams.set(k, v);
    const res = await request(url, {
        method: write ? "POST" : "GET",
        credentials: "include", cache: "no-store", redirect: "error",
        headers: { Accept: "application/json" },
        ...(write ? { body: fields } : {}),
    });
    let data;
    if (res.headers.get("content-type")?.includes("application/json")) data = await res.json();
    if (!res.ok || !data) {
        const error = new Error(data?.error || "unavailable");
        error.code = res.status === 401 ? "login" : data?.error || "unavailable";
        throw error;
    }
    return data;
}

async function select(message, options) {
    if (!options.length) return null;
    return new Promise(resolve => {
        const backdrop = document.createElement("div");
        backdrop.className = "sim-dialog-backdrop";
        const box = document.createElement("div");
        box.className = "sim-dialog";
        box.setAttribute("role", "dialog");
        box.setAttribute("aria-modal", "true");
        box.setAttribute("aria-label", message);
        const label = document.createElement("p");
        label.className = "sim-dialog-msg";
        label.textContent = message;
        const input = document.createElement("select");
        input.className = "sim-dialog-input";
        input.setAttribute("aria-label", message);
        for (const {value, label} of options) {
            const option = document.createElement("option");
            option.value = String(value); option.textContent = label;
            input.append(option);
        }
        const actions = document.createElement("div");
        actions.className = "sim-dialog-actions";
        const cancel = document.createElement("button"), ok = document.createElement("button");
        cancel.className = "sim-dialog-btn sim-dialog-cancel"; cancel.textContent = "Annuler";
        ok.className = "sim-dialog-btn sim-dialog-ok"; ok.textContent = "Valider";
        const done = value => { backdrop.remove(); resolve(value); };
        cancel.onclick = () => done(null); ok.onclick = () => done(input.value);
        backdrop.onclick = e => { if (e.target === backdrop) done(null); };
        backdrop.onkeydown = e => { if (e.key === "Escape") { e.preventDefault(); done(null); } };
        actions.append(cancel, ok); box.append(label, input, actions); backdrop.append(box);
        document.body.append(backdrop); input.focus();
    });
}

async function courseContext() {
    while (true) {
        let data;
        try {
            data = await projectRequest("context", moodleCourseId() ? { courseid: moodleCourseId() } : {});
        } catch (e) {
            if (e.code !== "login") throw e;
            const choice = await SimDialog.choose(
                "Connectez-vous au serveur de technologie dans un autre onglet, puis revenez ici. Votre simulation reste ouverte.",
                [{value:"login",label:"Se connecter à Moodle"}, {value:"retry",label:"Je suis connecté"}]);
            if (!choice) return null;
            if (choice === "login") window.open(moodleEntryUrl(), "_blank", "noopener");
            continue;
        }
        if (!Array.isArray(data.courses) || !data.courses.length) {
            await SimDialog.alert("Aucun cours Moodle autorisé pour vos enregistrements.");
            return null;
        }
        const current = data.courses.find(c => String(c.id) === moodleCourseId());
        const courseid = current ? String(current.id) : data.courses.length === 1 ? String(data.courses[0].id) :
            await select("Dans quelle classe ou quel cours ?", data.courses.map(c => ({value:c.id,label:c.name})));
        return courseid ? {courseid, sesskey:data.sesskey} : null;
    }
}

async function showError(error) {
    const messages = {
        quota: "Limite de 30 travaux atteinte pour ce cours. Supprimez un ancien travail depuis l'espace Moodle ou remplacez-le.",
        size: "Simulation trop volumineuse pour le serveur (2 Mo maximum). Enregistrez-la en local.",
        invalid: "Simulation non valide. Enregistrez-la en local.",
        conflict: "Un travail porte déjà ce nom. Réessayez en choisissant de le remplacer.",
        login: "La session Moodle a expiré. Reconnectez-vous et réessayez.",
        access: "Vous n'avez pas les droits nécessaires dans ce cours.",
    };
    await SimDialog.alert(messages[error?.code] ||
        "Serveur de technologie indisponible. Vérifiez la connexion et la mise à jour du plugin Moodle. Vous pouvez toujours enregistrer en local.");
}

export async function saveMoodleProject(scene) {
    try {
        const context = await courseContext();
        if (!context) return false;
        if (!validProject(scene)) throw Object.assign(new Error(), {code:"invalid"});
        const payload = JSON.stringify(scene);
        if (new TextEncoder().encode(payload).length > MAX_PROJECT_BYTES) throw Object.assign(new Error(), {code:"size"});
        const name = await SimDialog.prompt("Nom du travail à enregistrer sur le serveur de technologie", "simulation");
        if (name === null) return false;
        const title = projectTitle(name);
        if ([...title].length > 120) { await SimDialog.alert("Le nom doit contenir au maximum 120 caractères."); return false; }
        const list = await projectRequest("list", {courseid:context.courseid});
        const match = list.projects.find(p => p.title === title);
        if (match && !await SimDialog.confirm("Remplacer le travail « " + title + " » déjà enregistré ?")) return false;
        await projectRequest("save", {...context, projectid:match?.id || 0, title, payload}, true);
        await SimDialog.alert("Travail enregistré sur le serveur de technologie.");
        return true;
    } catch (error) {
        await showError(error);
        return false;
    }
}

export async function loadMoodleProject() {
    try {
        const context = await courseContext();
        if (!context) return null;
        const {projects} = await projectRequest("list", {courseid:context.courseid});
        if (!projects.length) { await SimDialog.alert("Aucun travail enregistré dans ce cours."); return null; }
        const id = await select("Ouvrir un travail enregistré sur le serveur", projects.map(p => ({
            value:p.id, label:p.title + " — " + new Date(p.modified * 1000).toLocaleString("fr-FR")
        })));
        if (!id) return null;
        const data = await projectRequest("load", {courseid:context.courseid, projectid:id});
        if (!validProject(data.scene)) throw Object.assign(new Error(), {code:"invalid"});
        return data.scene;
    } catch (error) {
        await showError(error);
        return null;
    }
}
